<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Contracts;

use App\Domain\SaudeOcupacional\ValueObjects\PeriodicidadeAso;
use App\Domain\Shared\ValueObjects\TenantId;

interface PeriodicidadeAsoResolver
{
    public function resolverParaTipo(TenantId $tenantId, ?int $exameTipoId): ?PeriodicidadeAso;
}
