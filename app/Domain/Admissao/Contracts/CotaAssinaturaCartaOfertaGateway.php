<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Contracts;

use App\Domain\Shared\ValueObjects\TenantId;

interface CotaAssinaturaCartaOfertaGateway
{
    public function validarDisponibilidade(TenantId $tenantId): void;
}
