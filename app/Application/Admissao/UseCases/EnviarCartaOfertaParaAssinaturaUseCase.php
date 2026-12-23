<?php

declare(strict_types=1);

namespace App\Application\Admissao\UseCases;

use App\Domain\Admissao\Contracts\CartaOfertaDespachanteGateway;
use App\Domain\Admissao\Contracts\CartaOfertaRepository;
use App\Domain\Admissao\Contracts\CotaAssinaturaCartaOfertaGateway;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Shared\Contracts\TenantContext;

final class EnviarCartaOfertaParaAssinaturaUseCase
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CartaOfertaRepository $repository,
        private readonly CotaAssinaturaCartaOfertaGateway $cotaGateway,
        private readonly CartaOfertaDespachanteGateway $despachante,
    ) {}

    public function executar(int $cartaOfertaId): void
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $usuarioId = (int) ($this->tenantContext->usuarioIdAtual() ?? 0);

        if ($cartaOfertaId <= 0) {
            throw new CartaOfertaNaoEncontradaException('Carta oferta não encontrada.');
        }

        $carta = $this->repository->buscarPorIdNoTenant($tenantId, $cartaOfertaId);
        if ($carta === null) {
            throw new CartaOfertaNaoEncontradaException('Carta oferta não encontrada.');
        }

        $carta->validarParaEnvioAssinatura();
        $this->cotaGateway->validarDisponibilidade($tenantId);
        $this->despachante->despacharEnvioAssinatura($tenantId, $carta->id(), $usuarioId);
    }
}
