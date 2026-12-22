<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreEmpresaTemporariaRequest;
use App\Http\Requests\Cadastros\UpdateEmpresaTemporariaRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\EmpresaTemporaria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class EmpresaTemporariaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.cadastros.empresa-temporaria.index');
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
    public function store(StoreEmpresaTemporariaRequest $request)
    {
        $dados = $request->all();

        try {
            $bairro = $dados['dados']['endereco']['bairro'];
            $cep = $dados['dados']['endereco']['cep'];
            $complemento = $dados['dados']['endereco']['complemento'] ? $dados['dados']['endereco']['complemento'].',' : '';
            $end_numero = $dados['dados']['endereco']['end_numero'] ? 'Nº '.$dados['dados']['endereco']['end_numero'] : ' S/N';
            $logradouro = $dados['dados']['endereco']['logradouro'];
            $municipio = $dados['dados']['endereco']['municipio'];
            $uf = $dados['dados']['endereco']['uf'];

            $dados['dados']['endereco']['endereco_completo'] = "$logradouro, $end_numero , $complemento CEP: $cep, $bairro, $municipio/$uf";

            DB::beginTransaction();
            EmpresaTemporaria::create($dados);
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
     * @return EmpresaTemporaria
     */
    public function edit(EmpresaTemporaria $empresaTemporarium)
    {
        return $empresaTemporarium;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function update(UpdateEmpresaTemporariaRequest $request, EmpresaTemporaria $empresaTemporarium)
    {
        $dados = $request->all();

        try {
            $bairro = $dados['dados']['endereco']['bairro'];
            $cep = $dados['dados']['endereco']['cep'];
            $complemento = $dados['dados']['endereco']['complemento'] ? $dados['dados']['endereco']['complemento'].',' : '';
            $end_numero = $dados['dados']['endereco']['end_numero'] ? 'Nº '.$dados['dados']['endereco']['end_numero'] : ' S/N';
            $logradouro = $dados['dados']['endereco']['logradouro'];
            $municipio = $dados['dados']['endereco']['municipio'];
            $uf = $dados['dados']['endereco']['uf'];

            $dados['dados']['endereco']['endereco_completo'] = "$logradouro, $end_numero , $complemento CEP: $cep, $bairro, $municipio/$uf";

            DB::beginTransaction();
            $empresaTemporarium->update($dados);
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
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(EmpresaTemporaria $empresaTemporarium)
    {
        $empresaTemporarium->delete();
        //        return response()->json([],200);
    }

    public function ativaDesativa(Request $request)
    {

        $this->authorize('cadastro_empresa_temporaria_update');

        $empresa = EmpresaTemporaria::findOrFail($request->id);

        $empresa->ativo = ! $empresa->ativo;
        $empresa->save();
        $empresa->refresh();

        return response()->json(['ativo' => $empresa->ativo], 201);
    }

    public function atualizar(Request $request)
    {
        $resultado = EmpresaTemporaria::orderBy('razao_social');

        $resultado = $resultado->paginate($request->pages);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => ['itens' => $resultado->items()],
        ]);
    }
}
