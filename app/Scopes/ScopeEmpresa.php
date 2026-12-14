<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Escopo legado — fail-closed como App\Tenant\Scopes\ScopeEmpresa.
 * Preferir TenantTrait / App\Tenant\Scopes\ScopeEmpresa em models novos.
 */
class ScopeEmpresa implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param \Illuminate\Database\Eloquent\Builder $builder
     * @param \Illuminate\Database\Eloquent\Model $model
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        $user = auth()->user();

        if (!$user) {
            if (app()->runningInConsole()) {
                return;
            }

            $builder->whereRaw('0 = 1');
            return;
        }

        if ($model->hasCast('empresa_id')) {
            $builder->where('empresa_id', $user->empresa_id);
            return;
        }

        $builder->whereHas('Pessoa', function ($query) use ($user) {
            $query->whereEmpresaId($user->empresa_id);
        });
    }
}
