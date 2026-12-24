<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreCentroCustoRequest;
use App\Http\Requests\Cadastros\UpdateCentroCustoRequest;
use App\Models\CentroCusto;
use App\Models\CentroCustoFilial;
use App\Models\CentroCustoGestor;
use App\Models\ClienteFilial;
use App\Services\CentroCusto\CentroCustoCnpjSyncService;
use App\Services\CentroCusto\CentroCustoGestorSyncService;
use App\Services\CentroCusto\CentroCustoUnicidadeService;
use DB;
use Illuminate\Http\Request;

class CentroCustoController extends Controller
{
    public function __construct(
        private readonly CentroCustoGestorSyncService $gestorSyncService,
        private readonly CentroCustoCnpjSyncService $cnpjSyncService,
        private readonly CentroCustoUnicidadeService $unicidadeService
    ) {
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function index()
    {
        return view('g.cadastros.centrocusto.index');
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
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function store(StoreCentroCustoRequest $request)
    {
        $dados = $request->all();

        try {
            DB::beginTransaction();
            $centro = CentroCusto::create($dados);
            $this->gestorSyncService->sincronizar(
                $centro,
                $dados['gestor_id'] ?? null,
                $dados['gestor_substituto_id'] ?? null
            );
            $this->cnpjSyncService->sincronizar($centro, $dados['campoCnpj'] ?? null);
            DB::commit();
            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'msg' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return CentroCusto|CentroCusto[]|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model|\Illuminate\Http\Response
     */
    public function edit($id)
    {
        $centro = CentroCusto::find($id)->load([
            'Gestor',
            'GestorSubstituto.Usuario',
            'Filiais:id,centro_custo_id,cliente_filial_id,empresa_id,ativo',
        ]);

        $labelGestor = $this->labelGestorComStatus($centro->Gestor);
        $labelSubstituto = $this->labelGestorComStatus($centro->GestorSubstituto?->Usuario);

        $centro->autocomplete_label_gestor_modal = $labelGestor;
        $centro->autocomplete_label_gestor_modal_anterior = $labelGestor;
        $centro->gestor_substituto_id = $centro->GestorSubstituto?->usuario_id ?? '';
        $centro->autocomplete_label_gestor_substituto_modal = $labelSubstituto;
        $centro->autocomplete_label_gestor_substituto_modal_anterior = $labelSubstituto;
        $centro->campo_cnpj = $this->cnpjSyncService->resolverCampoCnpj($centro);

        return $centro;
    }

    /**
     * Nome do gestor no formulário; usuários inativos recebem sufixo padronizado.
     */
    private function labelGestorComStatus(?\App\Models\User $usuario): string
    {
        if (!$usuario) {
            return '';
        }

        $nome = (string) $usuario->nome;
        if ($usuario->ativo) {
            return $nome;
        }

        return $nome . ' - (-- Inativo --)';
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function update(UpdateCentroCustoRequest $request, $id)
    {
        $dados = $request->all();
        $centro = CentroCusto::find($id);

        try {
            DB::beginTransaction();
            $centro->update($dados);
            $this->gestorSyncService->sincronizar(
                $centro,
                $dados['gestor_id'] ?? null,
                $dados['gestor_substituto_id'] ?? null
            );
            $this->cnpjSyncService->sincronizar($centro, $dados['campoCnpj'] ?? null);
            DB::commit();
            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'msg' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }


    public function atualizar(Request $request)
    {
        $this->authorize('cadastro_centrocusto');
        $porPagina = $request->get('porPagina');
        $resultado = CentroCusto::with([
            'Empresa',
            'Gestor:id,nome,login,ativo',
            'GestorSubstituto.Usuario:id,nome,login,ativo',
            'Filiais' => function ($query) {
                $query->where('ativo', true)
                    ->whereNull('deleted_at')
                    ->with('Filial:id,dados');
            },
        ])
            ->withCount(['Filiais' => function ($query) {
                $query->where('ativo', true)->whereNull('deleted_at');
            }])
            ->orderBy('id');

        if ($request->filled('campoBusca')) {
            $termo = trim((string) $request->campoBusca);
            $resultado->where(function ($query) use ($termo) {
                $query->where('label', 'like', '%' . $termo . '%');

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

        $listaCcs = null;
        if ($request->filled('campoCnpj')) {
            $listaCcs = (new CentroCusto())->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
            $grupoCentros = $listaCcs['centros_custos'][$request->campoCnpj] ?? collect();

            if ($grupoCentros->isNotEmpty()) {
                $resultado->whereIn('id', $grupoCentros->pluck('id')->all());
            } else {
                $resultado->whereRaw('1 = 0');
            }
        }

        $resultado = $resultado->paginate($porPagina);

        if ($listaCcs === null) {
            $listaCcs = (new CentroCusto())->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
        }

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'lista_ccs' => $listaCcs,
            ]
        ], 200);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('cadastro_centrocusto');

        $centro = CentroCusto::find($request->id);
        if (!$centro) {
            return response()->json(['msg' => 'Centro de custo não encontrado.'], 404);
        }

        $ativoAlvo = !$centro->ativo;

        // Só bloqueia ao ativar: evita dois ativos com mesmo nome na mesma lotação.
        if ($ativoAlvo && $this->unicidadeService->existeConflito($centro, true)) {
            return response()->json([
                'msg' => 'Não é possível ativar',
                'erros' => [
                    'label' => ['Já existe um Centro de Custo ativo com este Nome no mesmo CNPJ.'],
                ],
            ], 400);
        }

        $centro->ativo = $ativoAlvo;
        $centro->save();
        $centro->refresh();

        return response()->json(['ativo' => $centro->ativo], 201);
    }

    public function getFiliais(Request $request)
    {
        $empresaId = auth()->user()?->empresa_id;
        if (!$empresaId) {
            return response()->json([], 200);
        }

        $resposta = $this->queryFiliaisDaEmpresa((int) $empresaId)
            ->where('ccf.ativo', $request->boolean('ativo', true))
            ->get();

        return response()->json($resposta, 200);
    }

    public function getFiliaisCentroDeCusto(Request $request)
    {
        $empresaId = auth()->user()?->empresa_id;
        if (!$empresaId) {
            return response()->json([], 200);
        }

        $resposta = $this->queryFiliaisDaEmpresa((int) $empresaId)
            ->where('ccf.ativo', true)
            ->where('ccf.centro_custo_id', (int) $request->input('centro_custo_id'))
            ->get();

        return response()->json($resposta, 200);
    }

    /**
     * Query Builder não aplica o ScopeEmpresa do TenantTrait: o empresa_id do usuário logado é obrigatório.
     */
    private function queryFiliaisDaEmpresa(int $empresaId): \Illuminate\Database\Query\Builder
    {
        return DB::table('centro_custo_filials as ccf')
            ->join('cliente_filials as cf', function ($join) use ($empresaId) {
                $join->on('cf.id', '=', 'ccf.cliente_filial_id')
                    ->where('cf.empresa_id', $empresaId)
                    ->whereNull('cf.deleted_at');
            })
            ->whereNull('ccf.deleted_at')
            ->where('ccf.empresa_id', $empresaId)
            ->select([
                'ccf.id',
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(cf.dados, '$.razao_social')) as razao_social"),
            ]);
    }
}
