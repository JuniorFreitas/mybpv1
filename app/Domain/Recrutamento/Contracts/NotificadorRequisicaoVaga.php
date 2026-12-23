<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Contracts;

use App\Domain\Shared\ValueObjects\TenantId;

interface NotificadorRequisicaoVaga
{
    public function notificar(TenantId $tenantId, int $requisicaoId): void;
}
