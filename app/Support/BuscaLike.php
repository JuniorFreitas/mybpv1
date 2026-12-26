<?php

namespace App\Support;

/**
 * Termos de LIKE com curingas escapados. ID só entra na busca quando o texto é numérico.
 */
final class BuscaLike
{
    public static function contem(mixed $busca): string
    {
        return '%' . self::escapar((string) $busca) . '%';
    }

    public static function prefixo(mixed $busca): string
    {
        return self::escapar((string) $busca) . '%';
    }

    public static function escapar(string $busca): string
    {
        return addcslashes($busca, '%_\\');
    }

    public static function idNumerico(mixed $busca): ?int
    {
        $texto = trim((string) $busca);

        return ctype_digit($texto) ? (int) $texto : null;
    }
}
