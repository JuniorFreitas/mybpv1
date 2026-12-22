<?php

namespace App\Http\Controllers;

use App\Http\Requests\Feedback\StoreMetasFeedbackRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\MetasFeedback;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetasFeedbackController extends Controller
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
    public function store(StoreMetasFeedbackRequest $request)
    {
        $this->authorize('admissao_historico');
        $dados = $request->all();

        try {
            DB::beginTransaction();

            MetasFeedback::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE META FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('admissao_historico');
        $metas = MetasFeedback::with('Feedback')->get();

        return response()->json([
            'metas' => $metas,
        ], 200);

    }
}
