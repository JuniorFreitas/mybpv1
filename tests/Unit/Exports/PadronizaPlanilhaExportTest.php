<?php

namespace Tests\Unit\Exports;

use App\Exports\admissao\ProcessoExport;
use App\Exports\ClientesExport;
use App\Exports\Concerns\PadronizaPlanilhaExport;
use App\Exports\carteiraEtiquetaExport;
use App\Exports\CurriculoExport;
use App\Exports\Entrevistas\admissaoExport;
use App\Exports\Entrevistas\entrevistaRhExport;
use App\Exports\Entrevistas\parecerRhExport;
use App\Exports\Entrevistas\parecerTecnicaExport;
use App\Exports\Entrevistas\parecerTestePraticoExport;
use App\Exports\Entrevistas\parecerTransporteExport;
use App\Exports\Entrevistas\resultadoIntegradoExport;
use App\Exports\FuncionariosExport;
use App\Exports\treinamentoExport;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Excel as ExcelFormato;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PadronizaPlanilhaExportTest extends TestCase
{
    /** @return array<string, array{0: class-string}> */
    public static function exportacoesEmTabela(): array
    {
        return [
            'treinamento' => [treinamentoExport::class],
            'clientes' => [ClientesExport::class],
            'entrevista admissao' => [admissaoExport::class],
            'entrevista rh' => [entrevistaRhExport::class],
            'parecer transporte' => [parecerTransporteExport::class],
            'parecer teste pratico' => [parecerTestePraticoExport::class],
            'parecer rh' => [parecerRhExport::class],
            'resultado integrado' => [resultadoIntegradoExport::class],
            'parecer tecnica' => [parecerTecnicaExport::class],
            'curriculo' => [CurriculoExport::class],
            'processo admissao' => [ProcessoExport::class],
            'funcionarios' => [FuncionariosExport::class],
            'carteira etiqueta' => [carteiraEtiquetaExport::class],
        ];
    }

    #[DataProvider('exportacoesEmTabela')]
    public function test_exportacao_em_tabela_usa_o_padrao_visual(string $exportacao): void
    {
        $this->assertContains(PadronizaPlanilhaExport::class, class_uses($exportacao));
        $this->assertContains(WithEvents::class, class_implements($exportacao));
        $this->assertContains(FromView::class, class_implements($exportacao));
    }

    public function test_xlsx_de_view_recebe_cabecalho_painel_filtro_e_largura(): void
    {
        $arquivo = $this->criarView(<<<'BLADE'
<table>
    <thead>
    <tr>
        <td>Nome</td>
        <td>Observação</td>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>Ana</td>
        <td>{{ str_repeat('x', 200) }}</td>
    </tr>
    <tr>
        <td>Bruno</td>
        <td>curto</td>
    </tr>
    </tbody>
</table>
BLADE);

        $planilha = $this->gerarPlanilha($arquivo);

        $cabecalho = $planilha->getStyle('A1');
        $this->assertTrue($cabecalho->getFont()->getBold());
        $this->assertSame('366092', $cabecalho->getFill()->getStartColor()->getRGB());
        $this->assertSame('A2', $planilha->getFreezePane());
        $this->assertSame('A1:B3', $planilha->getAutoFilter()->getRange());
        $this->assertSame(60.0, (float) $planilha->getColumnDimension('B')->getWidth());
        $this->assertGreaterThanOrEqual(10, $planilha->getColumnDimension('A')->getWidth());
    }

    public function test_dados_da_view_nao_sao_alterados(): void
    {
        $arquivo = $this->criarView(<<<'BLADE'
<table>
    <thead><tr><td>Nome</td><td>Ativo</td></tr></thead>
    <tbody>
    <tr><td>Ana</td><td>SIM</td></tr>
    <tr><td>Bruno</td><td>NÃO</td></tr>
    </tbody>
</table>
BLADE);

        $planilha = $this->gerarPlanilha($arquivo);

        $this->assertSame('Nome', (string) $planilha->getCell('A1')->getValue());
        $this->assertSame('Ana', (string) $planilha->getCell('A2')->getValue());
        $this->assertSame('NÃO', (string) $planilha->getCell('B3')->getValue());
    }

    private function criarView(string $html): string
    {
        $caminho = tempnam(sys_get_temp_dir(), 'padrao_export_') . '.blade.php';
        file_put_contents($caminho, $html);

        return $caminho;
    }

    private function gerarPlanilha(string $arquivoBlade)
    {
        $exportacao = new class($arquivoBlade) implements FromView, WithEvents {
            use PadronizaPlanilhaExport;

            public function __construct(private string $arquivo)
            {
            }

            public function view(): View
            {
                return view()->file($this->arquivo);
            }
        };

        $conteudo = Excel::raw($exportacao, ExcelFormato::XLSX);

        $xlsx = tempnam(sys_get_temp_dir(), 'padrao_xlsx_') . '.xlsx';
        file_put_contents($xlsx, $conteudo);

        try {
            return IOFactory::load($xlsx)->getActiveSheet();
        } finally {
            @unlink($xlsx);
            @unlink($arquivoBlade);
        }
    }
}
