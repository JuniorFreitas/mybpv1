<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Treinamento;

use App\Application\Treinamento\DTOs\SalvarPadraoTreinamentoInput;
use App\Application\Treinamento\Support\ValidadorReferenciasPadraoTreinamento;
use App\Application\Treinamento\UseCases\AtualizarPadraoTreinamentoUseCase;
use App\Application\Treinamento\UseCases\CriarPadraoTreinamentoUseCase;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoNaoEncontradoException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TreinamentoUseCasesTest extends TestCase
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
    public function criar_gera_slug_unico_valida_referencias_e_persiste(): void
    {
        $tenantId = TenantId::fromInt(10);
        $repo = $this->createMock(PadraoTreinamentoRepository::class);
        $repo->method('carteiraVisivelNoTenant')->with($tenantId, 2)->willReturn(true);
        $repo->method('etiquetaVisivelNoTenant')->with($tenantId, 4)->willReturn(true);
        $repo->method('filtrarFiliaisAtivasDoTenant')->with($tenantId, [11])->willReturn([11]);
        $repo->method('filtrarVencimentosDoTenant')->with($tenantId, [21])->willReturn([21]);
        $repo->method('slugExisteNoTenant')->willReturnMap([
            [$tenantId, 'nr-10', true],
            [$tenantId, 'nr-10-2', false],
        ]);
        $repo->expects($this->once())
            ->method('criar')
            ->with($tenantId, $this->anything(), 'nr-10-2')
            ->willReturn(88);

        $useCase = new CriarPadraoTreinamentoUseCase(
            $repo,
            new ValidadorReferenciasPadraoTreinamento($repo),
            $this->fakeTx(),
        );

        $id = $useCase->executar($tenantId, SalvarPadraoTreinamentoInput::fromArray([
            'nome' => 'NR 10',
            'tem_carteira' => true,
            'carteira_treinamento_id' => '2',
            'tem_etiqueta_bloqueio' => true,
            'etiqueta_bloqueio_id' => '4',
            'lotacoes' => [['is_matriz' => true], ['is_matriz' => false, 'cliente_filial_id' => 11]],
            'vencimento_ids' => [21],
        ]));

        $this->assertSame(88, $id);
    }

    #[Test]
    public function validador_bloqueia_referencias_de_outro_tenant(): void
    {
        $tenantId = TenantId::fromInt(10);
        $baseInput = [
            'nome' => 'Padrão X',
            'tem_carteira' => true,
            'carteira_treinamento_id' => 2,
            'tem_etiqueta_bloqueio' => true,
            'etiqueta_bloqueio_id' => 4,
            'lotacoes' => [['is_matriz' => false, 'cliente_filial_id' => 11]],
            'vencimento_ids' => [21],
        ];

        $cenarios = [
            ['carteira' => false, 'etiqueta' => true, 'filiais' => [11], 'venc' => [21], 'campo' => 'carteira_treinamento_id'],
            ['carteira' => true, 'etiqueta' => false, 'filiais' => [11], 'venc' => [21], 'campo' => 'etiqueta_bloqueio_id'],
            ['carteira' => true, 'etiqueta' => true, 'filiais' => [], 'venc' => [21], 'campo' => 'lotacoes'],
            ['carteira' => true, 'etiqueta' => true, 'filiais' => [11], 'venc' => [], 'campo' => 'vencimento_ids'],
        ];

        foreach ($cenarios as $cenario) {
            $repo = $this->createStub(PadraoTreinamentoRepository::class);
            $repo->method('carteiraVisivelNoTenant')->willReturn($cenario['carteira']);
            $repo->method('etiquetaVisivelNoTenant')->willReturn($cenario['etiqueta']);
            $repo->method('filtrarFiliaisAtivasDoTenant')->willReturn($cenario['filiais']);
            $repo->method('filtrarVencimentosDoTenant')->willReturn($cenario['venc']);

            $useCase = new CriarPadraoTreinamentoUseCase(
                $repo,
                new ValidadorReferenciasPadraoTreinamento($repo),
                $this->fakeTx(),
            );

            try {
                $useCase->executar($tenantId, SalvarPadraoTreinamentoInput::fromArray($baseInput));
                $this->fail("Esperava exceção no campo {$cenario['campo']}.");
            } catch (PadraoTreinamentoInvalidoException $e) {
                $this->assertSame($cenario['campo'], $e->campo);
            }
        }
    }

    #[Test]
    public function atualizar_bloqueia_inexistente_e_atualiza_quando_valido(): void
    {
        $tenantId = TenantId::fromInt(10);
        $input = SalvarPadraoTreinamentoInput::fromArray([
            'nome' => 'Atualizado',
            'lotacoes' => [['is_matriz' => true]],
        ]);

        $repoOk = $this->createMock(PadraoTreinamentoRepository::class);
        $repoOk->method('existeNoTenant')->with($tenantId, 5)->willReturn(true);
        $repoOk->expects($this->once())->method('atualizar')->with($tenantId, 5, $this->anything());

        (new AtualizarPadraoTreinamentoUseCase(
            $repoOk,
            new ValidadorReferenciasPadraoTreinamento($repoOk),
            $this->fakeTx(),
        ))->executar($tenantId, 5, $input);

        $repoNull = $this->createStub(PadraoTreinamentoRepository::class);
        $repoNull->method('existeNoTenant')->willReturn(false);

        $this->expectException(PadraoTreinamentoNaoEncontradoException::class);
        (new AtualizarPadraoTreinamentoUseCase(
            $repoNull,
            new ValidadorReferenciasPadraoTreinamento($repoNull),
            $this->fakeTx(),
        ))->executar($tenantId, 99, $input);
    }
}
