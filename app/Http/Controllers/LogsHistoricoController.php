<?php

namespace App\Http\Controllers;

use App\Models\LogHistorico;
use Illuminate\Http\Request;

class LogsHistoricoController extends Controller
{
    public function atualizar(Request $request)
    {
        $this->authorize('admissao_historico');
        $resultado = LogHistorico::whereFeedbackId($request->feedback_id)
            ->with('Usuario:id,nome')
            ->orderBy('id', 'desc')
            ->paginate(50);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $resultado->items(),
            ],
        ]);
    }
}
