<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Admissao;

use App\Application\Admissao\DTOs\ResponderCartaOfertaRhInput;
use App\Application\Admissao\UseCases\EnviarCartaOfertaParaAssinaturaUseCase;
use App\Application\Admissao\UseCases\ResponderCartaOfertaRhUseCase;
use App\Domain\Admissao\Contracts\CartaOfertaDespachanteGateway;
use App\Domain\Admissao\Contracts\CartaOfertaRepository;
use App\Domain\Admissao\Contracts\CotaAssinaturaCartaOfertaGateway;
use App\Domain\Admissao\Entities\CartaOfertaSnapshot;
use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Enums\StatusCartaOferta;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartaOfertaUseCasesTest extends TestCase
{
    #[Test]
    public function envia_carta_oferta_para_assinatura_apos_validar_cota(): void
    {
        $tenant = TenantId::fromInt(10);
        $carta = new CartaOfertaSnapshot(7, $tenant, 'tok-7', StatusCartaOferta::PENDENTE_ANEXO->value, 'MyBPIN', 50, 'cand@ex.com');

        $repo = $this->createMock(CartaOfertaRepository::class);
        $repo->expects($this->once())
            ->method('buscarPorIdNoTenant')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 7)
            ->willReturn($carta);

        $cota = $this->createMock(CotaAssinaturaCartaOfertaGateway::class);
        $cota->expects($this->once())->method('validarDisponibilidade');

        $despachante = $this->createMock(CartaOfertaDespachanteGateway::class);
        $despachante->expects($this->once())
            ->method('despacharEnvioAssinatura')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 7, 99);

        $useCase = new EnviarCartaOfertaParaAssinaturaUseCase($this->tenantContext(10, 99), $repo, $cota, $despachante);
        $useCase->executar(7);

        $this->expectException(CartaOfertaNaoEncontradaException::class);
        $useCase->executar(0);
    }

    #[Test]
    public function responde_carta_oferta_aceite_sgi_e_recusa(): void
    {
        $tenant = TenantId::fromInt(10);
        $cartaSgi = new CartaOfertaSnapshot(9, $tenant, 'tok-sgi', StatusCartaOferta::AGUARDANDO_RH->value, 'SGI', 50, 'cand@ex.com');

        $repo = $this->createMock(CartaOfertaRepository::class);
        $repo->expects($this->exactly(2))
            ->method('buscarPorTokenNoTenant')
            ->willReturn($cartaSgi);
        $repo->expects($this->exactly(2))
            ->method('registrarRespostaRh');

        $despachante = $this->createMock(CartaOfertaDespachanteGateway::class);
        $despachante->expects($this->once())->method('sincronizarSgiSeNecessario')->with(['id' => 1]);
        $despachante->expects($this->once())->method('notificarPosAceiteRh');

        $useCase = new ResponderCartaOfertaRhUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $despachante,
        );

        // Aceite SGI sincroniza SGI e notifica pós-aceite
        $useCase->executar(new ResponderCartaOfertaRhInput(
            token: 'tok-sgi',
            resposta: DecisaoRhCartaOferta::ACEITO_RH->value,
            usuarioId: 99,
            nomeUsuarioLog: 'Analista',
            dataHoraIso: '2026-12-19 10:00:00',
            integraSgiPayload: ['id' => 1],
        ));

        // Recusa não sincroniza SGI nem notifica pós-aceite
        $useCase->executar(new ResponderCartaOfertaRhInput(
            token: 'tok-sgi',
            resposta: DecisaoRhCartaOferta::RECUSADO_RH->value,
            usuarioId: 99,
            nomeUsuarioLog: 'Analista',
            dataHoraIso: '2026-12-19 11:00:00',
        ));
    }

    #[Test]
    public function rejeita_token_vazio_ou_nao_encontrado(): void
    {
        $repo = $this->createStub(CartaOfertaRepository::class);
        $repo->method('buscarPorTokenNoTenant')->willReturn(null);

        $useCase = new ResponderCartaOfertaRhUseCase(
            $this->tenantContext(10, 99),
            $this->transactionManagerDireto(),
            $repo,
            $this->createStub(CartaOfertaDespachanteGateway::class),
        );

        try {
            $useCase->executar(new ResponderCartaOfertaRhInput('  ', DecisaoRhCartaOferta::ACEITO_RH->value, 99, 'U', '2026-12-19 10:00:00'));
            $this->fail('Esperava CartaOfertaNaoEncontradaException para token vazio.');
        } catch (CartaOfertaNaoEncontradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(CartaOfertaNaoEncontradaException::class);
        $useCase->executar(new ResponderCartaOfertaRhInput('nao-existe', DecisaoRhCartaOferta::ACEITO_RH->value, 99, 'U', '2026-12-19 10:00:00'));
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
