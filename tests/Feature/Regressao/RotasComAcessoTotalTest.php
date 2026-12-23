<?php

namespace Tests\Feature\Regressao;

use Illuminate\Support\Facades\Gate;

/** Com acesso total, nenhuma rota pode dar erro de servidor. */
class RotasComAcessoTotalTest extends RegressaoDeRotas
{
    protected function lista(): string
    {
        return 'erro-de-servidor';
    }

    protected function prepararChamador(): void
    {
        Gate::before(fn () => true);
        $this->logado = true;
    }

    protected function conferirAlcance(array $distribuicao): void
    {
        $this->assertGreaterThan(300, $distribuicao[200] ?? 0, 'Poucas rotas responderam 200: o login se perdeu? '.json_encode($distribuicao));
    }

    protected function aceitavel(int $status): bool
    {
        return $status < 500;
    }
}
