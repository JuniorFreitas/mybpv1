<?php

namespace Tests\Unit\Exports;

use App\Exports\ModeloRowsExport;
use Maatwebsite\Excel\Excel as ExcelFormato;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ModeloRowsExportTest extends TestCase
{
    public function test_xlsx_segue_o_visual_padrao_de_exportacao(): void
    {
        $planilha = $this->gerarPlanilha(
            ['Nome', 'Ativo', 'Observação'],
            [
                ['Ana', true, null],
                ['', false, 'Sem pendências'],
            ]
        );

        $cabecalho = $planilha->getStyle('A1');
        $this->assertTrue($cabecalho->getFont()->getBold());
        $this->assertSame('366092', $cabecalho->getFill()->getStartColor()->getRGB());
        $this->assertSame('A2', $planilha->getFreezePane());
        $this->assertSame('A1:C3', $planilha->getAutoFilter()->getRange());
    }

    public function test_valores_vazios_e_booleanos_sao_sanitizados(): void
    {
        $planilha = $this->gerarPlanilha(
            ['Nome', 'Ativo', 'Observação'],
            [
                ['Ana', true, null],
                ['', false, 'Sem pendências'],
            ]
        );

        $this->assertSame('SIM', (string) $planilha->getCell('B2')->getValue());
        $this->assertSame('Não informado', (string) $planilha->getCell('C2')->getValue());
        $this->assertSame('Não informado', (string) $planilha->getCell('A3')->getValue());
        $this->assertSame('NÃO', (string) $planilha->getCell('B3')->getValue());
    }

    public function test_largura_acompanha_o_conteudo_dentro_dos_limites(): void
    {
        $textoLongo = str_repeat('x', 200);
        $planilha = $this->gerarPlanilha(['Curto', 'Longo'], [['a', $textoLongo]]);

        $this->assertGreaterThanOrEqual(10, $planilha->getColumnDimension('A')->getWidth());
        $this->assertSame(60.0, (float) $planilha->getColumnDimension('B')->getWidth());
    }

    /**
     * @param  array<int, string>  $cabecalho
     * @param  array<int, array<int, mixed>>  $linhas
     */
    private function gerarPlanilha(array $cabecalho, array $linhas)
    {
        $conteudo = Excel::raw(new ModeloRowsExport($cabecalho, $linhas), ExcelFormato::XLSX);

        $arquivo = tempnam(sys_get_temp_dir(), 'modelo_rows_') . '.xlsx';
        file_put_contents($arquivo, $conteudo);

        try {
            return IOFactory::load($arquivo)->getActiveSheet();
        } finally {
            @unlink($arquivo);
        }
    }
}
