<?php

namespace App\Services\Admissao;

use App\Models\Sistema;
use App\Services\Curriculo\Foto3x4ListagemCache;
use App\Services\Demissao\ComunicadoDispensaSemJustaCausaPdfService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Response;
use MasterTag\DataHora;

/**
 * Gera a ficha de admissão no padrão formal, com carga enxuta.
 */
class AdmissaoFichaPdfService
{
    public function __construct(
        private AdmissaoFichaQuery $query,
        private ComunicadoDispensaSemJustaCausaPdfService $padraoDocumento,
    ) {
    }

    public function stream(string $fcToken): Response
    {
        try {
            $feedbackId = (int) \Crypt::decrypt($fcToken);
        } catch (DecryptException) {
            abort(404);
        }

        $feedback = $this->query->carregar($feedbackId);
        abort_if($feedback === null || $feedback->Curriculo === null || $feedback->Admissao === null, 404);

        $curriculo = $feedback->Curriculo;
        $telefone = $curriculo->TelPrincipal;
        $contato = $telefone
            ? trim((string) $telefone->numero . ($telefone->tipo ? ' (' . $telefone->tipo . ')' : ''))
            : '';

        $dados = [
            'dados_empresa' => Sistema::getEmpresaFilialMatriz(
                $feedback->Admissao->centro_custo_filial_id,
                $feedback->empresa_id
            ),
            'dados_colaborador' => $feedback,
            'foto_3x4' => Foto3x4ListagemCache::paraPdf($curriculo->FotoTres?->first()),
            'telefone' => $contato !== '' ? $contato : 'Não informado',
            'solicitante' => auth()->user()?->nome,
        ];

        /** @var \Barryvdh\DomPDF\PDF $pdf */
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pdf.admissao.ficha', compact('dados'));
        $this->padraoDocumento->aplicarPadraoDocumento(
            $pdf,
            (string) ($dados['solicitante'] ?? '')
        );

        return $pdf->stream(
            'ficha_admissao_' . $curriculo->nome . '_' . (new DataHora())->nomeUnico() . '.pdf'
        );
    }
}
