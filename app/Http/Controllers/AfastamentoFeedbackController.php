<?php

namespace App\Http\Controllers;

use App\Http\Requests\Afastamento\StoreAfastamentoFeedbackRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\AfastamentoFeedback;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;
use PDF;

class AfastamentoFeedbackController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function store(StoreAfastamentoFeedbackRequest $request)
    {
        $dados = $request->validated();

        try {
            DB::beginTransaction();

            $dados['quem_cadastrou'] = auth()->id();

            AfastamentoFeedback::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE AFASTAMENTO FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            //                return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    public function afastamentoPDF($id, $feedback_id)
    {
        $afastamento = AfastamentoFeedback::with('Usuario', 'Feedback')->whereId($id)->whereFeedbackId($feedback_id)->firstOrFail();
        $pdf = PDF::loadView('pdf.admissao.historico.afastamento.ficha', compact('afastamento'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream((new DataHora)->nomeUnico().'.pdf');

    }
}
