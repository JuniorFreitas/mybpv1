<?php

namespace App\Infrastructure\Shared\Queue;

use App\Infrastructure\Shared\Tenant\ComoUsuario;
use App\Models\User;
use Closure;

/**
 * E2-07 / D-021 — roda o job como o usuário que pediu (exportação, importação, envio de assinatura),
 * no lugar de `auth()->login()` / `loginUsingId()` / `onceUsingId()` dentro do `handle()`.
 *
 *     public function middleware(): array
 *     {
 *         return [new ComoQuemPediu($this->userId)];
 *     }
 *
 * Usa `ComoUsuario`: não grava sessão, não mexe no `remember_token`, roda na empresa do
 * usuário e no fim volta ao usuário de antes. Usuário que não existe mais: o job roda sem usuário e
 * trata isso como já tratava (os jobs buscam o usuário e lançam exceção) — como o `loginUsingId()`,
 * que só devolvia `false`.
 */
final class ComoQuemPediu
{
    public function __construct(private readonly int|string|null $usuarioId) {}

    public function handle(object $job, Closure $next): mixed
    {
        $usuario = $this->usuarioId ? User::find((int) $this->usuarioId) : null;

        if (! $usuario) {
            return $next($job);
        }

        return app(ComoUsuario::class)->executar($usuario, fn () => $next($job));
    }
}
