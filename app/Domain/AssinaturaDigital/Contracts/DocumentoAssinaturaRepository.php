<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Contracts;

use App\Domain\AssinaturaDigital\Entities\DocumentoAssinaturaSnapshot;
use App\Domain\AssinaturaDigital\ValueObjects\IdentificadorDocumentoAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;

interface DocumentoAssinaturaRepository
{
    public function buscarPorIdOuTokenNoTenant(
        TenantId $tenantId,
        IdentificadorDocumentoAssinatura $identificador,
    ): ?DocumentoAssinaturaSnapshot;

    public function cancelarNoTenant(TenantId $tenantId, int $documentoId, int $usuarioId): void;

    public function registrarEventoReenvio(
        TenantId $tenantId,
        int $documentoId,
        int $usuarioId,
        string $nomeUsuario,
    ): void;
}
