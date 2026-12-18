<?php

namespace App\Http\Middleware;

use App\Support\SanctumAbilityGuard;
use Closure;

class TemHabilidade
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $habilidade)
    {
        $usuario = auth()->user();

        if (!$usuario || !SanctumAbilityGuard::can($usuario, (string) $habilidade)) {
            return response()->json(['msg' => 'Não autorizado', 'success' => false], 403);
        }

        return $next($request);
    }
}
