<?php

namespace Tests\Unit\Services\Cih;

use App\Services\Cih\CihRelatorioPdfGerador;
use App\Support\Pdf\GeradorPdfEmPartes;
use App\Support\Pdf\MescladorPdf;
use App\Support\Pdf\RodapeDocumentoPdf;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use setasign\Fpdi\Fpdi;
use Tests\TestCase;

// Cada teste renderiza PDFs reais; isolar o processo evita somar a memória do DomPDF entre testes
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class CihRelatorioPdfGeradorTest extends TestCase
{
    public function test_relatorio_pequeno_gera_uma_unica_parte_sem_mesclar(): void
    {
        $mesclador = $this->createMock(MescladorPdf::class);
        $mesclador->expects($this->never())->method('mesclar');
        $rodape = $this->createMock(RodapeDocumentoPdf::class);
        $rodape->expects($this->once())->method('desenharNaUltimaPagina');

        $arquivo = (new CihRelatorioPdfGerador(new GeradorPdfEmPartes($mesclador, $rodape)))->gerar($this->linhas(10), $this->dados(), $this->usuario());

        try {
            $this->assertStringStartsWith('%PDF', file_get_contents($arquivo, false, null, 0, 4));
        } finally {
            @unlink($arquivo);
        }
    }

    public function test_relatorio_grande_e_renderizado_em_partes_mescladas_sem_deixar_temporarios(): void
    {
        $temporariosAntes = $this->temporarios();
        $totalLinhas = CihRelatorioPdfGerador::LINHAS_POR_PARTE + 10;

        $arquivo = app(CihRelatorioPdfGerador::class)->gerar($this->linhas($totalLinhas), $this->dados(), $this->usuario());

        try {
            $paginasMescladas = (new Fpdi())->setSourceFile($arquivo);

            $paginasParte = (new Fpdi())->setSourceFile(
                $soPrimeira = app(CihRelatorioPdfGerador::class)->gerar(
                    $this->linhas(CihRelatorioPdfGerador::LINHAS_POR_PARTE),
                    $this->dados(),
                    $this->usuario()
                )
            );
            @unlink($soPrimeira);

            $this->assertGreaterThan($paginasParte, $paginasMescladas);
            $this->assertSame($temporariosAntes, $this->temporarios() - 1, 'somente o arquivo final deve restar');
        } finally {
            @unlink($arquivo);
        }
    }

    public function test_rodape_e_desenhado_somente_na_ultima_parte(): void
    {
        $rodape = $this->createMock(RodapeDocumentoPdf::class);
        $rodape->expects($this->once())->method('desenharNaUltimaPagina');
        $this->app->instance(RodapeDocumentoPdf::class, $rodape);

        $arquivo = app(CihRelatorioPdfGerador::class)->gerar(
            $this->linhas(CihRelatorioPdfGerador::LINHAS_POR_PARTE + 10),
            $this->dados(),
            $this->usuario()
        );

        @unlink($arquivo);
    }

    /**
     * @return list<array<string, string>>
     */
    private function linhas(int $quantidade): array
    {
        $linhas = [];
        for ($i = 1; $i <= $quantidade; $i++) {
            $linhas[] = [
                'colaborador' => "COLABORADOR {$i}",
                'cargo' => 'CARGO',
                'area' => 'ÁREA',
                'centro_de_custo' => 'CC',
                'data_ocorrencia' => '11/11/2026',
                'tag' => 'TAG',
                'responsavel_lancamento' => 'RESP',
                'acao' => 'AÇÃO',
                'status' => 'aprovado',
                'data_aprovacao' => '16/12/2026',
                'responsavel_aprovacao' => 'GESTOR',
                'resposta_rh' => 'aprovado',
                'data_aprovacao_rh' => '23/12/2026',
                'rh_aprovacao' => 'RH',
            ];
        }

        return $linhas;
    }

    /**
     * @return array<string, mixed>
     */
    private function dados(): array
    {
        return [
            'data_inicio' => '2026-11-01',
            'data_fim' => '2026-11-30',
            'filtro_periodo' => true,
            'modelo_cih_config' => 'area',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function usuario(): array
    {
        return [
            'empresa_id' => 1,
            'id' => 1,
            'nome' => 'TESTE',
            'logo' => null,
            'razao_social' => 'EMPRESA TESTE',
            'endereco' => 'RUA TESTE',
            'cnpj' => '00.000.000/0001-00',
        ];
    }

    private function temporarios(): int
    {
        return count(glob(sys_get_temp_dir() . '/pdf_partes_*') ?: []);
    }
}
