<?php

namespace Tests\Unit\Support\Pdf;

use App\Support\Pdf\GeradorPdfEmPartes;
use App\Support\Pdf\LinhasAgrupadasPdf;
use App\Support\Pdf\MescladorPdf;
use App\Support\Pdf\RodapeDocumentoPdf;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

// Cada teste renderiza PDFs reais; isolar o processo evita somar a memória do DomPDF entre testes
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class GeradorPdfEmPartesTest extends TestCase
{
    private const VIEW = 'pdf.relatorio.aniversariantes.aniversariantes';

    public function test_generator_e_consumido_sob_demanda_com_controle_de_partes(): void
    {
        $vistos = [];
        $blocos = (function () use (&$vistos) {
            foreach ([[1, 2], [3], [4, 5]] as $indice => $ids) {
                $vistos[] = $indice;
                yield array_map(fn ($id) => $this->aniversariante($id), $ids);
            }
        })();

        $rodape = $this->createMock(RodapeDocumentoPdf::class);
        $rodape->expects($this->once())->method('desenharNaUltimaPagina');
        $mesclador = $this->createMock(MescladorPdf::class);
        $mesclador->expects($this->once())
            ->method('mesclar')
            ->with($this->countOf(3), $this->isType('string'))
            ->willReturnCallback(fn (array $arquivos, string $destino) => copy($arquivos[0], $destino));

        $controles = [];
        view()->composer(self::VIEW, function ($view) use (&$controles, &$vistos) {
            $dados = $view->getData()['dados'];
            $controles[] = [$dados['primeira_parte'], $dados['ultima_parte'], $dados['numero_inicial'], count($dados['rows']), count($vistos)];
        });

        $arquivo = (new GeradorPdfEmPartes($mesclador, $rodape))->gerar(self::VIEW, $blocos, ['mes' => 'Dezembro'], $this->usuario());

        try {
            // última coluna: blocos já lidos do generator no momento do render (no máximo um à frente)
            $this->assertSame([
                [true, false, 1, 2, 2],
                [false, false, 3, 1, 3],
                [false, true, 4, 2, 3],
            ], $controles);
            $this->assertStringStartsWith('%PDF', file_get_contents($arquivo, false, null, 0, 4));
        } finally {
            @unlink($arquivo);
        }
    }

    public function test_sem_linhas_gera_uma_parte_sem_mesclar_e_sem_deixar_temporarios(): void
    {
        $antes = $this->temporarios();
        $mesclador = $this->createMock(MescladorPdf::class);
        $mesclador->expects($this->never())->method('mesclar');

        $arquivo = (new GeradorPdfEmPartes($mesclador, app(RodapeDocumentoPdf::class)))
            ->gerar(self::VIEW, [], ['mes' => 'Dezembro'], $this->usuario());

        try {
            $this->assertStringStartsWith('%PDF', file_get_contents($arquivo, false, null, 0, 4));
            $this->assertSame($antes + 1, $this->temporarios(), 'somente o arquivo final deve restar');
        } finally {
            @unlink($arquivo);
        }
    }

    public function test_linhas_agrupadas_marcam_inicio_fim_e_total_do_grupo(): void
    {
        $linhas = LinhasAgrupadasPdf::marcar([
            ['grupo' => 1], ['grupo' => 1], ['grupo' => 2], ['grupo' => 3], ['grupo' => 3], ['grupo' => 3],
        ], 'grupo');

        $this->assertSame(
            [[true, false, 2], [false, true, 2], [true, true, 1], [true, false, 3], [false, false, 3], [false, true, 3]],
            array_map(fn ($l) => [$l['primeiro_do_grupo'], $l['ultimo_do_grupo'], $l['total_do_grupo']], $linhas)
        );
        $this->assertSame([], LinhasAgrupadasPdf::marcar([], 'grupo'));
    }

    /**
     * @return array<string, string>
     */
    private function aniversariante(int $id): array
    {
        return ['nome' => "COLABORADOR {$id}", 'aniversario' => '01/12', 'email' => '', 'whatsapp' => ''];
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
