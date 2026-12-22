<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidaAcessoAnexoTenant;
use App\Models\Arquivo;
use Illuminate\Http\Request;

class PlanejamentoMovimentacaoController extends Controller
{
    use ValidaAcessoAnexoTenant;

    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_MOVIMENTACAO);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_MOVIMENTACAO, $arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_MOVIMENTACAO, $arquivo);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_MOVIMENTACAO, $arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_MOVIMENTACAO, $arquivo);
    }

    public function download(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_MOVIMENTACAO, $arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_MOVIMENTACAO, $arquivo);
    }
}
