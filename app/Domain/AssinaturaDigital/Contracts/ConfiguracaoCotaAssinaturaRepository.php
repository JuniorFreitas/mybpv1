<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Contracts;

use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;

interface ConfiguracaoCotaAssinaturaRepository
{
    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    public function filtrarUsuariosDoTenant(TenantId $tenantId, array $userIds): array;

    /**
     * @param  list<int>  $grupoIds
     * @return list<int>
     */
    public function filtrarGruposDoTenant(TenantId $tenantId, array $grupoIds): array;

    public function salvar(TenantId $tenantId, ConfiguracaoCotaAssinatura $config): void;
}
