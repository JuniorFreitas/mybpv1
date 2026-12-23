<?php

declare(strict_types=1);

namespace Tests\Unit\Application\SaudeOcupacional;

use App\Application\SaudeOcupacional\DTOs\AtualizarResultadoExameInput;
use App\Application\SaudeOcupacional\DTOs\RegistrarResultadoExameInput;
use App\Application\SaudeOcupacional\UseCases\AtualizarResultadoExameUseCase;
use App\Application\SaudeOcupacional\UseCases\ConsultarResultadoExameUseCase;
use App\Application\SaudeOcupacional\UseCases\RegistrarResultadoExameUseCase;
use App\Domain\SaudeOcupacional\Contracts\AnexoResultadoExameGateway;
use App\Domain\SaudeOcupacional\Contracts\PeriodicidadeAsoResolver;
use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\SaudeOcupacional\Entities\ExameEncaminhamentoRef;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\SaudeOcupacional\Enums\UnidadePeriodicidadeAso;
use App\Domain\SaudeOcupacional\Exceptions\ExameFuncionarioNaoEncontradoException;
use App\Domain\SaudeOcupacional\Exceptions\ResultadoExameNaoEncontradoException;
use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;
use App\Domain\SaudeOcupacional\ValueObjects\PeriodicidadeAso;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResultadoExameUseCasesTest extends TestCase
{
    #[Test]
    public function registra_resultado_calculando_vencimento_e_anexando_temporarios(): void
    {
        $tenantId = TenantId::fromInt(10);
        $enc = new ExameEncaminhamentoRef(50, $tenantId, 300, 2);
        $registro = new ResultadoExameRegistro(88, $tenantId, 50, 300, true, true, false, '15/03/2026', '14/03/2028');
        $anexoRef = AnexoResultadoExameRef::tryFromArray(['id' => 9, 'chave' => 'k9', 'nome' => 'aso.pdf']);

        $repo = $this->createMock(ResultadoExameRepository::class);
        $repo->expects($this->once())
            ->method('buscarEncaminhamentoNoTenant')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 50)
            ->willReturn($enc);
        $repo->expects($this->once())
            ->method('criarResultado')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                $enc,
                true,
                ['aprovado' => 'Sim', 'result' => 'Apto'],
                '15/03/2026',
                '14/03/2028',
                true,
                99
            )
            ->willReturn($registro);

        $resolver = $this->createMock(PeriodicidadeAsoResolver::class);
        $resolver->expects($this->once())
            ->method('resolverParaTipo')
            ->willReturn(PeriodicidadeAso::from(UnidadePeriodicidadeAso::ANOS, 2));

        $gateway = $this->createMock(AnexoResultadoExameGateway::class);
        $gateway->expects($this->once())
            ->method('anexarTemporarios')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                88,
                [$anexoRef],
                99
            );

        $useCase = new RegistrarResultadoExameUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $resolver,
            $gateway,
        );

        $res = $useCase->executar(new RegistrarResultadoExameInput(
            exameFuncionarioId: 50,
            exameRealizado: true,
            resultado: ['aprovado' => 'Sim', 'result' => 'Apto'],
            dataRealizacao: '15/03/2026',
            anexos: [$anexoRef],
        ));

        $this->assertSame(88, $res->id());
    }

    #[Test]
    public function registrar_rejeita_encaminhamento_inexistente_ou_id_invalido(): void
    {
        $repo = $this->createStub(ResultadoExameRepository::class);
        $repo->method('buscarEncaminhamentoNoTenant')->willReturn(null);

        $useCase = new RegistrarResultadoExameUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $this->createStub(PeriodicidadeAsoResolver::class),
            $this->createStub(AnexoResultadoExameGateway::class),
        );

        try {
            $useCase->executar(new RegistrarResultadoExameInput(0, false, null, null));
            $this->fail('Esperava ExameFuncionarioNaoEncontradoException para id 0.');
        } catch (ExameFuncionarioNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(ExameFuncionarioNaoEncontradoException::class);
        $useCase->executar(new RegistrarResultadoExameInput(50, false, null, null));
    }

    #[Test]
    public function atualiza_resultado_realizado_e_nao_realizado(): void
    {
        $tenantId = TenantId::fromInt(10);
        $existente = new ResultadoExameRegistro(88, $tenantId, 50, 300, true, false, false, '15/03/2026', '14/03/2027');
        $enc = new ExameEncaminhamentoRef(50, $tenantId, 300, 4);

        $repo = $this->createMock(ResultadoExameRepository::class);
        $repo->expects($this->exactly(2))
            ->method('buscarResultadoPorIdNoTenant')
            ->willReturn($existente);
        $repo->expects($this->once())
            ->method('buscarEncaminhamentoNoTenant')
            ->willReturn($enc);
        $repo->expects($this->exactly(2))
            ->method('atualizarResultado')
            ->willReturn($existente);

        $resolver = $this->createMock(PeriodicidadeAsoResolver::class);
        $resolver->expects($this->once())
            ->method('resolverParaTipo')
            ->willReturn(null); // Demissional -> vencimento null com recalcularVencimento = true

        $gateway = $this->createMock(AnexoResultadoExameGateway::class);
        $gateway->expects($this->once())->method('removerAnexosPorIds');
        $gateway->expects($this->once())->method('anexarTemporarios');
        $gateway->expects($this->once())->method('removerTodosAnexos');

        $useCase = new AtualizarResultadoExameUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $resolver,
            $gateway,
        );

        $anexoRef = AnexoResultadoExameRef::tryFromArray(['id' => 11, 'chave' => 'c11']);
        $useCase->executar(new AtualizarResultadoExameInput(
            resultadoId: 88,
            exameRealizado: true,
            resultado: ['aprovado' => 'Sim'],
            dataRealizacao: '20/04/2026',
            anexosAdicionar: [$anexoRef],
            anexosRemoverIds: [3],
        ));

        $useCase->executar(new AtualizarResultadoExameInput(
            resultadoId: 88,
            exameRealizado: false,
            resultado: ['aprovado' => 'Não'],
            dataRealizacao: null,
        ));
    }

    #[Test]
    public function atualizar_rejeita_id_invalido_ou_ausente_e_consultar_retorna_esperado(): void
    {
        $repo = $this->createStub(ResultadoExameRepository::class);
        $repo->method('buscarResultadoPorIdNoTenant')->willReturn(null);
        $repo->method('encontrarIdResultadoPorExame')->willReturn(88);

        $updateUseCase = new AtualizarResultadoExameUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $this->createStub(PeriodicidadeAsoResolver::class),
            $this->createStub(AnexoResultadoExameGateway::class),
        );

        try {
            $updateUseCase->executar(new AtualizarResultadoExameInput(0, false, null, null));
            $this->fail('Esperava ResultadoExameNaoEncontradoException para id 0.');
        } catch (ResultadoExameNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        try {
            $updateUseCase->executar(new AtualizarResultadoExameInput(88, false, null, null));
            $this->fail('Esperava ResultadoExameNaoEncontradoException quando não encontrado.');
        } catch (ResultadoExameNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $consultaUseCase = new ConsultarResultadoExameUseCase($this->tenantContext(10, 99), $repo);
        $this->assertNull($consultaUseCase->executar(0));
        $this->assertSame(88, $consultaUseCase->executar(50));
    }

    private function tenantContext(int $empresaId, int $usuarioId): TenantContext
    {
        $ctx = $this->createStub(TenantContext::class);
        $ctx->method('tenantIdAtual')->willReturn(TenantId::fromInt($empresaId));
        $ctx->method('usuarioIdAtual')->willReturn($usuarioId);

        return $ctx;
    }

    private function transactionManagerDireto(): TransactionManager
    {
        return new class implements TransactionManager
        {
            public function executar(callable $callback): mixed
            {
                return $callback();
            }
        };
    }
}
