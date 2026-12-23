<?php

/**
 * E2-05 — Gera tests/Support/EsquemaNucleo.php (tabelas do núcleo para os testes em SQLite) a partir
 * da estrutura REAL do MySQL: nomes, tipos, nulos e padrões das colunas. Lê só o information_schema,
 * nenhum dado.
 *
 * Os testes rodam em SQLite em memória, onde as migrations (escritas para MySQL) não rodam. Antes cada
 * teste criava `users`, `curriculos`… à mão, com colunas diferentes. Rode de novo quando uma migration
 * mudar essas tabelas:
 *
 *   php scripts/testes/gerar-esquema-nucleo.php > tests/Support/EsquemaNucleo.php
 *
 * Precisa da conexão MySQL do .env (rode no container da aplicação, ex.: `docker exec mybpdp php …`).
 * Confira antes que o banco está na mesma versão das migrations da branch (`php artisan migrate:status`).
 *
 * Outro grupo de tabelas, num trait próprio (E2-06):
 *
 *   php scripts/testes/gerar-esquema-nucleo.php --trait=EsquemaFerias ferias aprovacao_extra_configs … > tests/Support/EsquemaFerias.php
 *
 * gera `trait EsquemaFerias` com `criarEsquemaFerias()`.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** Tabelas do núcleo, na ordem em que são criadas. */
const TABELAS_NUCLEO = [
    'users', 'clientes', 'cliente_configs', 'curriculos', 'vagas', 'vagas_abertas', 'feedback_curriculos',
    'admissoes', 'papeis', 'habilidades', 'papeis_habilidades', 'activity_log',
];

$argumentos = array_slice($argv, 1);
$trait = 'EsquemaNucleo';
foreach ($argumentos as $i => $arg) {
    if (str_starts_with($arg, '--trait=')) {
        $trait = substr($arg, 8);
        unset($argumentos[$i]);
    }
}
if (! preg_match('/^Esquema[A-Z][A-Za-z]+$/', $trait)) {
    fwrite(STDERR, "--trait deve ser EsquemaAlgo.\n");
    exit(1);
}
$argumentos = array_values($argumentos);
define('TABELAS', $trait === 'EsquemaNucleo' ? TABELAS_NUCLEO : $argumentos);
if (TABELAS === []) {
    fwrite(STDERR, "Informe as tabelas do trait {$trait}.\n");
    exit(1);
}
$sufixo = substr($trait, 7);
$propriedade = 'tabelas'.$sufixo;

$codigo = [];
foreach (TABELAS as $tabela) {
    $colunas = DB::select(
        'select column_name as nome, data_type as tipo, column_type as tipo_completo, is_nullable as nulo,
                column_default as padrao, column_key as chave, extra as extra,
                character_maximum_length as tamanho, numeric_precision as precisao, numeric_scale as escala
           from information_schema.columns
          where table_schema = database() and table_name = ?
          order by ordinal_position',
        [$tabela]
    );
    if ($colunas === []) {
        fwrite(STDERR, "Tabela {$tabela} não existe no banco.\n");
        exit(1);
    }
    $chaves = array_values(array_filter($colunas, fn ($c) => $c->chave === 'PRI'));

    $linhas = [];
    foreach ($colunas as $c) {
        $linhas[] = '            '.coluna($c, count($chaves)).';';
    }
    if (count($chaves) > 1) {
        $linhas[] = "            \$t->primary(['".implode("', '", array_map(fn ($c) => $c->nome, $chaves))."']);";
    }

    $codigo[] = "        Schema::create('{$tabela}', function (Blueprint \$t) {\n".implode("\n", $linhas)."\n        });";
}

function coluna(object $c, int $totalChaves): string
{
    $nome = var_export($c->nome, true);
    $unsigned = str_contains($c->tipo_completo, 'unsigned');
    $auto = str_contains((string) $c->extra, 'auto_increment');

    if ($auto) {
        return $c->tipo === 'bigint' ? "\$t->bigIncrements({$nome})" : "\$t->increments({$nome})";
    }

    $def = match ($c->tipo) {
        'bigint' => $unsigned ? "\$t->unsignedBigInteger({$nome})" : "\$t->bigInteger({$nome})",
        'int', 'mediumint' => $unsigned ? "\$t->unsignedInteger({$nome})" : "\$t->integer({$nome})",
        'smallint' => $unsigned ? "\$t->unsignedSmallInteger({$nome})" : "\$t->smallInteger({$nome})",
        'tinyint' => $c->tipo_completo === 'tinyint(1)' ? "\$t->boolean({$nome})" : "\$t->tinyInteger({$nome})",
        'decimal' => "\$t->decimal({$nome}, {$c->precisao}, {$c->escala})",
        'double', 'float' => "\$t->double({$nome})",
        'varchar' => "\$t->string({$nome}, {$c->tamanho})",
        'char' => "\$t->char({$nome}, {$c->tamanho})",
        'text', 'tinytext' => "\$t->text({$nome})",
        'mediumtext' => "\$t->mediumText({$nome})",
        'longtext' => "\$t->longText({$nome})",
        'json' => "\$t->json({$nome})",
        'date' => "\$t->date({$nome})",
        'datetime' => "\$t->dateTime({$nome})",
        'timestamp' => "\$t->timestamp({$nome})",
        'time' => "\$t->time({$nome})",
        'enum' => "\$t->enum({$nome}, [".implode(', ', array_map(fn ($v) => var_export($v, true), enumValores($c->tipo_completo))).'])',
        default => throw new RuntimeException("Tipo {$c->tipo} ({$c->nome}) sem mapeamento"),
    };

    if ($c->nulo === 'YES') {
        $def .= '->nullable()';
    }
    if ($c->padrao !== null && ! in_array(strtoupper($c->padrao), ['NULL', 'CURRENT_TIMESTAMP'], true)) {
        $padrao = trim($c->padrao, "'");
        $def .= '->default('.(is_numeric($padrao) ? $padrao : var_export($padrao, true)).')';
    }
    if ($c->chave === 'PRI' && $totalChaves === 1) {
        $def .= '->primary()';
    }

    return $def;
}

/** @return list<string> */
function enumValores(string $tipo): array
{
    preg_match_all("/'((?:[^']|'')*)'/", $tipo, $m);

    return array_map(fn ($v) => str_replace("''", "'", $v), $m[1]);
}

$lista = "'".implode("', '", TABELAS)."'";
$corpo = implode("\n\n", $codigo);
$gerado = date('Y-m-d');
$descricao = $trait === 'EsquemaNucleo'
    ? "E2-05 — Tabelas do núcleo (usuários, empresas, currículos, feedbacks, admissões, permissões) com as\n * colunas REAIS do MySQL, para os testes em SQLite."
    : "Tabelas {$lista} com as colunas REAIS do MySQL, para os testes em SQLite.";

echo <<<PHP
<?php

namespace Tests\\Support;

use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

/**
 * {$descricao}
 *
 * ARQUIVO GERADO por scripts/testes/gerar-esquema-nucleo.php em {$gerado}. Não edite à mão: rode o
 * script de novo quando uma migration mudar essas tabelas.
 */
trait {$trait}
{
    /** @var list<string> */
    protected static array \${$propriedade} = [{$lista}];

    protected function criar{$trait}(): void
    {
        foreach (array_reverse(self::\${$propriedade}) as \$tabela) {
            Schema::dropIfExists(\$tabela);
        }

{$corpo}
    }
}

PHP;
