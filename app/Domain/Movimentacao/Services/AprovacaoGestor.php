<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Services;

use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;

/**
 * Quem pode aprovar ou reprovar uma movimentação na etapa do gestor (D-020, opção b):
 * o RH, ou o gestor escolhido na solicitação (`gestor_id`) com `privilegio_aprovar_por_gestor`.
 *
 * A Transferência não usa esta regra: tem fluxo próprio de aprovação.
 */
final class AprovacaoGestor
{
    public const MENSAGEM_NEGADA = 'Só o gestor escolhido na solicitação ou o RH podem aprovar esta etapa.';

    public static function permite(int $usuarioId, bool $ehRh, bool $podeAprovarPorGestor, ?int $gestorEscolhidoId): bool
    {
        if ($ehRh) {
            return true;
        }

        return $podeAprovarPorGestor && $usuarioId > 0 && $gestorEscolhidoId === $usuarioId;
    }

    /**
     * Confere todas as solicitações; basta uma recusada para barrar o conjunto.
     *
     * @param  iterable<int|string|null>  $gestoresEscolhidos
     *
     * @throws AprovadorNaoAutorizadoException
     */
    public static function garantir(int $usuarioId, bool $ehRh, bool $podeAprovarPorGestor, iterable $gestoresEscolhidos): void
    {
        foreach ($gestoresEscolhidos as $gestorId) {
            $gestorId = $gestorId === null || $gestorId === '' ? null : (int) $gestorId;

            if (! self::permite($usuarioId, $ehRh, $podeAprovarPorGestor, $gestorId)) {
                throw new AprovadorNaoAutorizadoException(self::MENSAGEM_NEGADA);
            }
        }
    }
}
