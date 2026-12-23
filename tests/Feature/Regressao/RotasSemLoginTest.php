<?php

namespace Tests\Feature\Regressao;

/** Sem login: a rota manda para o login ou recusa. As públicas de propósito ficam na lista. */
class RotasSemLoginTest extends RegressaoDeRotas
{
    protected function lista(): string
    {
        return 'aberta-sem-login';
    }

    protected function aceitavel(int $status): bool
    {
        return in_array($status, [301, 302, 401, 403, 404, 405, 419], true);
    }
}
