<?php

namespace App\Http\Controllers;

use App\Http\Requests\Operacional\StoreAtaReuniaoRequest;
use App\Http\Requests\Operacional\UpdateAtaReuniaoRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\AtaReuniao;
use App\Models\AtaReuniaoAcao;
use App\Models\AtaReuniaoAssunto;
use App\Models\AtaReuniaoParticipante;
use App\Models\AtaReuniaoTipo;
use App\Models\User;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;
use PDF;

class AtaReuniaoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.administracao.atareuniao.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return JsonResponse|Response
     */
    public function create() {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function store(StoreAtaReuniaoRequest $request)
    {
        $this->authorize('administracao_atareuniao_insert');
        $dados = $request->input();

        try {
            DB::beginTransaction();

            $newTime = explode(' às ', $dados['data_inicio']);
            $newDH = $newTime[0].' '.$newTime[1];
            $data = new DataHora($newDH);
            $dados['data_inicio'] = $data->dataHoraInsert();

            $newTime = explode(' às ', $dados['data_fim']);
            $newDH = $newTime[0].' '.$newTime[1];
            $data = new DataHora($newDH);
            $dados['data_fim'] = $data->dataHoraInsert();

            $ata = [
                'centro_custo_id' => $dados['centro_custo_id'] ?? null,
                'area_etiqueta_id' => $dados['area_etiqueta_id'] ?? null,
                'quem_cadastrou' => auth()->user()->id,
                'local' => $dados['local'],
                'data_inicio' => $dados['data_inicio'],
                'data_fim' => $dados['data_fim'],
            ];

            $id = AtaReuniao::create($ata)->id;

            foreach ($dados['assuntos'] as $s) {
                $as = [
                    'ata_reuniao_id' => $id,
                    'assunto' => $s['assunto'],
                ];
                AtaReuniaoAssunto::create($as);
            }

            foreach ($dados['tipos'] as $t) {
                $ti = [
                    'ata_reuniao_id' => $id,
                    'tipo' => $t['tipo'],
                    'observacao' => $t['observacao'],
                ];
                AtaReuniaoTipo::create($ti);
            }

            foreach ($dados['acoes'] as $a) {
                $ac = [
                    'ata_reuniao_id' => $id,
                    'acao' => $a['acao'],
                    'prazo' => $a['prazo'],
                    'continuo' => $a['continuo'],
                    'status' => 'andamento',
                    'observacao' => $a['observacao'],
                    'responsavel' => $a['responsavel'],
                    'email' => $a['email'],
                ];
                AtaReuniaoAcao::create($ac);
            }

            foreach ($dados['participantes'] as $p) {
                $pa = [
                    'ata_reuniao_id' => $id,
                    'nome' => $p['nome'],
                    'funcao' => $p['funcao'],
                ];
                AtaReuniaoParticipante::create($pa);
            }

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE ATA REUNIÃO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
            // return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  AtaReuniao  $ataReuniao
     * @return void
     */
    public function edit($id)
    {
        return AtaReuniao::where('id', $id)->with('Assuntos', 'Tipos', 'Acoes', 'Participantes', 'QuemCadastrou')->first();
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse|Response
     */
    public function update(UpdateAtaReuniaoRequest $request, $id)
    {
        $this->authorize('cadastro_beneficio_update');
        $dados = $request->input();

        try {
            DB::beginTransaction();

            $ata = AtaReuniao::where('id', $dados['id'])->first();

            $dadosAta = [
                'local' => $dados['local'],
                'centro_custo_id' => $dados['centro_custo_id'] ?? null,
                'area_etiqueta_id' => $dados['area_etiqueta_id'] ?? null,
            ];

            $ata->update($dadosAta);

            foreach ($dados['acoes'] as $a) {

                $acao = AtaReuniaoAcao::where('id', $a['id'])->firstOrFail();

                $acao->update(['status' => $a['status']]);
            }

            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error UPDATE ATA REUNIÃO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            // return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('administracao_atareuniao');
        $porPagina = $request->get('porPagina');

        if (auth()->user()->can('administracao_atareuniao_privilegio_adm')) {
            $resultado = AtaReuniao::with('Assuntos', 'Tipos', 'Acoes', 'Participantes', 'QuemCadastrou');
        } else {
            $resultado = AtaReuniao::vinculados()->with('Assuntos', 'Tipos', 'Acoes', 'Participantes', 'QuemCadastrou');
        }

        // Cada model define em quais campos a busca procura.
        if ($request->filled('campoBusca')) {
            $resultado->buscaTexto((string) $request->input('campoBusca'));
        }

        //      privilegio_gestor_area
        //      privilegio_gestor_centro_custo

        $resultado = $resultado->orderByDesc('updated_at')->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'empresa_id' => auth()->user()->empresa_id,
            ],
        ], 200);

    }

    public function pdf($item)
    {

        $atareuniao = AtaReuniao::with('Assuntos', 'Tipos', 'Acoes', 'Participantes', 'QuemCadastrou')->findOrFail($item);

        // dd($atareuniao);

        $pdf = PDF::loadView('pdf.administracao.atareuniao.atareuniao', compact('atareuniao'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream('ata_de_reuniao_'.(new DataHora)->nomeUnico().'.pdf');
    }
}
