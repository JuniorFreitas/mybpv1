<?php

namespace App\Support\Pdf;

use Illuminate\Support\Facades\Storage;

/**
 * Envia um PDF gerado localmente para o disco de exportações via stream,
 * sem carregar o arquivo inteiro em memória, e remove o temporário.
 */
class ArmazenamentoExportacaoPdf
{
    public const DISCO = 'disco-exportacao';

    public function enviar(string $arquivoLocal, string $nomeDestino): void
    {
        $stream = fopen($arquivoLocal, 'rb');

        try {
            Storage::disk(self::DISCO)->put($nomeDestino, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($arquivoLocal);
        }
    }
}
