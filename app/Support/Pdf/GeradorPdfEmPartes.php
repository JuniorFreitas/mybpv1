<?php

namespace App\Support\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renderiza relatórios PDF em partes de tamanho fixo e as mescla em um único arquivo.
 *
 * O DomPDF mantém o documento inteiro em memória enquanto diagrama; renderizar
 * por partes deixa o pico de memória proporcional ao tamanho da parte, e não
 * ao total de linhas. Cada parte começa em uma página nova.
 *
 * A view recebe em $dados, além dos dados comuns:
 *  - a chave de linhas (padrão "rows") com o bloco da parte;
 *  - primeira_parte / ultima_parte: para cabeçalho, título e totais gerais;
 *  - numero_inicial: numeração sequencial das linhas entre partes.
 */
class GeradorPdfEmPartes
{
    public function __construct(
        private MescladorPdf $mesclador,
        private RodapeDocumentoPdf $rodape,
    ) {
    }

    /**
     * Gera o PDF em um arquivo temporário local e devolve o caminho.
     * O chamador é responsável por remover o arquivo.
     *
     * @param iterable<array<int, mixed>> $blocos blocos de linhas, um por parte (aceita generator para carregar sob demanda)
     * @param array<string, mixed> $dados dados comuns a todas as partes
     * @param array<string, mixed> $usuario dados de empresa/usuário do cabeçalho e rodapé
     * @param array{chave_linhas?: string, com_rodape?: bool, orientacao?: string} $opcoes
     */
    public function gerar(string $view, iterable $blocos, array $dados, array $usuario, array $opcoes = []): string
    {
        $opcoes += ['chave_linhas' => 'rows', 'com_rodape' => true, 'orientacao' => 'landscape'];
        $arquivos = [];
        $pendente = null;
        $numeroInicial = 1;

        try {
            // Um bloco à frente: só assim se sabe qual parte é a última sem materializar todas
            foreach ($blocos as $bloco) {
                if ($pendente !== null) {
                    $arquivos[] = $this->renderizarParte($view, $pendente, $dados, $usuario, $opcoes, [
                        'primeira_parte' => $arquivos === [],
                        'ultima_parte' => false,
                        'numero_inicial' => $numeroInicial,
                    ]);
                    $numeroInicial += count($pendente);
                }
                $pendente = $bloco;
            }

            $arquivos[] = $this->renderizarParte($view, $pendente ?? [], $dados, $usuario, $opcoes, [
                'primeira_parte' => $arquivos === [],
                'ultima_parte' => true,
                'numero_inicial' => $numeroInicial,
            ]);
            unset($pendente);

            if (count($arquivos) === 1) {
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
     * @param array<int, mixed> $linhas
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $usuario
     * @param array{chave_linhas: string, com_rodape: bool, orientacao: string} $opcoes
     * @param array{primeira_parte: bool, ultima_parte: bool, numero_inicial: int} $controle
     */
    private function renderizarParte(string $view, array $linhas, array $dados, array $usuario, array $opcoes, array $controle): string
    {
        $pdf = Pdf::setOptions([
            'logOutputFile' => storage_path('logs/log.htm'),
            'tempDir' => storage_path('logs/'),
        ])->loadView($view, [
            'dados' => array_merge($dados, $controle, [$opcoes['chave_linhas'] => $linhas]),
            'usuario' => $usuario,
        ])->setPaper('A4', $opcoes['orientacao']);

        if ($opcoes['com_rodape'] && $controle['ultima_parte']) {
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
        return tempnam(sys_get_temp_dir(), 'pdf_partes_');
    }
}
