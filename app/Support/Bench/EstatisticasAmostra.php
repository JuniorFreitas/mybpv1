<?php

namespace App\Support\Bench;

/**
 * Estatística simples para amostras de bench (mediana, ganho percentual).
 */
final class EstatisticasAmostra
{
    /**
     * @param  list<float|int>  $valores
     */
    public static function mediana(array $valores): float
    {
        if ($valores === []) {
            return 0.0;
        }

        $ordenados = array_values($valores);
        sort($ordenados, SORT_NUMERIC);
        $n = count($ordenados);
        $meio = intdiv($n, 2);

        if ($n % 2 === 1) {
            return (float) $ordenados[$meio];
        }

        return ((float) $ordenados[$meio - 1] + (float) $ordenados[$meio]) / 2;
    }

    /**
     * Ganho positivo = depois ficou menor (mais rápido / menos queries).
     */
    public static function ganhoPercentual(float $antes, float $depois): ?float
    {
        if ($antes == 0.0) {
            return $depois == 0.0 ? 0.0 : null;
        }

        return (($antes - $depois) / $antes) * 100;
    }
}
