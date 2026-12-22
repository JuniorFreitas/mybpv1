<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeriasFeedback\StoreFeriasFeedbackRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\FeriasFeedback;
use App\Models\FeriasPrevista;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;
use PDF;

class FeriasFeedbackController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function store(StoreFeriasFeedbackRequest $request)
    {
        $dados = $request->validated();

        try {
            DB::beginTransaction();

            $dados['quem_cadastrou'] = auth()->id();

            FeriasFeedback::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE FERIAS FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            //                return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  FeriasFeedback  $feriasFeedback
     * @return JsonResponse|Response
     */
    public function show($curriculo_id)
    {

        $ferias = FeriasPrevista::whereColaboradorId($curriculo_id)->with(
            'Colaborador',
            'CentroCusto',
            'UserCadastrou',
            'QuemAprovou',
            'PeriodoAquisitivo',
        );

        return response()->json([
            'ferias' => $ferias->get(),
            'hoje' => (new DataHora)->dataCompleta(),
        ], 200);
    }

    public function feriasPDF($id, $feedback_id)
    {
        $ferias = FeriasFeedback::with('Usuario', 'Feedback')->whereId($id)->whereFeedbackId($feedback_id)->firstOrFail();
        $pdf = PDF::loadView('pdf.admissao.historico.ferias.ficha', compact('ferias'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream((new DataHora)->nomeUnico().'.pdf');

    }
}
