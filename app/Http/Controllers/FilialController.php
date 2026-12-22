<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreFilialRequest;
use App\Http\Requests\Cadastros\UpdateFilialRequest;
use App\Models\Area;
use App\Models\Cliente;
use App\Models\ClienteFilial;
use App\Models\Servico;
use App\Models\Sistema;
use App\Models\User;
use DB;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FilialController extends Controller
{
    private function garantirAcessoEmpresa(int $empresaId): void
    {
        $user = auth()->user();
        $ehMybpAdmin = (int) $user->empresa_id === User::MYBP_EMPRESA_ID
            && $user->can('administracao_clientes');

        abort_unless($ehMybpAdmin || (int) $user->empresa_id === $empresaId, 403);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function store(StoreFilialRequest $request)
    {
        $this->authorize('administracao_clientes_insert');
        $dados = $request->all();

        $dto = ClienteFilial::DTO();

        $dados = array_fill_keys((array) $dto, $dados)[''];
        unset($dados['id']);

        $empresaAlvo = isset($dados['empresa_id']) ? (int) $dados['empresa_id'] : (int) auth()->user()->empresa_id;
        $this->garantirAcessoEmpresa($empresaAlvo);
        $dados['empresa_id'] = $empresaAlvo;

        try {
            DB::beginTransaction();
            ClienteFilial::withoutGlobalScopes()->create($dados);
            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            $msg = "error STORE Filial:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json([
                'msg' => 'Erro ao cadastrar filial.',
            ], 400);
        }
    }

    public function edit(ClienteFilial $filial)
    {
        $this->authorize('administracao_clientes');
        $this->garantirAcessoEmpresa((int) $filial->empresa_id);

        return $filial;
    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws AuthorizationException
     * @throws \Throwable
     */
    public function update(UpdateFilialRequest $request, ClienteFilial $filial)
    {
        $this->authorize('administracao_clientes_update');
        $this->garantirAcessoEmpresa((int) $filial->empresa_id);

        $dados = $request->all();

        $dto = ClienteFilial::DTO();

        $dados = array_fill_keys((array) $dto, $dados)[''];
        $dados['empresa_id'] = (int) $filial->empresa_id;

        try {
            DB::beginTransaction();
            $filial->update($dados);
            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            $msg = "error Update Filial:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json([
                'msg' => 'Erro ao atualizar filial.',
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  Cliente  $clientes
     * @return Response
     */
    public function destroy(ClienteFilial $filial)
    {
        $this->authorize('administracao_clientes_delete');
        $this->garantirAcessoEmpresa((int) $filial->empresa_id);
        $filial->delete();
    }

    public function atualizar(Request $request)
    {
        $this->authorize('administracao_clientes');
        $empresaAlvo = $request->filled('empresa_id') ? (int) $request->empresa_id : (int) auth()->user()->empresa_id;
        $this->garantirAcessoEmpresa($empresaAlvo);

        $resultado = ClienteFilial::whereEmpresaId($empresaAlvo)->orderBy('id')->paginate(50);
        $servicos = Servico::whereAtivo(true)->orderBy('titulo')->get();
        $areas = Area::whereAtivo(true)->get();

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $resultado->items(),
                'dto' => ClienteFilial::DTO(),
                'servicos' => $servicos,
                'areas' => $areas,
            ],
        ]);
    }

    public function ativaDesativa(ClienteFilial $filial)
    {
        $this->authorize('administracao_clientes_update');
        $this->garantirAcessoEmpresa((int) $filial->empresa_id);

        $filial->ativo = ! $filial->ativo;
        $filial->save();
        $filial->refresh();

        return response()->json(['ativo' => $filial->ativo], 201);
    }

    public function buscaCNPJ(Request $request)
    {
        return Sistema::verificaCnpjCadastrado(ClienteFilial::class, $request->dados->cnpj);
    }
}
