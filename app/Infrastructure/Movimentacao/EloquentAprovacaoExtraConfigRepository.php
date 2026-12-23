<?php

declare(strict_types=1);

namespace App\Infrastructure\Movimentacao;

use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\AprovacaoExtraConfig;
use App\Models\User;

final class EloquentAprovacaoExtraConfigRepository implements AprovacaoExtraConfigRepository
{
    public function buscarAtiva(TenantId $tenantId, TipoMovimentacao $tipo): ?ConfiguracaoAprovacaoExtra
    {
        $model = AprovacaoExtraConfig::withoutGlobalScopes()
            ->select(['id', 'empresa_id', 'tipo_processo', 'nome_aprovacao', 'usuarios_autorizados', 'ativo'])
            ->where('empresa_id', $tenantId->valor())
            ->where('tipo_processo', $tipo->value)
            ->where('ativo', true)
            ->first();

        if (! $model) {
            return null;
        }

        $usuarios = [];
        if (is_array($model->usuarios_autorizados)) {
            foreach ($model->usuarios_autorizados as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $usuarios[] = (int) $id;
                }
            }
        }

        return new ConfiguracaoAprovacaoExtra(
            tenantId: $tenantId,
            tipo: $tipo,
            nomeAprovacao: (string) $model->nome_aprovacao,
            ativo: (bool) $model->ativo,
            usuariosAutorizados: array_values(array_unique($usuarios)),
        );
    }

    public function usuarioPertenceAoTenant(int $usuarioId, TenantId $tenantId): bool
    {
        if ($usuarioId <= 0) {
            return false;
        }

        return User::withoutGlobalScopes()
            ->whereKey($usuarioId)
            ->where('empresa_id', $tenantId->valor())
            ->where('ativo', true)
            ->exists();
    }

    public function usuarioPossuiPrivilegioRhNoTenant(int $usuarioId, TenantId $tenantId): bool
    {
        if ($usuarioId <= 0) {
            return false;
        }

        return User::withoutGlobalScopes()
            ->selectRaw('1')
            ->join('papeis', 'users.grupo_id', '=', 'papeis.id')
            ->join('papeis_habilidades', 'papeis.id', '=', 'papeis_habilidades.papel_id')
            ->join('habilidades', 'papeis_habilidades.habilidade_id', '=', 'habilidades.id')
            ->where('users.id', $usuarioId)
            ->where('users.empresa_id', $tenantId->valor())
            ->where('users.ativo', true)
            ->where('users.tipo', '<>', User::EMPRESA)
            ->whereIn('habilidades.nome', ['privilegio_gestao_rh', 'privilegio_aprovar_por_rh'])
            ->limit(1)
            ->exists();
    }
}
