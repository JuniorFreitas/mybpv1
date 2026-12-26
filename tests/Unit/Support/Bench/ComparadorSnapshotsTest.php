<?php

namespace Tests\Unit\Support\Bench;

use App\Support\Bench\ComparadorSnapshots;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ComparadorSnapshotsTest extends TestCase
{
    #[Test]
    public function compara_mediana_e_queries_por_cenario(): void
    {
        $antes = [
            'cenarios' => [
                'avaliar' => [
                    'nome' => 'Avaliações',
                    'status' => 200,
                    'mediana_ms' => 400,
                    'mediana_queries' => 80,
                    'mediana_sql_ms' => 220,
                    'mediana_mem_kb' => 12000,
                    'total' => 20,
                ],
            ],
        ];
        $depois = [
            'cenarios' => [
                'avaliar' => [
                    'nome' => 'Avaliações',
                    'status' => 200,
                    'mediana_ms' => 100,
                    'mediana_queries' => 12,
                    'mediana_sql_ms' => 40,
                    'mediana_mem_kb' => 8000,
                    'total' => 20,
                ],
            ],
        ];

        $linhas = ComparadorSnapshots::comparar($antes, $depois);

        $this->assertCount(1, $linhas);
        $this->assertSame('avaliar', $linhas[0]['cenario']);
        $this->assertSame(75.0, $linhas[0]['ganho_ms_pct']);
        $this->assertSame(85.0, $linhas[0]['ganho_queries_pct']);
        $this->assertSame(20, $linhas[0]['total_depois']);
    }
}
