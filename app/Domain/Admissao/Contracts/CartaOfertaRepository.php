<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Contracts;

use App\Domain\Admissao\Entities\CartaOfertaSnapshot;
use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Shared\ValueObjects\TenantId;

interface CartaOfertaRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $cartaOfertaId): ?CartaOfertaSnapshot;

    public function buscarPorTokenNoTenant(TenantId $tenantId, string $token): ?CartaOfertaSnapshot;

    public function registrarRespostaRh(
        TenantId $tenantId,
        int $cartaOfertaId,
        DecisaoRhCartaOferta $decisao,
        string $nomeUsuarioLog,
        string $dataHoraIso,
    ): void;
}
