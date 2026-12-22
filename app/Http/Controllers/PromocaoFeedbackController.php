<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromocaoFeedback\StorePromocaoFeedbackRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\PromocaoFeedback;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PromocaoFeedbackController extends Controller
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
    public function store(StorePromocaoFeedbackRequest $request)
    {
        $dados = $request->validated();

        try {
            DB::beginTransaction();

            PromocaoFeedback::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE PROMOÇÃO FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            //                return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return PromocaoFeedback|Response
     */
    public function edit(PromocaoFeedback $promocaoFeedback)
    {
        return $promocaoFeedback;
    }

    public function atualizar($feedback)
    {
        $promocoes = PromocaoFeedback::where('feedback_id', $feedback)->get();

        return response()->json([
            'promocoes' => $promocoes,
        ], 200);
    }
}
