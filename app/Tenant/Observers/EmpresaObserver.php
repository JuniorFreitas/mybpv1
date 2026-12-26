<?php

namespace App\Tenant\Observers;

use Illuminate\Database\Eloquent\Model;

class EmpresaObserver
{
    /**
     * HTTP autenticado: sempre a empresa do usuário (o payload não escolhe empresa).
     * Console/fila: mantém a empresa já definida no model.
     */
    public function creating(Model $model)
    {
        if (auth()->check() && (!app()->runningInConsole() || $model->empresa_id === null)) {
            $model->setAttribute('empresa_id', auth()->user()->empresa_id);
        }
    }

    /**
     * Um registro nunca muda de empresa em atualização.
     */
    public function updating(Model $model)
    {
        $empresaOriginal = $model->getOriginal('empresa_id');

        if ($empresaOriginal !== null) {
            $model->setAttribute('empresa_id', $empresaOriginal);
            return;
        }

        if (auth()->check()) {
            $model->setAttribute('empresa_id', auth()->user()->empresa_id);
        }
    }
}
