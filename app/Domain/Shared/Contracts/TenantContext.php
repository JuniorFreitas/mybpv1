<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

use App\Domain\Shared\ValueObjects\TenantId;

interface TenantContext
{
    public function tenantIdAtual(): TenantId;

    public function usuarioIdAtual(): ?int;

    /** Empresa definida com `executarNaEmpresa()`, sem cair para o usuário logado. */
    public function empresaExplicita(): ?int;

    /**
     * Executa com a empresa definida (job, comando) e volta à anterior no fim, mesmo com erro.
     * A empresa explícita vale mais que a do usuário logado.
     */
    public function executarNaEmpresa(int $empresaId, callable $callback): mixed;
}
