<?php

declare(strict_types=1);

namespace App\Application\SaudeOcupacional\UseCases;

use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\Shared\Contracts\TenantContext;

final class ConsultarResultadoExameUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private ResultadoExameRepository $repository,
    ) {}

    public function executar(int $exameFuncionarioId): ?int
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($exameFuncionarioId <= 0) {
            return null;
        }

        return $this->repository->encontrarIdResultadoPorExame($tenantId, $exameFuncionarioId);
    }
}
