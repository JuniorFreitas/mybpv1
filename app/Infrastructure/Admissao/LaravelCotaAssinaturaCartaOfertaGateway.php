<?php

declare(strict_types=1);

namespace App\Infrastructure\Admissao;

use App\Domain\Admissao\Contracts\CotaAssinaturaCartaOfertaGateway;
use App\Domain\Admissao\Exceptions\CotaAssinaturaIndisponivelException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use RuntimeException;

final class LaravelCotaAssinaturaCartaOfertaGateway implements CotaAssinaturaCartaOfertaGateway
{
    public function __construct(
        private readonly AssinaturaCotaService $cotaService,
    ) {}

    public function validarDisponibilidade(TenantId $tenantId): void
    {
        try {
            $this->cotaService->validarDisponibilidadeOrFail($tenantId->valor());
        } catch (RuntimeException $e) {
            throw new CotaAssinaturaIndisponivelException($e->getMessage(), previous: $e);
        }
    }
}
