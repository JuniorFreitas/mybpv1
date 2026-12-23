<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\Services;

final class GeradorSlugPadraoTreinamento
{
    public const MAX_TAMANHO = 50;

    /**
     * @param  callable(string): bool  $slugExiste
     */
    public static function gerarUnico(string $nome, callable $slugExiste): string
    {
        $base = self::slugify($nome);
        $base = substr($base !== '' ? $base : 'padrao', 0, self::MAX_TAMANHO);
        $base = rtrim($base, '-') ?: 'padrao';

        $candidato = $base;
        $i = 2;

        while ($slugExiste($candidato)) {
            $sufixo = '-'.$i;
            $limiteBase = self::MAX_TAMANHO - strlen($sufixo);
            $candidato = rtrim(substr($base, 0, $limiteBase), '-').$sufixo;
            $i++;
        }

        return $candidato;
    }

    private static function slugify(string $valor): string
    {
        $limpo = trim($valor);
        // Separa a letra do acento e descarta o acento. O //TRANSLIT do iconv varia conforme o
        // sistema (no macOS, "São" vira "S~ao"), por isso não serve aqui.
        $decomposto = \Normalizer::normalize($limpo, \Normalizer::FORM_D);
        if ($decomposto !== false) {
            $limpo = (string) preg_replace('/\p{Mn}+/u', '', $decomposto);
        }

        $limpo = strtolower($limpo);
        $limpo = (string) preg_replace('/[^a-z0-9]+/', '-', $limpo);

        return trim($limpo, '-');
    }
}
