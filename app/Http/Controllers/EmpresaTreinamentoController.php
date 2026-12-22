<?php

namespace App\Http\Controllers;

use App\Http\Requests\Treinamentos\StoreEmpresaTreinamentoRequest;
use App\Http\Requests\Treinamentos\UpdateEmpresaTreinamentoRequest;
use App\Models\EmpresaTreinamento;
use App\Models\User;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EmpresaTreinamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function index()
    {
        return view('g.cadastros.empresatreinamento.index');
    }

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
    public function store(StoreEmpresaTreinamentoRequest $request)
    {
        $this->authorize('cadastro_empresa_treinamento_insert');
        $dados = $request->validated() + $request->input();

        try {
            DB::beginTransaction();

            EmpresaTreinamento::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE Empresa Treinamento:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return EmpresaTreinamento|Builder|Model|Response|object
     */
    public function edit($id)
    {
        return EmpresaTreinamento::whereId($id)->first();
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse|Response
     */
    public function update(UpdateEmpresaTreinamentoRequest $request, $id)
    {
        $this->authorize('cadastro_empresa_treinamento_update');
        $dados = $request->validated() + $request->input();

        try {
            DB::beginTransaction();

            $et = EmpresaTreinamento::whereId($id)->firstOrFail();

            $et->update($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error UPDATE Empresa Treinamento:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $resultado = EmpresaTreinamento::whereNotNull('nome');

        if ($request->filled('campoBusca')) {
            $resultado->where('nome', 'like', '%'.$request->campoBusca.'%');
        }

        $resultado = $resultado->paginate($request->pages);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
            ],
        ]);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('cadastro_empresa_treinamento');

        $treinamento = EmpresaTreinamento::findOrFail($request->id);

        $treinamento->ativo = ! $treinamento->ativo;
        $treinamento->save();
        $treinamento->refresh();

        return response()->json(['ativo' => $treinamento->ativo], 201);
    }
}
