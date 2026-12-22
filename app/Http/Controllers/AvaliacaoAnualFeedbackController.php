<?php

namespace App\Http\Controllers;

use App\Http\Requests\Avaliacao\StoreAvaliacaoAnualFeedbackRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\AvaliacaoAnualFeedback;
use App\Models\AvaliacaoAnualFeedbackQuantidade;
use App\Models\Topicos;
use App\Models\User;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;
use PDF;

class AvaliacaoAnualFeedbackController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function store(StoreAvaliacaoAnualFeedbackRequest $request)
    {
        $dados = $request->input();

        try {
            DB::beginTransaction();

            $qntAvaliacao = AvaliacaoAnualFeedbackQuantidade::whereFeedbackId($dados['feedback_id'])->count();

            $qntAvaliacao += 1;

            $info = [
                'gestor_id' => auth()->user()->id,
                'gestor_imediato' => $dados['gestor_imediato'],
                'observacao' => $dados['observacao'],
                'feedback_id' => $dados['feedback_id'],
                'quantidade_avaliacao' => $qntAvaliacao,
            ];
            AvaliacaoAnualFeedbackQuantidade::create($info);

            foreach ($dados['topicos'] as $topico) {
                foreach ($topico['perguntas'] as $form) {
                    $formulario = [];
                    $formulario['feedback_id'] = $dados['feedback_id'];
                    $formulario['pergunta_id'] = $form['id'];
                    $formulario['nota'] = $form['nota'];
                    $formulario['quantidade_avaliacao'] = $qntAvaliacao;
                    AvaliacaoAnualFeedback::create($formulario);
                }
            }
            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE AVALIACAO NOVENTA FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return JsonResponse|Response
     */
    public function show($id)
    {
        $topicos = Topicos::with('Perguntas')->get()->transform(function ($item) {
            $item->Perguntas->transform(function ($tem) {
                $tem->nota = '';

                return $tem;
            });

            return $item;
        });

        $tabela = AvaliacaoAnualFeedbackQuantidade::whereFeedbackId($id)->get();

        return response()->json([
            'topicos' => $topicos,
            'tabela' => $tabela,
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function avaliacaoAnualPDF($quantidade_avaliacao, $feedback_id)
    {
        $informacoes = AvaliacaoAnualFeedbackQuantidade::whereFeedbackId($feedback_id)->whereQuantidadeAvaliacao($quantidade_avaliacao)->firstOrFail();
        $avaliacao = AvaliacaoAnualFeedback::whereFeedbackId($feedback_id)->whereQuantidadeAvaliacao($quantidade_avaliacao)->get();

        $pdf = PDF::loadView('pdf.admissao.historico.avaliacaoanual.avaliacao', compact('avaliacao', 'informacoes'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream((new DataHora)->nomeUnico().'.pdf');
    }
}
