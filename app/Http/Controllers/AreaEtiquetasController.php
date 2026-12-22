<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreAreaEtiquetaRequest;
use App\Http\Requests\Cadastros\UpdateAreaEtiquetaRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\AreaEtiqueta;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AreaEtiquetasController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        return view('g.cadastros.areas.index');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function store(StoreAreaEtiquetaRequest $request)
    {
        $dados = $request->all();

        try {
            DB::beginTransaction();
            $areaEtiqueta = AreaEtiqueta::create($dados);
            DB::table('cliente_area_etiquetas')->insert([
                'cliente_id' => $areaEtiqueta->empresa_id,
                'area_etiqueta_id' => $areaEtiqueta->id,
                'numero_supervisor' => $dados['numero_supervisor'],
            ]);
            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return AreaEtiqueta|AreaEtiqueta[]|Collection|Model|Response
     */
    public function edit($id)
    {
        $area = AreaEtiqueta::findOrFail($id)->load('Gestor');
        $area->autocomplete_label_gestor_modal = $area->Gestor ? $area->Gestor->nome : '';
        $area->autocomplete_label_gestor_modal_anterior = $area->Gestor ? $area->Gestor->nome : '';
        $area->numero_supervisor = DB::table('cliente_area_etiquetas')->where('area_etiqueta_id', $id)->value('numero_supervisor');

        return $area;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse
     */
    public function update(UpdateAreaEtiquetaRequest $request, $id)
    {
        $dados = $request->all();
        $dados['ativo'] = $dados['ativo'] == 'true' ? true : false;
        $area = AreaEtiqueta::find($id);

        try {
            DB::beginTransaction();

            $area->update($dados);
            $clienteArea = DB::table('cliente_area_etiquetas')->where('area_etiqueta_id', $id);
            if ($clienteArea->count() > 0) {
                $clienteArea->update([
                    'numero_supervisor' => $dados['numero_supervisor'],
                ]);
            } else {
                DB::table('cliente_area_etiquetas')->insert([
                    'cliente_id' => $area->empresa_id,
                    'area_etiqueta_id' => $area->id,
                    'numero_supervisor' => $dados['numero_supervisor'],
                ]);
            }

            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('cadastro_areaetiqueta');
        $porPagina = $request->get('porPagina');
        $resultado = AreaEtiqueta::with('Gestor:id,nome,empresa_id', 'CentroCusto:id,empresa_id,label')->orderBy('id');

        if ($request->filled('campoBusca')) {
            $termo = trim((string) $request->campoBusca);
            $resultado->where(function ($query) use ($termo) {
                $query->where('label', 'like', '%'.$termo.'%');
                if (is_numeric($termo)) {
                    $query->orWhere('id', (int) $termo);
                }
            });
        }

        if ($request->filled('campoStatus')) {
            $status = filter_var($request->campoStatus, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($status !== null) {
                $resultado->whereAtivo($status);
            }
        }

        $resultado = $resultado->paginate($porPagina);
        $items = collect($resultado->items());
        $supervisores = DB::table('cliente_area_etiquetas')
            ->whereIn('area_etiqueta_id', $items->pluck('id'))
            ->pluck('numero_supervisor', 'area_etiqueta_id');

        $items = $items->map(function (AreaEtiqueta $area) use ($supervisores) {
            $area->gestor_nome = $area->Gestor?->nome;
            $area->centro_custo_label = $area->CentroCusto?->label;
            $area->numero_supervisor = $supervisores[$area->id] ?? null;

            return $area;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $items->values()->all(),
                'empresa_id' => auth()->user()->empresa_id,
            ],
        ], 200);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('cadastro_areaetiqueta');

        $area = AreaEtiqueta::findOrFail($request->id);
        $area->ativo = ! $area->ativo;
        $area->save();
        $area->refresh();

        return response()->json(['ativo' => $area->ativo], 201);
    }
}
