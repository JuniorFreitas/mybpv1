<?php

namespace App\Support\Autorizacao;

use App\Models\Habilidade;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Registra no Gate cada habilidade cadastrada no sistema.
 *
 * No HTTP isso é feito pelo middleware CarregaHabilidades; jobs que dependem
 * de $user->can() precisam chamar este registrador, pois a fila não passa
 * pelo middleware.
 */
class RegistradorHabilidades
{
    public function registrar(): void
    {
        $habilidades = Habilidade::select('nome')->pluck('nome')->toArray();

        foreach ($habilidades as $habilidade) {
            Gate::define($habilidade, function (User $usuario) use ($habilidade) {
                return in_array($habilidade, $usuario->listaDeHabilidades(), true);
            });
        }
    }
}
