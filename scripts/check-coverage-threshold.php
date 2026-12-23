<?php

declare(strict_types=1);

/**
 * Valida cobertura mínima (em statements) a partir de um arquivo Clover XML.
 *
 * Uso:
 *   php scripts/check-coverage-threshold.php <clover.xml> <min_percent> <prefix1> [prefix2 ...]
 */
if ($argc < 4) {
    fwrite(STDERR, "Uso: php scripts/check-coverage-threshold.php <clover.xml> <min_percent> <prefix1> [prefix2 ...]\n");
    exit(2);
}

$cloverPath = $argv[1];
$minPercent = (float) $argv[2];
$prefixes = array_slice($argv, 3);

if (! is_file($cloverPath)) {
    fwrite(STDERR, "Arquivo Clover não encontrado: {$cloverPath}\n");
    exit(2);
}

$xml = simplexml_load_file($cloverPath);
if ($xml === false) {
    fwrite(STDERR, "Falha ao ler Clover XML: {$cloverPath}\n");
    exit(2);
}

$normalizarCaminho = static function (string $path): string {
    $path = str_replace('\\', '/', $path);
    $pos = strpos($path, '/app/');
    if ($pos !== false) {
        return ltrim(substr($path, $pos + 1), '/');
    }

    return ltrim($path, '/');
};

$normalizarPrefixo = static function (string $prefix): string {
    return ltrim(str_replace('\\', '/', $prefix), '/');
};

$prefixosNormalizados = array_map($normalizarPrefixo, $prefixes);

$resultados = [];
$totalStatements = 0;
$totalCovered = 0;

foreach ($xml->xpath('//file') ?: [] as $fileNode) {
    $nomeOriginal = (string) ($fileNode['name'] ?? '');
    $relativo = $normalizarCaminho($nomeOriginal);

    $corresponde = false;
    foreach ($prefixosNormalizados as $prefixo) {
        if (str_starts_with($relativo, $prefixo)) {
            $corresponde = true;
            break;
        }
    }

    if (! $corresponde) {
        continue;
    }

    $metrics = $fileNode->metrics;
    $statements = (int) ($metrics['statements'] ?? 0);
    $covered = (int) ($metrics['coveredstatements'] ?? 0);
    $percent = $statements > 0 ? ($covered / $statements) * 100.0 : 100.0;

    $resultados[$relativo] = [
        'statements' => $statements,
        'covered' => $covered,
        'percent' => $percent,
    ];

    $totalStatements += $statements;
    $totalCovered += $covered;
}

if ($resultados === []) {
    fwrite(STDERR, "Nenhum arquivo correspondente aos prefixos informados foi encontrado no Clover XML.\n");
    exit(1);
}

ksort($resultados);

echo sprintf("%-68s %10s %10s %9s\n", 'Arquivo', 'Cobertos', 'Total', 'Cobertura');
echo str_repeat('-', 102) . "\n";

foreach ($resultados as $arquivo => $dados) {
    echo sprintf(
        "%-68s %10d %10d %8.2f%%\n",
        $arquivo,
        $dados['covered'],
        $dados['statements'],
        $dados['percent']
    );
}

$totalPercent = $totalStatements > 0 ? ($totalCovered / $totalStatements) * 100.0 : 0.0;
echo str_repeat('-', 102) . "\n";
echo sprintf(
    "%-68s %10d %10d %8.2f%% (mínimo: %.2f%%)\n",
    'TOTAL CONSOLIDADO',
    $totalCovered,
    $totalStatements,
    $totalPercent,
    $minPercent
);

if ($totalPercent + 1e-9 < $minPercent) {
    fwrite(STDERR, sprintf(
        "ERRO: Cobertura %.2f%% está abaixo do mínimo exigido de %.2f%%.\n",
        $totalPercent,
        $minPercent
    ));
    exit(1);
}

exit(0);
