<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Avaliacao;

use App\Application\Avaliacao\DTOs\ReabrirProrrogarAvaliacaoInput;
use App\Application\Avaliacao\DTOs\SalvarAvaliacaoInput;
use App\Application\Avaliacao\UseCases\AtualizarAvaliacaoUseCase;
use App\Application\Avaliacao\UseCases\CriarAvaliacaoUseCase;
use App\Application\Avaliacao\UseCases\ReabrirProrrogarAvaliacaoUseCase;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Avaliacao\Entities\AvaliacaoSnapshot;
use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Avaliacao\Exceptions\AvaliacaoNaoEncontradaException;
use App\Domain\Avaliacao\Exceptions\ReaberturaAvaliacaoNaoPermitidaException;
use App\Domain\Avaliacao\Exceptions\StatusAvaliacaoEncerradaImutavelException;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AvaliacaoUseCasesTest extends TestCase
{
    private function fakeTx(): TransactionManager
    {
        return new class implements TransactionManager
        {
            public function executar(callable $operacao): mixed
            {
                return $operacao();
            }
        };
    }

    #[Test]
    public function salvar_input_remove_empresa_id_e_campos_desconhecidos(): void
    {
        $input = SalvarAvaliacaoInput::fromArray([
            'titulo' => 'Ciclo 2026',
            'empresa_id' => 999,
            'campo_malicioso' => 'x',
            'status' => StatusAvaliacao::ABERTA->value,
        ]);

        $this->assertArrayNotHasKey('empresa_id', $input->atributos);
        $this->assertArrayNotHasKey('campo_malicioso', $input->atributos);
        $this->assertSame('Ciclo 2026', $input->atributos['titulo']);
        $this->assertFalse($input->atributos['mostrar_notas_avaliador_final']);
        $this->assertSame(StatusAvaliacao::ABERTA->value, $input->status());
        $this->assertSame(
            StatusAvaliacao::ENCERRADA->value,
            $input->comStatus(StatusAvaliacao::ENCERRADA->value)['status']
        );
    }

    #[Test]
    public function criar_executa_em_transacao_com_tenant_explicito(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createMock(AvaliacaoRepository::class);
        $repo->expects($this->once())
            ->method('criar')
            ->with(
                $tenantId,
                ['titulo' => 'Ciclo 2026', 'mostrar_notas_avaliador_final' => true]
            )
            ->willReturn(77);

        $useCase = new CriarAvaliacaoUseCase($repo, $this->fakeTx());
        $id = $useCase->executar($tenantId, SalvarAvaliacaoInput::fromArray([
            'titulo' => 'Ciclo 2026',
            'empresa_id' => 999,
            'mostrar_notas_avaliador_final' => 1,
        ]));

        $this->assertSame(77, $id);
    }

    #[Test]
    public function atualizar_bloqueia_cross_tenant_e_status_encerrado(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createStub(AvaliacaoRepository::class);
        $repo->method('buscarPorIdNoTenant')->willReturn(null);

        $useCase = new AtualizarAvaliacaoUseCase($repo, $this->fakeTx());

        try {
            $useCase->executar($tenantId, 99, SalvarAvaliacaoInput::fromArray(['titulo' => 'Teste']));
            $this->fail('Deveria lançar AvaliacaoNaoEncontradaException.');
        } catch (AvaliacaoNaoEncontradaException) {
            $this->assertTrue(true);
        }

        $repoEncerrada = $this->createStub(AvaliacaoRepository::class);
        $repoEncerrada->method('buscarPorIdNoTenant')->willReturn(new AvaliacaoSnapshot(
            id: 1,
            tenantId: $tenantId,
            status: StatusAvaliacao::ENCERRADA->value,
            dataInicioPrazoRaw: '2026-01-01 00:00:00',
            dataFimPrazoRaw: '2026-01-31 23:59:59',
        ));

        $useCaseEncerrada = new AtualizarAvaliacaoUseCase($repoEncerrada, $this->fakeTx());
        $this->expectException(StatusAvaliacaoEncerradaImutavelException::class);
        $useCaseEncerrada->executar($tenantId, 1, SalvarAvaliacaoInput::fromArray([
            'titulo' => 'Teste',
            'status' => StatusAvaliacao::ABERTA->value,
        ]));
    }

    #[Test]
    public function atualizar_persiste_quando_valido(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createMock(AvaliacaoRepository::class);
        $repo->method('buscarPorIdNoTenant')->willReturn(new AvaliacaoSnapshot(
            id: 1,
            tenantId: $tenantId,
            status: StatusAvaliacao::ENCERRADA->value,
            dataInicioPrazoRaw: '2026-01-01 00:00:00',
            dataFimPrazoRaw: '2026-01-31 23:59:59',
        ));
        $repo->expects($this->once())
            ->method('atualizar')
            ->with(
                $tenantId,
                1,
                [
                    'titulo' => 'Novo título',
                    'mostrar_notas_avaliador_final' => false,
                    'status' => StatusAvaliacao::ENCERRADA->value,
                ]
            );

        $useCase = new AtualizarAvaliacaoUseCase($repo, $this->fakeTx());
        $useCase->executar($tenantId, 1, SalvarAvaliacaoInput::fromArray(['titulo' => 'Novo título']));
    }

    #[Test]
    public function reabrir_prorrogar_valida_e_delega_ao_repositorio(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createMock(AvaliacaoRepository::class);
        $repo->method('buscarPorIdNoTenant')->willReturn(new AvaliacaoSnapshot(
            id: 5,
            tenantId: $tenantId,
            status: StatusAvaliacao::ENCERRADA->value,
            dataInicioPrazoRaw: '2026-06-01 00:00:00',
            dataFimPrazoRaw: '2026-06-10 23:59:59',
        ));
        $repo->expects($this->once())
            ->method('reabrirEProrrogar')
            ->with(
                $tenantId,
                5,
                42,
                $this->callback(fn (MotivoProrrogacaoAvaliacao $m): bool => $m->valor() === 'Aprovado pela diretoria de RH.'),
                $this->callback(fn (DataPrazoAvaliacao $d): bool => $d->formatoBr() === '30/06/2026'),
            )
            ->willReturn([
                'prorrogacao_id' => 11,
                'status_anterior' => StatusAvaliacao::ENCERRADA->value,
                'status_novo' => StatusAvaliacao::ABERTA->value,
            ]);

        $useCase = new ReabrirProrrogarAvaliacaoUseCase($repo, $this->fakeTx());
        $res = $useCase->executar(
            $tenantId,
            5,
            42,
            ReabrirProrrogarAvaliacaoInput::fromArray([
                'motivo' => 'Aprovado pela diretoria de RH.',
                'data_fim_prazo' => '30/06/2026',
            ]),
            new DateTimeImmutable('2026-06-15'),
        );

        $this->assertSame(11, $res['prorrogacao_id']);
    }

    #[Test]
    public function reabrir_rejeita_inexistente_e_aberta(): void
    {
        $tenantId = TenantId::fromInt(10);
        $input = ReabrirProrrogarAvaliacaoInput::fromArray([
            'motivo' => 'Motivo válido com mais de dez caracteres.',
            'data_fim_prazo' => '30/06/2026',
        ]);

        $repoNull = $this->createStub(AvaliacaoRepository::class);
        $repoNull->method('buscarPorIdNoTenant')->willReturn(null);
        $useCaseNull = new ReabrirProrrogarAvaliacaoUseCase($repoNull, $this->fakeTx());

        try {
            $useCaseNull->executar($tenantId, 99, 1, $input, new DateTimeImmutable('2026-06-15'));
            $this->fail('Deveria lançar AvaliacaoNaoEncontradaException.');
        } catch (AvaliacaoNaoEncontradaException) {
            $this->assertTrue(true);
        }

        $repoAberta = $this->createStub(AvaliacaoRepository::class);
        $repoAberta->method('buscarPorIdNoTenant')->willReturn(new AvaliacaoSnapshot(
            id: 5,
            tenantId: $tenantId,
            status: StatusAvaliacao::ABERTA->value,
            dataInicioPrazoRaw: '2026-06-01 00:00:00',
            dataFimPrazoRaw: '2026-06-20 23:59:59',
        ));
        $useCaseAberta = new ReabrirProrrogarAvaliacaoUseCase($repoAberta, $this->fakeTx());

        $this->expectException(ReaberturaAvaliacaoNaoPermitidaException::class);
        $useCaseAberta->executar($tenantId, 5, 1, $input, new DateTimeImmutable('2026-06-15'));
    }
}
