<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Contracts;

use App\Domain\Recrutamento\ValueObjects\FatosVagaParaDescricao;
use App\Domain\Shared\ValueObjects\TenantId;

interface DadosVagaDescricaoRepository
{
    public function buscarFatosNoTenant(
        TenantId $tenantId,
        int $vagaId,
        ?int $municipioId,
        ?string $titulo,
    ): ?FatosVagaParaDescricao;

    public function empresaHabilitouIa(TenantId $tenantId): bool;
}
