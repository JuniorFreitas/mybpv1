<?php

namespace App\Http\Controllers;

use App\Http\Requests\Feedback\StoreFeedbackHistoricoRequest;
use App\Models\FeedbackHistorico;
use App\Support\SafeHtmlSanitizer;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;

class FeedbackHistoricoController extends Controller
{
    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function store(StoreFeedbackHistoricoRequest $request)
    {
        $this->authorize('admissao_historico');
        $dados = $request->all();
        if (isset($dados['descricao']) && is_string($dados['descricao'])) {
            $dados['descricao'] = SafeHtmlSanitizer::sanitize($dados['descricao']);
        }
        if (isset($dados['compromisso']) && is_string($dados['compromisso'])) {
            $dados['compromisso'] = SafeHtmlSanitizer::sanitize($dados['compromisso']);
        }
        unset($dados['empresa_id']);

        try {
            DB::beginTransaction();

            FeedbackHistorico::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE FEEDBACK HISTORICO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            return response()->json(['msg' => 'Houve um erro ao salvar o histórico de feedback.'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('admissao_historico');
        $feedback_historico = FeedbackHistorico::whereFeedbackId($request->feedback_id)->with('Feedback')->get();

        return response()->json([
            'feedback_historico' => $feedback_historico,
            'hoje' => (new DataHora)->dataCompleta(),
        ], 200);

    }
}
