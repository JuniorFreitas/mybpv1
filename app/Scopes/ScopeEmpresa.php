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
     * @return void
     */
    public function apply(Builder $builder, Model $model)
    {
        (new \App\Tenant\Scopes\ScopeEmpresa)->apply($builder, $model);
    }
}
