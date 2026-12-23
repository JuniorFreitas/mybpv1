<?php

declare(strict_types=1);

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Domain\Shared\ValueObjects\TenantId;

/**
 * Resolve o tenant autenticado a partir da sessão/guard do Laravel.
 */
final class LaravelTenantContext implements TenantContext
{
    private ?int $empresaExplicita = null;

    public function tenantIdAtual(): TenantId
    {
        $empresaId = $this->empresaExplicita ?? auth()->user()?->empresa_id;

        if (! is_numeric($empresaId) || (int) $empresaId <= 0) {
            throw new TenantNaoResolvidoException('Tenant não resolvido no contexto atual.');
        }

        return TenantId::fromInt((int) $empresaId);
    }

    public function usuarioIdAtual(): ?int
    {
        $id = auth()->id();

        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    public function empresaExplicita(): ?int
    {
        return $this->empresaExplicita;
    }

    public function executarNaEmpresa(int $empresaId, callable $callback): mixed
    {
        $anterior = $this->empresaExplicita;
        $this->empresaExplicita = $empresaId;

        try {
            return $callback();
        } finally {
            $this->empresaExplicita = $anterior;
        }
    }
}
