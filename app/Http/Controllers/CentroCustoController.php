<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreCentroCustoRequest;
use App\Http\Requests\Cadastros\UpdateCentroCustoRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\CentroCusto;
use App\Models\CentroCustoFilial;
use App\Models\User;
use App\Services\CentroCusto\CentroCustoCnpjSyncService;
use App\Services\CentroCusto\CentroCustoGestorSyncService;
use App\Services\CentroCusto\CentroCustoUnicidadeService;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CentroCustoController extends Controller
{
    public function __construct(
        private readonly CentroCustoGestorSyncService $gestorSyncService,
        private readonly CentroCustoCnpjSyncService $cnpjSyncService,
        private readonly CentroCustoUnicidadeService $unicidadeService
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function index()
    {
        return view('g.cadastros.centrocusto.index');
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
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return CentroCusto|CentroCusto[]|Collection|Model|Response
     */
    public function edit($id)
    {
        $centro = CentroCusto::findOrFail($id)->load([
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
    private function labelGestorComStatus(?User $usuario): string
    {
        if (! $usuario) {
            return '';
        }

        $nome = (string) $usuario->nome;
        if ($usuario->ativo) {
            return $nome;
        }

        return $nome.' - (-- Inativo --)';
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse|Response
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
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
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

        $listaCcs = null;
        if ($request->filled('campoCnpj')) {
            $listaCcs = (new CentroCusto)->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
            $grupoCentros = $listaCcs['centros_custos'][$request->campoCnpj] ?? collect();

            if ($grupoCentros->isNotEmpty()) {
                $resultado->whereIn('id', $grupoCentros->pluck('id')->all());
            } else {
                $resultado->whereRaw('1 = 0');
            }
        }

        $resultado = $resultado->paginate($porPagina);

        if ($listaCcs === null) {
            $listaCcs = (new CentroCusto)->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
        }

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'lista_ccs' => $listaCcs,
            ],
        ], 200);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('cadastro_centrocusto');

        $centro = CentroCusto::find($request->id);
        if (! $centro) {
            return response()->json(['msg' => 'Centro de custo não encontrado.'], 404);
        }

        $ativoAlvo = ! $centro->ativo;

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
        $resposta = CentroCustoFilial::where('ativo', $request->ativo ?? true)
            ->where('empresa_id', auth()->user()->empresa_id ?? $request->empresa_id)
            ->with('Filial')
            ->get()->map(function ($item) {
                return [
                    'id' => $item->id,
                    'razao_social' => $item->Filial->dados->razao_social,
                ];
            });

        return response()->json($resposta, 200);
    }

    public function getFiliaisCentroDeCusto(Request $request)
    {

        $resposta = CentroCustoFilial::where('ativo', true)->where('centro_custo_id', $request->centro_custo_id)
            ->where('empresa_id', auth()->user()->empresa_id ?? $request->empresa_id)
            ->with('Filial')
            ->get()->map(function ($item) {
                return [
                    'id' => $item->id,
                    'razao_social' => $item->Filial->dados->razao_social,
                ];
            });

        return response()->json($resposta, 200);
    }
}
