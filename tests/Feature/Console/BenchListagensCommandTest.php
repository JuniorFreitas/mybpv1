<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BenchListagensCommandTest extends TestCase
{
    #[Test]
    public function recusa_sqlite_porque_tempo_de_phpunit_nao_e_proxy(): void
    {
        $this->assertSame('sqlite', config('database.default'));

        $exit = Artisan::call('mybp:bench-listagens', ['--user' => '1']);

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('SQLite', Artisan::output());
    }

    #[Test]
    public function compara_dois_snapshots_sem_acessar_mysql(): void
    {
        $dir = sys_get_temp_dir() . '/mybp-bench-' . uniqid();
        mkdir($dir);
        $antes = $dir . '/antes.json';
        $depois = $dir . '/depois.json';

        file_put_contents($antes, json_encode([
            'label' => 'antes',
            'empresa_id' => 104,
            'git' => ['sha' => 'aaa'],
            'cenarios' => [
                'historico' => [
                    'nome' => 'Histórico',
                    'status' => 200,
                    'mediana_ms' => 200,
                    'mediana_queries' => 30,
                    'mediana_sql_ms' => 80,
                    'mediana_mem_kb' => 1000,
                    'total' => 10,
                ],
            ],
        ]));
        file_put_contents($depois, json_encode([
            'label' => 'depois',
            'empresa_id' => 104,
            'git' => ['sha' => 'bbb'],
            'cenarios' => [
                'historico' => [
                    'nome' => 'Histórico',
                    'status' => 200,
                    'mediana_ms' => 100,
                    'mediana_queries' => 10,
                    'mediana_sql_ms' => 40,
                    'mediana_mem_kb' => 800,
                    'total' => 10,
                ],
            ],
        ]));

        $exit = Artisan::call('mybp:bench-listagens', [
            '--compare' => $antes,
            '--contra' => $depois,
        ]);

        $saida = Artisan::output();
        $this->assertSame(0, $exit, $saida);
        $this->assertStringContainsString('historico', $saida);
        $this->assertMatchesRegularExpression('/50([.,]0)?%/', $saida);

        @unlink($antes);
        @unlink($depois);
        @rmdir($dir);
    }
}
