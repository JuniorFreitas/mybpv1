<?php

declare(strict_types=1);

namespace Tests\Unit\Application\AssinaturaDigital;

use App\Application\AssinaturaDigital\DTOs\SalvarConfiguracaoCotaInput;
use App\Application\AssinaturaDigital\UseCases\CancelarDocumentoAssinaturaUseCase;
use App\Application\AssinaturaDigital\UseCases\ReenviarEmailDocumentoAssinaturaUseCase;
use App\Application\AssinaturaDigital\UseCases\SalvarConfiguracaoCotaAssinaturaUseCase;
use App\Domain\AssinaturaDigital\Contracts\ConfiguracaoCotaAssinaturaRepository;
use App\Domain\AssinaturaDigital\Contracts\DespachanteEmailAssinaturaGateway;
use App\Domain\AssinaturaDigital\Contracts\DocumentoAssinaturaRepository;
use App\Domain\AssinaturaDigital\Entities\DocumentoAssinaturaSnapshot;
use App\Domain\AssinaturaDigital\Exceptions\ConfiguracaoCotaAssinaturaInvalidaException;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaStatusInvalidoException;
use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AssinaturaDigitalUseCasesTest extends TestCase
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
    public function cancelar_executa_em_transacao_e_rejeita_inexistente_ou_status_invalido(): void
    {
        $tenantId = TenantId::fromInt(10);

        $repoOk = $this->createMock(DocumentoAssinaturaRepository::class);
        $repoOk->method('buscarPorIdOuTokenNoTenant')->willReturn(
            new DocumentoAssinaturaSnapshot(7, $tenantId, 'tok-7', 'em_assinatura', null)
        );
        $repoOk->expects($this->once())->method('cancelarNoTenant')->with($tenantId, 7, 99);

        (new CancelarDocumentoAssinaturaUseCase($repoOk, $this->fakeTx()))->executar($tenantId, 7, 99);

        $repoNull = $this->createStub(DocumentoAssinaturaRepository::class);
        $repoNull->method('buscarPorIdOuTokenNoTenant')->willReturn(null);
        try {
            (new CancelarDocumentoAssinaturaUseCase($repoNull, $this->fakeTx()))->executar($tenantId, 99, 1);
            $this->fail('Deveria lançar DocumentoAssinaturaNaoEncontradoException.');
        } catch (DocumentoAssinaturaNaoEncontradoException) {
            $this->assertTrue(true);
        }

        $repoConcluido = $this->createStub(DocumentoAssinaturaRepository::class);
        $repoConcluido->method('buscarPorIdOuTokenNoTenant')->willReturn(
            new DocumentoAssinaturaSnapshot(8, $tenantId, 'tok-8', 'concluido', 15)
        );
        $this->expectException(DocumentoAssinaturaStatusInvalidoException::class);
        (new CancelarDocumentoAssinaturaUseCase($repoConcluido, $this->fakeTx()))->executar($tenantId, 8, 1);
    }

    #[Test]
    public function reenviar_email_despacha_job_e_registra_evento(): void
    {
        $tenantId = TenantId::fromInt(10);

        $repo = $this->createMock(DocumentoAssinaturaRepository::class);
        $repo->method('buscarPorIdOuTokenNoTenant')->willReturn(
            new DocumentoAssinaturaSnapshot(12, $tenantId, 'tok-12', 'em_assinatura', null)
        );
        $repo->expects($this->once())->method('registrarEventoReenvio')->with($tenantId, 12, 5, 'Gestor RH');

        $despachante = $this->createMock(DespachanteEmailAssinaturaGateway::class);
        $despachante->expects($this->once())->method('despacharReenvio')->with(12);

        $id = (new ReenviarEmailDocumentoAssinaturaUseCase($repo, $despachante, $this->fakeTx()))
            ->executar($tenantId, 'tok-12', 5, 'Gestor RH');

        $this->assertSame(12, $id);

        $repoNull = $this->createStub(DocumentoAssinaturaRepository::class);
        $repoNull->method('buscarPorIdOuTokenNoTenant')->willReturn(null);
        $despachanteNoop = $this->createStub(DespachanteEmailAssinaturaGateway::class);
        $this->expectException(DocumentoAssinaturaNaoEncontradoException::class);
        (new ReenviarEmailDocumentoAssinaturaUseCase($repoNull, $despachanteNoop, $this->fakeTx()))
            ->executar($tenantId, 'inexistente', 5, 'Gestor RH');
    }

    #[Test]
    public function salvar_config_bloqueia_usuarios_ou_grupos_de_outro_tenant_e_persiste_quando_valido(): void
    {
        $tenantId = TenantId::fromInt(10);

        $repoOk = $this->createMock(ConfiguracaoCotaAssinaturaRepository::class);
        $repoOk->method('filtrarUsuariosDoTenant')->with($tenantId, [1, 2])->willReturn([1, 2]);
        $repoOk->method('filtrarGruposDoTenant')->with($tenantId, [3])->willReturn([3]);
        $repoOk->expects($this->once())->method('salvar')->with(
            $tenantId,
            $this->callback(fn (ConfiguracaoCotaAssinatura $c): bool => $c->limiteMensal === 100
                && $c->alertaUserIds === [1, 2]
                && $c->alertaGrupoIds === [3])
        );

        (new SalvarConfiguracaoCotaAssinaturaUseCase($repoOk, $this->fakeTx()))->executar(
            $tenantId,
            SalvarConfiguracaoCotaInput::fromArray([
                'limite_assinaturas_mensal' => '100',
                'assinatura_alerta_user_ids' => [2, 1],
                'assinatura_alerta_grupo_ids' => [3],
            ])
        );

        $repoUserInvalido = $this->createStub(ConfiguracaoCotaAssinaturaRepository::class);
        $repoUserInvalido->method('filtrarUsuariosDoTenant')->willReturn([1]);
        try {
            (new SalvarConfiguracaoCotaAssinaturaUseCase($repoUserInvalido, $this->fakeTx()))->executar(
                $tenantId,
                SalvarConfiguracaoCotaInput::fromArray([
                    'limite_assinaturas_mensal' => null,
                    'assinatura_alerta_user_ids' => [1, 999],
                ])
            );
            $this->fail('Deveria rejeitar usuário de outro tenant.');
        } catch (ConfiguracaoCotaAssinaturaInvalidaException $e) {
            $this->assertSame('Um ou mais usuários de alerta não pertencem à empresa.', $e->getMessage());
        }

        $repoGrupoInvalido = $this->createStub(ConfiguracaoCotaAssinaturaRepository::class);
        $repoGrupoInvalido->method('filtrarGruposDoTenant')->willReturn([]);
        $this->expectException(ConfiguracaoCotaAssinaturaInvalidaException::class);
        (new SalvarConfiguracaoCotaAssinaturaUseCase($repoGrupoInvalido, $this->fakeTx()))->executar(
            $tenantId,
            SalvarConfiguracaoCotaInput::fromArray([
                'limite_assinaturas_mensal' => 10,
                'assinatura_alerta_grupo_ids' => [777],
            ])
        );
    }
}
