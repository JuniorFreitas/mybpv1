<?php

namespace App\Infrastructure\Shared\Tenant;

use App\Domain\Shared\Contracts\TenantContext;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * E2-07 (etapa 6) — roda um trecho "como" um usuário, para rotina sem login (job, comando) que chama
 * código que lê `auth()->user()` (ex.: `auth()->user()->empresa_id` em scopes de model).
 *
 * Diferente de `Auth::login()` + `Auth::logout()`:
 * - não grava nada na sessão nem dispara os eventos de login/logout;
 * - não troca o `remember_token` do usuário (o `logout()` troca, e o "lembrar-me" dele caía a cada execução);
 * - no fim volta ao usuário que estava antes (ou a nenhum), mesmo com exceção — um job `sync` dentro da
 *   requisição não troca o usuário da tela;
 * - roda na empresa do usuário também pelo `TenantContext`.
 */
final class ComoUsuario
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function executar(User $usuario, callable $callback): mixed
    {
        $guard = $this->auth->guard();
        $anterior = $guard->hasUser() ? $guard->user() : null;
        $guard->setUser($usuario);

        try {
            return $usuario->empresa_id === null
                ? $callback()
                : $this->tenant->executarNaEmpresa((int) $usuario->empresa_id, $callback);
        } finally {
            if ($anterior !== null) {
                $guard->setUser($anterior);
            } elseif (method_exists($guard, 'forgetUser')) {
                $guard->forgetUser();
            }
        }
    }
}
