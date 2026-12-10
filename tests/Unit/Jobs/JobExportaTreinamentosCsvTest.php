<?php

namespace Tests\Unit\Jobs;

use App\Jobs\JobExportaTreinamentos;
use Carbon\Carbon;
use ReflectionMethod;
use Tests\TestCase;

class JobExportaTreinamentosCsvTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 12, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_status_vencido_quando_data_passada(): void
    {
        [$status, $dias] = $this->calcularStatus([
            'pivot' => ['data_vencimento' => '01/01/2026'],
        ]);

        $this->assertSame('VENCIDO', $status);
        $this->assertSame('Vencido há 342 dias', $dias);
    }

    public function test_status_em_dia_quando_longe(): void
    {
        [$status, $dias] = $this->calcularStatus([
            'pivot' => ['data_vencimento' => '2027-06-01'],
        ]);

        $this->assertSame('EM DIA', $status);
        $this->assertSame('Em dia', $dias);
    }

    public function test_build_row_sem_vencimento_preenche_padrao(): void
    {
        $job = new JobExportaTreinamentos(1, [], 'treinamentos.csv');
        $metodo = new ReflectionMethod(JobExportaTreinamentos::class, 'buildRowData');
        $metodo->setAccessible(true);

        $row = $metodo->invoke($job, [
            'curriculo' => ['nome' => 'Maria', 'pcd' => true, 'foto_tres' => false],
            'admissao' => [
                'cargo' => 'Analista',
                'status' => 'ADMITIDO',
                'data_admissao' => '10/01/2025',
                'padrao_treinamento' => ['nome' => 'NR-padrão'],
            ],
            'treinamento' => ['updated_at' => '09/12/2026'],
        ], null);

        $this->assertSame('Maria', $row[0]);
        $this->assertSame('Analista', $row[1]);
        $this->assertSame('Sim', $row[4]);
        $this->assertSame('NR-padrão', $row[6]);
        $this->assertSame('Não', $row[7]);
        $this->assertSame('', $row[8]);
        $this->assertSame('', $row[11]);
    }

    public function test_headers_csv_mantem_colunas_esperadas(): void
    {
        $job = new JobExportaTreinamentos(1, [], 'treinamentos.csv');
        $metodo = new ReflectionMethod(JobExportaTreinamentos::class, 'headers');
        $metodo->setAccessible(true);

        $headers = $metodo->invoke($job);

        $this->assertCount(14, $headers);
        $this->assertSame('Nome', $headers[0]);
        $this->assertSame('Status Vencimento', $headers[11]);
        $this->assertSame('Ultima Atualização', $headers[13]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function calcularStatus(?array $vencimento): array
    {
        $job = new JobExportaTreinamentos(1, [], 'treinamentos.csv');
        $metodo = new ReflectionMethod(JobExportaTreinamentos::class, 'calcularStatusVencimento');
        $metodo->setAccessible(true);

        return $metodo->invoke($job, $vencimento);
    }
}
