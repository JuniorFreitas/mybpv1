<?php

namespace App\Support\Pdf;

use setasign\Fpdi\Fpdi;

/**
 * Junta arquivos PDF em um só, página a página, preservando o tamanho e a
 * orientação de cada página.
 */
class MescladorPdf
{
    /**
     * @param list<string> $arquivos caminhos locais, na ordem desejada
     */
    public function mesclar(array $arquivos, string $destino): void
    {
        $pdf = new Fpdi();

        foreach ($arquivos as $arquivo) {
            $totalPaginas = $pdf->setSourceFile($arquivo);

            for ($pagina = 1; $pagina <= $totalPaginas; $pagina++) {
                $template = $pdf->importPage($pagina);
                $tamanho = $pdf->getTemplateSize($template);

                $pdf->AddPage($tamanho['orientation'], [$tamanho['width'], $tamanho['height']]);
                $pdf->useTemplate($template);
            }
        }

        $pdf->Output('F', $destino);
    }
}
