<?php

namespace Tests\Feature\Regressao;

use Illuminate\Support\Facades\Gate;

/** Logado e sem nenhuma permissão: a rota recusa (403/401/404) ou redireciona. */
class RotasSemPermissaoTest extends RegressaoDeRotas
{
    protected function lista(): string
    {
        return 'aberta-sem-permissao';
    }

    protected function prepararChamador(): void
    {
        Gate::before(fn () => false);
        $this->logado = true;
    }

    protected function aceitavel(int $status): bool
    {
        return in_array($status, [301, 302, 401, 403, 404, 405, 419], true);
    }
}
