<?php

namespace App\Support;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Verificação segura de habilidades em rotas protegidas por Sanctum.
 *
 * Previne o bypass via Sanctum TransientToken (sessão stateful web com
 * Referer/Origin de domínio stateful, onde TransientToken::can() retorna true
 * incondicionalmente para qualquer habilidade).
 */
final class SanctumAbilityGuard
{
    public static function can(?User $user, string $habilidade): bool
    {
        if (! $user || ! $user->ativo) {
            return false;
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            return $token->can($habilidade);
        }

        // Sessão stateful (TransientToken ou ausência de PAT): valida contra o
        // Papel real e ativo do usuário, nunca confiando em TransientToken::can().
        $papel = $user->papel;
        if (! $papel || ! $papel->ativo) {
            return false;
        }

        if ($papel->empresa_id !== null && (int) $papel->empresa_id !== (int) $user->empresa_id) {
            return false;
        }

        return in_array($habilidade, $user->listaDeHabilidades(), true);
    }

    public static function isMybpPlatformUser(?User $user): bool
    {
        return $user !== null && (int) $user->empresa_id === User::MYBP_EMPRESA_ID;
    }
}
