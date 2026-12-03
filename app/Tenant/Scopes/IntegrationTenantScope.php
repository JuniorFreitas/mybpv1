<?php

namespace App\Tenant\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Escopo estritamente fail-closed para tabelas do Integration Hub (coluna tenant_id).
 *
 * - Usuário autenticado: filtra sempre por auth()->user()->empresa_id.
 * - Sem usuário autenticado (guest HTTP, fila, scheduler, API interna): retorna 0 linhas
 *   a menos que o serviço remova explicitamente o escopo e aplique tenant_id controlado.
 */
class IntegrationTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->empresa_id) {
            $builder->whereRaw('0 = 1');

            return;
        }

        $builder->where($model->qualifyColumn('tenant_id'), (int) $user->empresa_id);
    }
}
