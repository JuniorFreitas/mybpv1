<?php

namespace Tests\Support;

use PDO;

/** As funções do MySQL que o sistema mais usa, para o SQLite dos testes (PHPUnit e testes de tela). */
final class FuncoesMysql
{
    public static function registrar(PDO $pdo): void
    {
        $data = fn ($v) => $v === null || $v === '' ? null : strtotime((string) $v);
        $formatos = ['%d' => 'd', '%m' => 'm', '%Y' => 'Y', '%y' => 'y', '%H' => 'H', '%i' => 'i', '%s' => 's', '%M' => 'F'];
        $funcoes = [
            'concat' => fn (...$a) => in_array(null, $a, true) ? null : implode('', $a),
            'concat_ws' => fn ($s, ...$a) => implode($s, array_filter($a, fn ($v) => $v !== null)),
            'now' => fn () => date('Y-m-d H:i:s'),
            'curdate' => fn () => date('Y-m-d'),
            'year' => fn ($v) => ($t = $data($v)) ? (int) date('Y', $t) : null,
            'month' => fn ($v) => ($t = $data($v)) ? (int) date('n', $t) : null,
            'day' => fn ($v) => ($t = $data($v)) ? (int) date('j', $t) : null,
            'datediff' => fn ($a, $b) => ($x = $data($a)) && ($y = $data($b)) ? (int) floor(($x - $y) / 86400) : null,
            'date_format' => fn ($v, $f) => ($t = $data($v)) ? date(strtr($f, $formatos), $t) : null,
            'if' => fn ($c, $a, $b) => $c ? $a : $b,
            'field' => fn ($v, ...$a) => ($i = array_search($v, $a, false)) === false ? 0 : $i + 1,
            'find_in_set' => fn ($v, $l) => ($i = array_search((string) $v, explode(',', (string) $l), true)) === false ? 0 : $i + 1,
        ];
        foreach ($funcoes as $nome => $funcao) {
            $pdo->sqliteCreateFunction($nome, $funcao);
        }
    }
}
