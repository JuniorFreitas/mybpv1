<?php

namespace App\Support\Pdf;

use Barryvdh\DomPDF\PDF;
use Dompdf\Canvas;
use Dompdf\FontMetrics;
use MasterTag\DataHora;

/**
 * Desenha o rodapé institucional (usuário gerador, empresa, CNPJ e endereço)
 * no pé da última página, direto no canvas do DomPDF.
 *
 * Elementos HTML fixed/absolute não têm posição confiável no DomPDF (a
 * primeira página usa outra referência) e acabam sobre o conteúdo. O canvas
 * desenha em coordenadas exatas dentro da faixa que a view reserva com
 * @include('layouts.rodapePdfJob').
 */
class RodapeDocumentoPdf
{
    private const MARGEM_LATERAL = 28.35; // 1cm
    private const DISTANCIA_BASE = 14.0;
    private const TAMANHO_FONTE = 7.5;
    private const ALTURA_LINHA = 10.0;
    private const COR_TEXTO = [0.2, 0.2, 0.2];
    private const COR_LINHA = [0.6, 0.6, 0.6];

    /**
     * @param array<string, mixed> $usuario nome, razao_social, cnpj, endereco
     */
    public function desenharNaUltimaPagina(PDF $pdf, array $usuario): void
    {
        $linhaGeracao = sprintf(
            'Esse documento foi gerado automaticamente pelo usuário %s: Sistema Integrado MyBPIN em %s às %s.',
            $usuario['nome'] ?? '',
            (new DataHora())->dataCompleta(),
            (new DataHora())->horaCompleta()
        );

        $linhasEmpresa = [
            ($usuario['razao_social'] ?? '') . ' - CNPJ: ' . ($usuario['cnpj'] ?? ''),
            'Endereço: ' . ($usuario['endereco'] ?? ''),
        ];

        $pdf->render();

        $pdf->getDomPDF()->getCanvas()->page_script(
            function (int $pagina, int $totalPaginas, Canvas $canvas, FontMetrics $fontMetrics) use ($linhaGeracao, $linhasEmpresa) {
                if ($pagina !== $totalPaginas) {
                    return;
                }

                $fonte = $fontMetrics->getFont('helvetica');
                $larguraUtil = $canvas->get_width() - 2 * self::MARGEM_LATERAL;
                $y = $canvas->get_height() - self::DISTANCIA_BASE - self::ALTURA_LINHA * (count($linhasEmpresa) + 1) - 4;

                $canvas->text(
                    self::MARGEM_LATERAL,
                    $y,
                    $this->caber($linhaGeracao, $fonte, $larguraUtil, $fontMetrics),
                    $fonte,
                    self::TAMANHO_FONTE,
                    self::COR_TEXTO
                );

                $y += self::ALTURA_LINHA + 2;
                $canvas->line(
                    self::MARGEM_LATERAL,
                    $y,
                    $canvas->get_width() - self::MARGEM_LATERAL,
                    $y,
                    self::COR_LINHA,
                    0.5
                );

                foreach ($linhasEmpresa as $linha) {
                    $y += 2;
                    $canvas->text(
                        self::MARGEM_LATERAL,
                        $y,
                        $this->caber($linha, $fonte, $larguraUtil, $fontMetrics),
                        $fonte,
                        self::TAMANHO_FONTE,
                        [0, 0, 0]
                    );
                    $y += self::ALTURA_LINHA - 2;
                }
            }
        );
    }

    /**
     * Corta com reticências o texto que não cabe na largura útil (canvas não quebra linha).
     */
    private function caber(string $texto, string $fonte, float $largura, FontMetrics $fontMetrics): string
    {
        if ($fontMetrics->getTextWidth($texto, $fonte, self::TAMANHO_FONTE) <= $largura) {
            return $texto;
        }

        while ($texto !== '' && $fontMetrics->getTextWidth($texto . '…', $fonte, self::TAMANHO_FONTE) > $largura) {
            $texto = mb_substr($texto, 0, -1);
        }

        return $texto . '…';
    }
}
