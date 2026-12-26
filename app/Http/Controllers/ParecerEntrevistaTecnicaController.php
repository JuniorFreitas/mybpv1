<?php

namespace App\Http\Controllers;

use App\Exports\Entrevistas\parecerTecnicaExport;
use App\Http\Requests\Entrevista\StoreParecerEntrevistaTecnicaRequest;
use App\Http\Requests\Entrevista\UpdateParecerEntrevistaTecnicaRequest;
use App\Jobs\JobExportaExcel;
use App\Models\FeedbackCurriculo;
use App\Models\ParecerEntrevistaTecnica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use MasterTag\DataHora;
use PDF;

class ParecerEntrevistaTecnicaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('g.entrevistas.parecer_entrevista_tecnica.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreParecerEntrevistaTecnicaRequest $request)
    {
        $dados = $request->input();
        try {
            DB::beginTransaction();
            ParecerEntrevistaTecnica::create($dados);
            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
//                return $e->getMessage();
            $msg = "error PARECER RH ROTA UPDATE:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()}| Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\ParecerEntrevistaTecnica $entrevistaTecnica
     * @return \Illuminate\Http\Response
     */
    public function show(ParecerEntrevistaTecnica $entrevistaTecnica)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\ParecerEntrevistaTecnica $entrevistaTecnica
     * @return \Illuminate\Http\Response
     */
    public function edit(FeedbackCurriculo $entrevistaTecnica)
    {
        $feedback = $entrevistaTecnica->load(
            'parecerTecnica',
            'parecerRh:feedback_id,tipo_entrevista',
            'Curriculo',
            'Curriculo.Formacao',
            'TelPrincipal',
            'VagaAberta.vagaSelecionada'
        );
        return response()->json($feedback, 200);
    }

    /**
     * @param Request $request
     * @param ParecerEntrevistaTecnica $entrevistaTecnica
     * @return \Illuminate\Http\JsonResponse
     * @throws \Throwable
     */
    public function update(UpdateParecerEntrevistaTecnicaRequest $request, ParecerEntrevistaTecnica $entrevistaTecnica)
    {
        abort_unless(
            $entrevistaTecnica->FeedbackCurriculo
                && (int) $entrevistaTecnica->FeedbackCurriculo->empresa_id === (int) auth()->user()->empresa_id,
            404
        );
        $dados = $request->input();
        try {
            DB::beginTransaction();
            $entrevistaTecnica->update($dados);
            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error PARECER RH ROTA UPDATE:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()}| Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\ParecerEntrevistaTecnica $entrevistaTecnica
     * @return \Illuminate\Http\Response
     */
    public function destroy(ParecerEntrevistaTecnica $entrevistaTecnica)
    {
        //
    }

    public function atualizar(Request $request)
    {

        $resultado = $this->filtro($request)->paginate(\App\Support\PaginacaoListagem::porPagina($request->pages));

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $resultado->items(),
            ]
        ]);
    }

    public function filtro(Request $request)
    {
        $resultado = FeedbackCurriculo::with(
            'Curriculo:id,nome,cpf,rg,orgao_expeditor,nascimento,logradouro,complemento,bairro,municipio,uf,cep,formacao,pcd,email,municipio_id,uf_vaga',
            'Cliente:id,razao_social',
            'VagaAberta.VagaSelecionada',
            'VagaAberta.Vaga:id,nome',
            'VagaAberta.Municipio:id,nome,uf',
            'parecerRh:feedback_id,nota',
            'parecerTecnica:id,feedback_id,nota',
            'parecerRota:feedback_id,tem_rota',
            'parecerTeste:feedback_id,nota_teste'
        )->has('parecerRh')
            ->where('empresa_id', (int) auth()->user()->empresa_id)
            ->whereIn('selecionado', ['sim', 'standby'])->whereInteresse(true);

        $filtroPeriodo = $request->filtroPeriodo == 'true';
        if ($filtroPeriodo) {
            $periodo = explode(' até ', $request->periodo);
            $dataInicio = new DataHora($periodo[0]. ' 00:00:00');
            $dataFim = new DataHora($periodo[1]. ' 23:59:59');
            $resultado->whereHas('parecerRota', function ($q) use ($dataInicio, $dataFim) {
                $q->where('created_at', '>=', $dataInicio->dataHoraInsert())
                    ->where('created_at', '<=', $dataFim->dataHoraInsert());
            });
        }

        if ($request->filled('campoBusca')) {
            $resultado->whereHas('Curriculo', function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $like = \App\Support\BuscaLike::contem($request->campoBusca);
                    $q->where('nome', 'like', $like)->orWhere('cpf', 'like', $like);
                    if ($id = \App\Support\BuscaLike::idNumerico($request->campoBusca)) {
                        $q->orWhere('id', $id);
                    }
                });
            });
        }

        if ($request->filled('campoVaga')) {
            $resultado->whereHas('VagaAberta', function ($query) use ($request) {
                $query->whereId($request->campoVaga);
            });
        }

        if ($request->filled('campoUf')) {
            $resultado->whereHas('Curriculo', function ($q) use ($request) {
                $q->whereUfVaga($request->campoUf);
            });
        }

        if ($request->filled('campoCPF')) {
            $resultado->whereHas('Curriculo', function ($query) use ($request) {
                $query->whereCpf($request->campoCPF);
            });
        }

        if ($request->filled('campoPcd')) {
            $campoPcd = $request->campoPcd == 'true' ? true : false;
            $resultado->whereHas('Curriculo', function ($query) use ($campoPcd) {
                $query->wherePcd($campoPcd);
            });
        }
        return $resultado->orderByDesc('created_at');

    }

    public function export(Request $request)
    {
        $resultado = $this->filtro($request)->get();
        $head = [
            "Nome",
            "Vaga",
            "PCD",
            "Parecer RH Nota",
            "Observação",
            "E-mail",
            "Bairro",
            "CEP",
            "Endereço",
            "municipio",
            "Estado",
            "Complemento"
        ];

        $rows = [];

        foreach ($resultado as $row) {
            $rows[] = [
                $row->Curriculo->nome,
                $row->vaga_aberta_municipio,
                $row->Curriculo->pcd = false ? "SIM" : "NÂO",
                $row->parecerRh->nota,
                $row->obs,
                $row->Curriculo->email,
                $row->Curriculo->bairro,
                $row->Curriculo->cep,
                $row->Curriculo->logradouro,
                $row->Curriculo->municipio,
                $row->Curriculo->uf,
                $row->Curriculo->complemento,

            ];
        }

        $nameArquivo = "parecer_entrevista_tecnica" . rand(1000, 9999) . "_" . date('YmdHis') . ".xlsx";
        JobExportaExcel::dispatch(auth()->id(), "Parecer - Entrevista - Tecnica", $head, $rows, $nameArquivo);
        return response()->json(['msg' => 'Estamos gerando seu arquivo excel, assim que finalizado você será notificado.']);
    }


    public function getFichaPdf(Request $request)
    {
        $parecerTecnica = ParecerEntrevistaTecnica::whereKey($request->id)
            ->whereHas('FeedbackCurriculo', fn ($q) => $q->where('feedback_curriculos.empresa_id', auth()->user()->empresa_id))
            ->firstOrFail()
            ->append('data_entrevista');
        $dados = $parecerTecnica;
        $pdf = PDF::loadView('pdf.entrevista.entrevista_tecnica.ficha', compact('dados'));
        $pdf->setPaper('A4', 'portrait');
        return $pdf->stream("parecer_tecnica" . Str::slug($parecerTecnica->FeedbackCurriculo->Curriculo->nome) . ".pdf");
    }

}
