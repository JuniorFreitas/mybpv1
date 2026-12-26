<?php

namespace App\Services\Recrutamento;

use App\Models\Sistema;
use App\Services\Demissao\ComunicadoDispensaSemJustaCausaPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Gera o PDF do currículo no padrão formal, com carga enxuta.
 */
class RecrutamentoCurriculoPdfService
{
    public function __construct(
        private RecrutamentoCurriculoQuery $query,
        private ComunicadoDispensaSemJustaCausaPdfService $padraoDocumento,
    ) {
    }

    public function stream(int $id): Response
    {
        $recrutamento = $this->query->carregarPdf($id);
        $dados = [
            'dados_empresa' => Sistema::getEmpresaFilialMatriz(null, $this->query->empresaId()),
        ];

        /** @var \Barryvdh\DomPDF\PDF $pdf */
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pdf.recrutamento.curriculo', [
            'recrutamento' => $recrutamento,
            'dados' => $dados,
        ]);
        $this->padraoDocumento->aplicarPadraoDocumento(
            $pdf,
            (string) (auth()->user()?->nome ?? '')
        );

        return $pdf->stream('curriculo' . Str::slug((string) $recrutamento->nome) . '.pdf');
    }
}
