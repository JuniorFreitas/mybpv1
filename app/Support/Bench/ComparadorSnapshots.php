<?php

namespace App\Support\Bench;

/**
 * Compara dois snapshots JSON do bench de listagens.
 */
final class ComparadorSnapshots
{
    /**
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $depois
     * @return list<array<string, mixed>>
     */
    public static function comparar(array $antes, array $depois): array
    {
        $linhas = [];
        $cenariosAntes = $antes['cenarios'] ?? [];
        $cenariosDepois = $depois['cenarios'] ?? [];
        $chaves = array_values(array_unique(array_merge(array_keys($cenariosAntes), array_keys($cenariosDepois))));

        foreach ($chaves as $chave) {
            $a = $cenariosAntes[$chave] ?? null;
            $d = $cenariosDepois[$chave] ?? null;
            $msAntes = isset($a['mediana_ms']) ? (float) $a['mediana_ms'] : null;
            $msDepois = isset($d['mediana_ms']) ? (float) $d['mediana_ms'] : null;
            $qAntes = isset($a['mediana_queries']) ? (float) $a['mediana_queries'] : null;
            $qDepois = isset($d['mediana_queries']) ? (float) $d['mediana_queries'] : null;

            $linhas[] = [
                'cenario' => $chave,
                'nome' => $d['nome'] ?? $a['nome'] ?? $chave,
                'status_antes' => $a['status'] ?? null,
                'status_depois' => $d['status'] ?? null,
                'ms_antes' => $msAntes,
                'ms_depois' => $msDepois,
                'ganho_ms_pct' => ($msAntes !== null && $msDepois !== null)
                    ? EstatisticasAmostra::ganhoPercentual($msAntes, $msDepois)
                    : null,
                'queries_antes' => $qAntes,
                'queries_depois' => $qDepois,
                'ganho_queries_pct' => ($qAntes !== null && $qDepois !== null)
                    ? EstatisticasAmostra::ganhoPercentual($qAntes, $qDepois)
                    : null,
                'sql_antes' => isset($a['mediana_sql_ms']) ? (float) $a['mediana_sql_ms'] : null,
                'sql_depois' => isset($d['mediana_sql_ms']) ? (float) $d['mediana_sql_ms'] : null,
                'mem_antes' => isset($a['mediana_mem_kb']) ? (float) $a['mediana_mem_kb'] : null,
                'mem_depois' => isset($d['mediana_mem_kb']) ? (float) $d['mediana_mem_kb'] : null,
                'total_antes' => $a['total'] ?? null,
                'total_depois' => $d['total'] ?? null,
            ];
        }

        return $linhas;
    }
}
