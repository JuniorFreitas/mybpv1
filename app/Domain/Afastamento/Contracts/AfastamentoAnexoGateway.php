<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\Contracts;

use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Shared\ValueObjects\TenantId;

interface AfastamentoAnexoGateway
{
    public function anexarTemporario(
        int $afastamentoId,
        AnexoTemporarioRef $anexo,
        TenantId $tenantId,
        ?int $usuarioId,
    ): bool;

    public function excluirAnexoDoTenant(
        int $anexoId,
        TenantId $tenantId,
        ?int $usuarioId,
    ): bool;

    public function arquivoPertenceAoTenant(string $nomeArquivo, TenantId $tenantId): bool;
}
