<?php

declare(strict_types=1);

namespace App\Application\PontoEletronico\UseCases;

use App\Domain\PontoEletronico\Contracts\PontoEletronicoRepository;
use App\Domain\PontoEletronico\Entities\PeriodoPontoAutorizado;
use App\Domain\PontoEletronico\Exceptions\PeriodoPontoNaoAutorizadoException;
use App\Domain\Shared\Contracts\TenantContext;

final class ConsultarPeriodoPontoUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private PontoEletronicoRepository $repository,
    ) {}

    public function executar(int $pontoId, int $periodoId): PeriodoPontoAutorizado
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $usuarioId = $this->tenantContext->usuarioIdAtual();

        if ($usuarioId === null || $usuarioId <= 0 || $pontoId <= 0 || $periodoId <= 0) {
            throw new PeriodoPontoNaoAutorizadoException('Período de ponto não autorizado.');
        }

        $periodo = $this->repository->buscarPeriodoAutorizado($tenantId, $usuarioId, $pontoId, $periodoId);
        if ($periodo === null) {
            throw new PeriodoPontoNaoAutorizadoException('Período de ponto não autorizado.');
        }

        return $periodo;
    }
}
