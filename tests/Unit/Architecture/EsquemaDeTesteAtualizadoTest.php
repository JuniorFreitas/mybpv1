<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/** Migration nova sem regenerar o esquema de teste deixaria a regressão testando um banco antigo. */
class EsquemaDeTesteAtualizadoTest extends TestCase
{
    public function test_esquema_completo_inclui_a_migration_mais_nova(): void
    {
        $raiz = dirname(__DIR__, 3);
        $migrations = array_map(fn (string $f) => basename($f, '.php'), glob($raiz.'/database/migrations/*.php') ?: []);
        preg_match('/^-- ultima-migration: (\S+)/m', (string) file_get_contents($raiz.'/tests/Support/esquema/completo.sql'), $m);

        $this->assertSame(
            max($migrations),
            $m[1] ?? null,
            'Rode a migration no banco de desenvolvimento e regenere tests/Support/esquema/completo.sql (ver AGENTS.md §16.1).'
        );
    }
}
