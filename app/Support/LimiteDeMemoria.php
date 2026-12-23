<?php

namespace App\Support;

/** Aumenta o memory_limit para uma tarefa pesada; nunca reduz o que já estiver configurado. */
final class LimiteDeMemoria
{
    public static function garantir(string $minimo): void
    {
        $atual = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($atual > 0 && $atual < ini_parse_quantity($minimo)) {
            ini_set('memory_limit', $minimo);
        }
    }
}
