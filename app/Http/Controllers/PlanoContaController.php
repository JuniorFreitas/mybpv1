<?php

namespace App\Http\Controllers;

use App\Http\Requests\Financeiro\StorePlanoContaRequest;
use App\Http\Requests\Financeiro\UpdatePlanoContaRequest;
use App\Models\CategoriaPlanoConta;
use App\Models\PlanoConta;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PlanoContaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $categorias = CategoriaPlanoConta::whereAtivo(true)->orderBy('descricao')->get(['id', 'descricao']);

        return view('g.financeiro.planos-conta.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create(Request $request) {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(StorePlanoContaRequest $request)
    {
        $this->authorize('financeiro_plano-conta_insert');
        PlanoConta::create($request->validated());

        return response()->json([], 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  PlanoConta  $planoConta
     * @return Response
     */
    public function edit(PlanoConta $plano)
    {
        return $plano;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  PlanoConta  $planoConta
     * @return Response
     */
    public function update(UpdatePlanoContaRequest $request, PlanoConta $plano)
    {
        $this->authorize('financeiro_plano-conta_update');
        $plano->update($request->validated());

        return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  PlanoConta  $planoConta
     * @return Response
     */
    public function destroy(PlanoConta $plano)
    {

        $this->authorize('financeiro_plano-conta_delete');
        $plano->delete();

        return response()->json([], 200);
    }

    public function atualizar(Request $request)
    {
        $this->authorize('financeiro_plano-conta');
        $categorias = CategoriaPlanoConta::orderBy('descricao')->get(['id', 'descricao']);
        $porPagina = $request->get('porPagina');
        $busca = false;
        if ($request->has('campoBusca')) {
            $busca = $request->get('campoBusca');
            if (intval($busca) > 0) { // se encontrar um numero
                $resultado = PlanoConta::where('id', '=', intval($busca))->orderBy('descricao');
            } else {
                $resultado = PlanoConta::where('descricao', 'like', '%'.$busca.'%')->orderBy('descricao');
            }
        } else {
            $resultado = PlanoConta::orderBy('descricao'); // senao busca tudo
        }
        $resultado->with('Categoria');

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => $resultado->items(),
            'categorias' => $categorias,
        ]);
    }
}
