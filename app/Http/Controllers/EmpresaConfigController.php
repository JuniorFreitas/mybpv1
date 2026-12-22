<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\UpdateEmpresaConfigRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\Cliente;
use App\Models\EmpresaConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EmpresaConfigController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.controle-ponto.configuracoes.index');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(UpdateEmpresaConfigRequest $request, EmpresaConfig $config)
    {
        $dados = $request->all();

        try {
            \DB::beginTransaction();
            $config->update($dados);
            \DB::commit();

            return response()->json([], 200);
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error($e->getMessage());

            return response()->json([
                'msg' => 'Erro ao salvar as configuraçôes da empresa',
                'erros' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    public function getPermissoes(Request $request)
    {

        return response()->json([
            'perimetros_insert' => auth()->user()->can('controle_ponto_perimetros_insert'),
            'perimetros_update' => auth()->user()->can('controle_ponto_perimetros_update'),
            'perimetros_delete' => auth()->user()->can('controle_ponto_perimetros_delete'),
            'perimetros_funcionarios' => auth()->user()->can('controle_ponto_perimetros_funcionarios'),
            'config_empresa' => auth()->user()->can('controle_ponto_config_empresa'),
        ]);
    }

    public function atualizarFuncionarios(Request $request)
    {
        $resultado = Cliente::whereId(auth()->user()->empresa_id)->firstOrFail()->Funcionarios();
        $porPagina = $request->get('porPagina');
        $busca = false;
        if ($request->filled('campoBusca')) {
            $busca = $request->get('campoBusca');
            $resultado = $resultado->where('nome', 'like', '%'.$busca.'%');
        } else {
            $resultado = $resultado->orderBy('nome'); // senao busca tudo
        }
        $resultado->with([
            'Empresa:id,nome',
            'PerimetrosFuncionario:id,descricao',
        ]);

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => $resultado->items(),
        ]);
    }
}
