<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Recrutamento;

use App\Application\Recrutamento\DTOs\AprovarRequisicaoVagaInput;
use App\Application\Recrutamento\DTOs\SalvarRequisicaoVagaInput;
use App\Application\Recrutamento\UseCases\AprovarRequisicaoVagaUseCase;
use App\Application\Recrutamento\UseCases\AtualizarRequisicaoVagaUseCase;
use App\Application\Recrutamento\UseCases\CriarRequisicaoVagaUseCase;
use App\Domain\Recrutamento\Contracts\NotificadorRequisicaoVaga;
use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Entities\CampoCustomizadoRequisicao;
use App\Domain\Recrutamento\Entities\RequisicaoVagaEstadoAprovacao;
use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoAutorizadaException;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoConfiguradaException;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Recrutamento\Services\ValidadorCamposCustomizadosRequisicao;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RequisicaoVagaUseCasesTest extends TestCase
{
    #[Test]
    public function cria_e_atualiza_requisicao_validando_e_sanitizando_campos_custom(): void
    {
        $repo = $this->createMock(RequisicaoVagaRepository::class);
        $repo->expects($this->exactly(2))
            ->method('listarCamposCustomizadosNoTenant')
            ->willReturn([new CampoCustomizadoRequisicao(5, 'Justificativa', true)]);
        $repo->expects($this->once())
            ->method('criarRequisicao')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                77,
                ['quantidade' => 2],
                ['5' => 'Substituição'],
            )
            ->willReturn(42);
        $repo->expects($this->once())
            ->method('atualizarRequisicao')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                42,
                ['quantidade' => 3],
                ['5' => 'Aumento'],
            );

        $notificador = $this->createMock(NotificadorRequisicaoVaga::class);
        $notificador->expects($this->once())
            ->method('notificar')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 42);

        $criar = new CriarRequisicaoVagaUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            new ValidadorCamposCustomizadosRequisicao,
            $notificador,
        );
        $id = $criar->executar(new SalvarRequisicaoVagaInput(['quantidade' => 2], ['5' => 'Substituição', '99' => 'lixo'], 77));
        $this->assertSame(42, $id);

        $atualizar = new AtualizarRequisicaoVagaUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            new ValidadorCamposCustomizadosRequisicao,
        );
        $atualizar->executar(42, new SalvarRequisicaoVagaInput(['quantidade' => 3], ['5' => 'Aumento'], 77));

        $this->expectException(RequisicaoVagaNaoEncontradaException::class);
        $atualizar->executar(0, new SalvarRequisicaoVagaInput([], [], 77));
    }

    #[Test]
    public function aprova_nas_tres_etapas_e_bloqueia_regras_de_extra_e_ausencia(): void
    {
        $tenant = TenantId::fromInt(10);
        $repo = $this->createMock(RequisicaoVagaRepository::class);
        $repo->expects($this->once())->method('configuracaoAprovacaoExtraAtiva')->willReturn(true);
        $repo->expects($this->once())
            ->method('buscarEstadoAprovacaoNoTenant')
            ->willReturn(new RequisicaoVagaEstadoAprovacao(15, $tenant, 'aprovado', 'aprovado', null));
        $repo->expects($this->once())
            ->method('registrarAprovacao')
            ->with(
                $this->callback(fn (TenantId $t) => $t->valor() === 10),
                15,
                EtapaAprovacaoRequisicaoVaga::RH,
                DecisaoRequisicaoVaga::APROVADO,
                88,
                'OK RH',
                '2026-12-19 10:00:00',
            );

        $notificador = $this->createMock(NotificadorRequisicaoVaga::class);
        $notificador->expects($this->once())->method('notificar');

        $useCase = new AprovarRequisicaoVagaUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repo,
            $notificador,
        );

        $useCase->executar(new AprovarRequisicaoVagaInput(
            15,
            EtapaAprovacaoRequisicaoVaga::RH,
            'aprovado',
            'OK RH',
            88,
            '2026-12-19 10:00:00',
        ));

        // Extra não configurado
        $repoSemExtra = $this->createStub(RequisicaoVagaRepository::class);
        $repoSemExtra->method('configuracaoAprovacaoExtraAtiva')->willReturn(false);

        try {
            (new AprovarRequisicaoVagaUseCase(
                $this->tenantContext(10),
                $this->transactionManagerDireto(),
                $repoSemExtra,
                $this->createStub(NotificadorRequisicaoVaga::class),
            ))->executar(new AprovarRequisicaoVagaInput(15, EtapaAprovacaoRequisicaoVaga::EXTRA, 'aprovado', null, 88, '2026-12-19 10:00:00'));
            $this->fail('Esperava AprovacaoExtraRequisicaoNaoConfiguradaException.');
        } catch (AprovacaoExtraRequisicaoNaoConfiguradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Extra sem permissão
        $repoSemPerm = $this->createStub(RequisicaoVagaRepository::class);
        $repoSemPerm->method('configuracaoAprovacaoExtraAtiva')->willReturn(true);
        $repoSemPerm->method('usuarioPodeAprovarExtra')->willReturn(false);

        try {
            (new AprovarRequisicaoVagaUseCase(
                $this->tenantContext(10),
                $this->transactionManagerDireto(),
                $repoSemPerm,
                $this->createStub(NotificadorRequisicaoVaga::class),
            ))->executar(new AprovarRequisicaoVagaInput(15, EtapaAprovacaoRequisicaoVaga::EXTRA, 'aprovado', null, 88, '2026-12-19 10:00:00'));
            $this->fail('Esperava AprovacaoExtraRequisicaoNaoAutorizadaException.');
        } catch (AprovacaoExtraRequisicaoNaoAutorizadaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Requisição ausente
        $repoAusente = $this->createStub(RequisicaoVagaRepository::class);
        $repoAusente->method('buscarEstadoAprovacaoNoTenant')->willReturn(null);

        $this->expectException(RequisicaoVagaNaoEncontradaException::class);
        (new AprovarRequisicaoVagaUseCase(
            $this->tenantContext(10),
            $this->transactionManagerDireto(),
            $repoAusente,
            $this->createStub(NotificadorRequisicaoVaga::class),
        ))->executar(new AprovarRequisicaoVagaInput(999, EtapaAprovacaoRequisicaoVaga::GESTOR, 'aprovado', null, 88, '2026-12-19 10:00:00'));
    }

    private function tenantContext(int $empresaId): TenantContext
    {
        $ctx = $this->createStub(TenantContext::class);
        $ctx->method('tenantIdAtual')->willReturn(TenantId::fromInt($empresaId));
        $ctx->method('usuarioIdAtual')->willReturn(1);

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
