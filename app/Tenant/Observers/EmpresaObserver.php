<?php

namespace App\Tenant\Observers;

use App\Domain\Shared\Contracts\TenantContext;
use Illuminate\Database\Eloquent\Model;

class EmpresaObserver
{
    /**
     * Ao criar: o registro é da empresa em que o código roda (`TenantContext`, senão a do usuário
     * logado); sem nenhuma das duas, fica o `empresa_id` informado.
     *
     * @return void
     */
    public function creating(Model $model)
    {
        $model->setAttribute('empresa_id', $this->empresaAtual() ?? $model->empresa_id);
    }

    /**
     * Ao atualizar, o registro continua na empresa que já tinha (antes virava o do usuário logado).
     * Registro sem empresa recebe a empresa em que o código roda.
     *
     * @return void
     */
    public function updating(Model $model)
    {
        // Registro lido sem a coluna (select parcial): não há como saber a empresa, então não se grava nada.
        if (! array_key_exists('empresa_id', $model->getRawOriginal()) && ! $model->isDirty('empresa_id')) {
            return;
        }

        $original = $model->getOriginal('empresa_id');
        if (! empty($original)) {
            $model->setAttribute('empresa_id', $original);

            return;
        }

        $model->setAttribute('empresa_id', $this->empresaAtual() ?? $model->empresa_id);
    }

    private function empresaAtual(): mixed
    {
        return app(TenantContext::class)->empresaExplicita() ?? auth()->user()?->empresa_id;
    }
}
