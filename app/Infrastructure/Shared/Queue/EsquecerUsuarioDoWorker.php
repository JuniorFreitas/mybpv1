<?php

declare(strict_types=1);

namespace App\Infrastructure\Shared\Queue;

use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * O worker roda vários jobs no mesmo processo. `auth()->login()` grava o id na sessão (que também
 * sobrevive entre jobs): só esquecer o guard faria o guard novo ler o mesmo usuário de volta.
 * Sem `logout()`, que trocaria o `remember_token` do usuário.
 */
final class EsquecerUsuarioDoWorker
{
    public static function executar(): void
    {
        $guard = Auth::guard();
        if ($guard instanceof SessionGuard) {
            $guard->getSession()->remove($guard->getName());
        }

        Auth::forgetGuards();
    }
}
