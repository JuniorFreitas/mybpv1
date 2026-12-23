<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Services\AprovacaoGestor;
use App\Helpers\RHHelper;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Aplica a regra do gestor (D-020) ao usuário logado. Chame **antes** do `try` do método:
 * a recusa é um 403 e não pode virar o erro genérico do `catch`.
 */
trait GaranteAprovacaoDoGestor
{
    /** Barreira de entrada: sem a permissão de gestor, só o RH passa daqui. */
    protected function exigirGestorOuRh(): void
    {
        if (! RHHelper::ehUsuarioRH(auth()->user())) {
            $this->authorize('privilegio_aprovar_por_gestor');
        }
    }

    /**
     * @param  iterable<object>  $solicitacoes  registros com `gestor_id`
     */
    protected function garantirAprovacaoDoGestor(iterable $solicitacoes): void
    {
        $gestores = [];
        foreach ($solicitacoes as $solicitacao) {
            $gestores[] = $solicitacao->gestor_id;
        }

        $usuario = auth()->user();

        try {
            AprovacaoGestor::garantir(
                (int) $usuario->getKey(),
                RHHelper::ehUsuarioRH($usuario),
                $usuario->can('privilegio_aprovar_por_gestor'),
                $gestores,
            );
        } catch (AprovadorNaoAutorizadoException $e) {
            throw new HttpResponseException(response()->json(['msg' => $e->getMessage()], 403));
        }
    }
}
