<?php

namespace App\Services\Cih;

use App\Support\Pdf\MescladorPdf;
use App\Support\Pdf\RodapeDocumentoPdf;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renderiza o relatório PDF de CIH em partes de tamanho fixo e as mescla.
 *
 * O DomPDF mantém o documento inteiro em memória enquanto diagrama; renderizar
 * por partes deixa o pico de memória proporcional ao tamanho da parte, e não
 * ao total de linhas.
 */
class CihRelatorioPdfGerador
{
    public const VIEW = 'pdf.admissao.apontamento.cih';
    public const LINHAS_POR_PARTE = 50;

    public function __construct(
        private MescladorPdf $mesclador,
        private RodapeDocumentoPdf $rodape,
    ) {
    }

    /**
     * Gera o PDF em um arquivo temporário local e devolve o caminho.
     * O chamador é responsável por remover o arquivo.
     *
     * @param list<array<string, string>> $linhas
     * @param array<string, mixed> $dados cabeçalho do relatório (período, modelo CIH)
     * @param array<string, mixed> $usuario dados de empresa/usuário do cabeçalho e rodapé
     */
    public function gerar(array $linhas, array $dados, array $usuario): string
    {
        $partes = array_chunk($linhas, self::LINHAS_POR_PARTE) ?: [[]];
        $totalPartes = count($partes);
        $arquivos = [];

        try {
            $numeroInicial = 1;
            foreach ($partes as $indice => $parte) {
                $arquivos[] = $this->renderizarParte($parte, $dados, $usuario, [
                    'primeira_parte' => $indice === 0,
                    'ultima_parte' => $indice === $totalPartes - 1,
                    'numero_inicial' => $numeroInicial,
                ]);
                $numeroInicial += count($parte);
                unset($partes[$indice]);
            }

            if ($totalPartes === 1) {
                return array_pop($arquivos);
            }

            $destino = $this->arquivoTemporario();
            try {
                $this->mesclador->mesclar($arquivos, $destino);
            } catch (\Throwable $e) {
                @unlink($destino);
                throw $e;
            }

            return $destino;
        } finally {
            foreach ($arquivos as $arquivo) {
                @unlink($arquivo);
            }
        }
    }

    /**
     * @param list<array<string, string>> $linhas
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $usuario
     * @param array{primeira_parte: bool, ultima_parte: bool, numero_inicial: int} $controle
     */
    private function renderizarParte(array $linhas, array $dados, array $usuario, array $controle): string
    {
        $pdf = Pdf::setOptions([
            'logOutputFile' => storage_path('logs/log.htm'),
            'tempDir' => storage_path('logs/'),
        ])->loadView(self::VIEW, [
            'dados' => array_merge($dados, $controle, ['rows' => $linhas]),
            'usuario' => $usuario,
        ])->setPaper('A4', 'landscape');

        if ($controle['ultima_parte']) {
            $this->rodape->desenharNaUltimaPagina($pdf, $usuario);
        }

        $arquivo = $this->arquivoTemporario();
        file_put_contents($arquivo, $pdf->output());

        unset($pdf);
        gc_collect_cycles();

        return $arquivo;
    }

    private function arquivoTemporario(): string
    {
        return tempnam(sys_get_temp_dir(), 'cih_pdf_');
    }
}
