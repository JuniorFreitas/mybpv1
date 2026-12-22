<?php

namespace App\Tenant\Scopes;

use App\Domain\Shared\Contracts\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ScopeEmpresa implements Scope
{
    /**
     * Filtra pela empresa em que o código roda:
     *
     * - empresa definida no `TenantContext` (`executarNaEmpresa()`, middleware de job `NaEmpresa`), se houver;
     * - senão, a do usuário logado;
     * - sem nenhuma das duas: em HTTP não devolve nada (fail-closed); em console/fila não filtra.
     */
    public function apply(Builder $builder, Model $model)
    {
        $explicita = app(TenantContext::class)->empresaExplicita();
        $user = auth()->user();

        if ($explicita === null && ! $user) {
            if (app()->runningInConsole()) {
                return;
            }

            $builder->whereRaw('0 = 1');

            return;
        }

        $empresaId = $explicita ?? $user->empresa_id;

        if ($model->hasCast('empresa_id')) {
            // E2-07 (etapa 4): coluna com a tabela (`ferias.empresa_id`); sem ela, um join com outra tabela
            // que também tem `empresa_id` quebrava ("ambiguous column").
            $builder->where($model->qualifyColumn('empresa_id'), $empresaId);

            return;
        }

        $builder->whereHas('Pessoa', function ($query) use ($empresaId) {
            $query->where($query->getModel()->qualifyColumn('empresa_id'), $empresaId);
        });
    }
}
