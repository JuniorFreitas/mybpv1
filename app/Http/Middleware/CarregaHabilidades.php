<?php

namespace App\Http\Middleware;

use App\Models\Papel;
use App\Support\Autorizacao\RegistradorHabilidades;
use Closure;
use Illuminate\Http\Request;

class CarregaHabilidades
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->user()->ativo || !$this->verificaSeGrupoEstaAtivo()) {
            return redirect()->route('logout');
        }
        (new RegistradorHabilidades())->registrar();

        return $next($request);
    }

    private function verificaSeGrupoEstaAtivo()
    {
        return (bool)Papel::whereId(auth()->user()->grupo_id)->where('ativo', true)->first();
    }
}
