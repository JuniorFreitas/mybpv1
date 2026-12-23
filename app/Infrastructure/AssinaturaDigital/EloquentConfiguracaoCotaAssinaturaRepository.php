<?php

declare(strict_types=1);

namespace App\Infrastructure\AssinaturaDigital;

use App\Domain\AssinaturaDigital\Contracts\ConfiguracaoCotaAssinaturaRepository;
use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\ClienteConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EloquentConfiguracaoCotaAssinaturaRepository implements ConfiguracaoCotaAssinaturaRepository
{
    public function filtrarUsuariosDoTenant(TenantId $tenantId, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return DB::table('users')
            ->where('empresa_id', $tenantId->valor())
            ->whereNull('deleted_at')
            ->whereIn('id', $userIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function filtrarGruposDoTenant(TenantId $tenantId, array $grupoIds): array
    {
        if ($grupoIds === []) {
            return [];
        }

        return DB::table('papeis')
            ->where('empresa_id', $tenantId->valor())
            ->whereIn('id', $grupoIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function salvar(TenantId $tenantId, ConfiguracaoCotaAssinatura $config): void
    {
        $modelo = ClienteConfig::firstOrNew(['cliente_id' => $tenantId->valor()]);

        if (Schema::hasColumn('cliente_configs', 'limite_assinaturas_mensal')) {
            $modelo->limite_assinaturas_mensal = $config->limiteMensal;
        }
        if (Schema::hasColumn('cliente_configs', 'assinatura_alerta_user_ids')) {
            $modelo->assinatura_alerta_user_ids = $config->alertaUserIds;
        }
        if (Schema::hasColumn('cliente_configs', 'assinatura_alerta_grupo_ids')) {
            $modelo->assinatura_alerta_grupo_ids = $config->alertaGrupoIds;
        }

        $modelo->save();
    }
}
