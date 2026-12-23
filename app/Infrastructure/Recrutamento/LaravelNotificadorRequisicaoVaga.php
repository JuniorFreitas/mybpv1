<?php

declare(strict_types=1);

namespace App\Infrastructure\Recrutamento;

use App\Domain\Recrutamento\Contracts\NotificadorRequisicaoVaga;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Jobs\RequisicaoVaga\JobNotificacaoRecursiva;

final class LaravelNotificadorRequisicaoVaga implements NotificadorRequisicaoVaga
{
    public function notificar(TenantId $tenantId, int $requisicaoId): void
    {
        JobNotificacaoRecursiva::dispatch($requisicaoId, $tenantId->valor());
    }
}
