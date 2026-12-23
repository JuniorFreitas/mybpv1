<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Contracts;

use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;
use App\Domain\Shared\ValueObjects\TenantId;

interface AnexoResultadoExameGateway
{
    /**
     * @param  list<AnexoResultadoExameRef>  $anexos
     */
    public function anexarTemporarios(TenantId $tenantId, int $resultadoId, array $anexos, ?int $usuarioId): void;

    /**
     * @param  list<int>  $anexoIds
     */
    public function removerAnexosPorIds(TenantId $tenantId, int $resultadoId, array $anexoIds): void;

    public function removerTodosAnexos(TenantId $tenantId, int $resultadoId): void;
}
