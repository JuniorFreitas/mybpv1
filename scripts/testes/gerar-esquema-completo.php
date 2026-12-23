<?php

/**
 * Gera tests/Support/esquema/completo.sql (todas as tabelas, em SQLite) a partir da ESTRUTURA do MySQL
 * de desenvolvimento. Lê só o information_schema, nenhum dado. Rode de novo quando uma migration mudar:
 *
 *   docker exec -w /usr/share/nginx/html mybpdp php scripts/testes/gerar-esquema-completo.php > tests/Support/esquema/completo.sql
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$colunas = DB::select(
    'select c.table_name as tabela, c.column_name as nome, c.data_type as tipo, c.is_nullable as nulo,
            c.column_default as padrao, c.column_key as chave, c.extra as extra
       from information_schema.columns c
       join information_schema.tables t on t.table_schema = c.table_schema and t.table_name = c.table_name
      where c.table_schema = database() and t.table_type = ?
      order by c.table_name, c.ordinal_position',
    ['BASE TABLE']
);
$unicos = DB::select(
    'select table_name as tabela, index_name as indice, group_concat(column_name order by seq_in_index) as colunas
       from information_schema.statistics
      where table_schema = database() and non_unique = 0 and index_name <> ?
      group by table_name, index_name order by table_name, index_name',
    ['PRIMARY']
);

$tabelas = [];
foreach ($colunas as $c) {
    $tabelas[$c->tabela][] = $c;
}

$aspas = fn (string $n) => '"'.str_replace('"', '""', $n).'"';
echo "-- Gerado por scripts/testes/gerar-esquema-completo.php. Não editar à mão.\n";
// O teste EsquemaDeTesteAtualizadoTest compara este nome com a migration mais nova do projeto.
$migrations = array_map(fn ($f) => basename($f, '.php'), glob(__DIR__.'/../../database/migrations/*.php'));
$pendentes = array_diff($migrations, DB::table('migrations')->pluck('migration')->all());
if ($pendentes !== []) {
    fwrite(STDERR, 'Rode as migrations no banco de desenvolvimento antes: '.implode(', ', $pendentes)."\n");
    exit(1);
}
echo '-- ultima-migration: '.max($migrations)."\n";
foreach ($tabelas as $tabela => $cols) {
    $pk = array_values(array_filter($cols, fn ($c) => $c->chave === 'PRI'));
    $linhas = [];
    foreach ($cols as $c) {
        if (str_contains((string) $c->extra, 'auto_increment') && count($pk) === 1) {
            $linhas[] = $aspas($c->nome).' integer primary key autoincrement';

            continue;
        }
        $tipo = match (true) {
            in_array($c->tipo, ['bigint', 'int', 'mediumint', 'smallint', 'tinyint', 'bit', 'year'], true) => 'integer',
            in_array($c->tipo, ['decimal', 'float', 'double'], true) => 'numeric',
            default => 'text',
        };
        $def = $aspas($c->nome).' '.$tipo;
        $padrao = $c->padrao;
        if ($padrao !== null && strtoupper($padrao) !== 'NULL') {
            $def .= match (true) {
                str_starts_with(strtoupper($padrao), 'CURRENT_TIMESTAMP') => ' default CURRENT_TIMESTAMP',
                is_numeric($padrao) => ' default '.$padrao,
                str_starts_with($padrao, "b'") => ' default '.bindec(trim(substr($padrao, 1), "'")),
                default => " default '".str_replace("'", "''", trim($padrao, "'"))."'",
            };
        }
        // Gerada pelo banco (virtual/stored) não recebe valor do sistema.
        if ($c->nulo === 'NO' && ! str_contains(strtoupper((string) $c->extra), 'GENERATED ALWAYS')) {
            $def .= ' not null';
        }
        $linhas[] = $def;
    }
    if (count($pk) > 1) {
        $linhas[] = 'primary key ('.implode(', ', array_map(fn ($c) => $aspas($c->nome), $pk)).')';
    }
    echo 'create table '.$aspas($tabela)." (\n  ".implode(",\n  ", $linhas)."\n);\n";
}
foreach ($unicos as $u) {
    $cols = implode(', ', array_map($aspas, explode(',', $u->colunas)));
    echo 'create unique index '.$aspas($u->tabela.'_'.$u->indice).' on '.$aspas($u->tabela)." ({$cols});\n";
}
