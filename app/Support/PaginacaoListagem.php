<?php

namespace App\Support;

/**
 * Teto de itens por página em listagens (P4): evita consulta sem limite vinda do request.
 */
final class PaginacaoListagem
{
    /** Padrão do Laravel quando o request não informa (mesmo comportamento de paginate(null)). */
    public const PADRAO = 15;

    public const MAXIMO = 100;

    public static function porPagina(mixed $valor, int $padrao = self::PADRAO, int $maximo = self::MAXIMO): int
    {
        $quantidade = (int) $valor;

        if ($quantidade <= 0) {
            $quantidade = $padrao;
        }

        return min($quantidade, $maximo);
    }
}
