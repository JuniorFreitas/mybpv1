<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica `config/permissoes_rotas.php`: quem não tem nenhuma das permissões da ação recebe 403.
 * Precisa vir depois de `habilidades`, que é quem define os gates do usuário.
 */
class ExigirPermissaoDaAcao
{
    public function handle(Request $request, Closure $next): Response
    {
        $acao = ltrim((string) $request->route()?->getActionName(), '\\');
        $permissoes = config('permissoes_rotas')[$acao] ?? null;

        abort_if($permissoes !== null && ! Gate::any($permissoes), 403);

        return $next($request);
    }
}
