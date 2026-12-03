<?php

namespace Tests\Unit\Services\Exportacao;

use App\Services\Exportacao\XlsxStreamWriter;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

class XlsxStreamWriterTest extends TestCase
{
    private string $destino;

    protected function setUp(): void
    {
        parent::setUp();
        $this->destino = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';
    }

    protected function tearDown(): void
    {
        if (is_file($this->destino)) {
            unlink($this->destino);
        }
        parent::tearDown();
    }

    public function test_gera_planilha_legivel_com_valores_preservados(): void
    {
        $writer = new XlsxStreamWriter(['Nome', 'CPF', 'Observação']);
        $writer->appendRow(['Ação & Ç <teste>', '01234567890', 'Não informado']);
        $writer->appendRow(['Maria', '98765432100', null]);
        $writer->finish($this->destino);

        $sheet = $this->abrir();

        $this->assertSame('Nome', $this->texto($sheet, 'A1'));
        $this->assertSame('Ação & Ç <teste>', $this->texto($sheet, 'A2'));
        $this->assertSame('Não informado', $this->texto($sheet, 'C2'));
        $this->assertSame('Maria', $this->texto($sheet, 'A3'));
        // CPF com zero à esquerda continua texto, sem perder o zero.
        $this->assertSame('01234567890', $this->texto($sheet, 'B2'));
        $this->assertNotSame(DataType::TYPE_NUMERIC, $sheet->getCell('B2')->getDataType());
    }

    public function test_cabecalho_fica_em_destaque_congelado_e_com_filtro(): void
    {
        $writer = new XlsxStreamWriter(['Nome', 'CPF', 'Observação']);
        $writer->appendRow(['Maria', '98765432100', 'OK']);
        $writer->appendRow(['João', '12345678900', 'OK']);
        $writer->finish($this->destino);

        $sheet = $this->abrir();

        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        $this->assertSame('A2', $sheet->getFreezePane());
        $this->assertSame('A1:C3', $sheet->getAutoFilter()->getRange());
    }

    public function test_planilha_sem_linhas_de_dados_mantem_so_o_cabecalho(): void
    {
        $writer = new XlsxStreamWriter(['Nome', 'Status']);
        $writer->finish($this->destino);

        $sheet = $this->abrir();

        $this->assertSame('Nome', $this->texto($sheet, 'A1'));
        $this->assertSame('Status', $this->texto($sheet, 'B1'));
        $this->assertSame('A1:B1', $sheet->getAutoFilter()->getRange());
    }

    public function test_remove_caracteres_de_controle_invalidos_no_xml(): void
    {
        $writer = new XlsxStreamWriter(['Texto']);
        $writer->appendRow(["linha\x01com\x0Bcontrole"]);
        $writer->finish($this->destino);

        $sheet = $this->abrir();

        $this->assertSame('linhacomcontrole', $this->texto($sheet, 'A2'));
    }

    private function abrir(): Worksheet
    {
        return IOFactory::load($this->destino)->getActiveSheet();
    }

    private function texto(Worksheet $sheet, string $celula): string
    {
        return (string) $sheet->getCell($celula)->getValue();
    }
}
