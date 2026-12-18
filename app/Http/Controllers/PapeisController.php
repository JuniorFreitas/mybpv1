<?php

namespace App\Http\Controllers;

use App\Models\Habilidade;
use App\Models\Papel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PapeisController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

        return view('g.configuracoes.papeis.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
//        $listaDeHabilidades = Habilidade::orderBy('nome', 'asc')->get()->map(function ($habilidade) {
//            $habilidade->acesso = true;
//            return $habilidade;
//        });

        $listaDeHabilidades = Papel::whereEmpresaId(auth()->user()->empresa_id)->where('master', true)->first()->habilidades->map(function ($habilidade) {
            $habilidade->acesso = true;
            return $habilidade;
        });;

        return response()->json($listaDeHabilidades, 201);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(\App\Http\Requests\Admin\StorePapelRequest $request)
    {
        $this->authorize('configuracao_papel_insert');
        $dados = $request->validated();
        $papel = Papel::create($dados);
        $habilidades = $this->colecaoIdsHabilidadesMarcadasComObrigatorias($request);
        $papel->habilidades()->attach($habilidades->all());

        return response()->json([], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\Papel $papel
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Papel $papel)
    {
        $this->garantirPapelDaEmpresa($papel);

        return response()->json($papel, 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\Papel $papel
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function edit(Papel $papel)
    {
        $this->authorize('configuracao_papel_update');
        $this->garantirPapelDaEmpresa($papel);
        $papel->load('habilidades');

        $listaDeHabilidades = Papel::whereEmpresaId($papel->empresa_id)->where('master', true)->with('habilidades', function ($q) {
            $q->orderBy('nome');
        })->first();

        $listaDeHabilidades->habilidades->map(function ($habilidade) {
            $habilidade->acesso = false;
            return $habilidade;
        });

        $usuariosVinculados = User::where('grupo_id', $papel->id)
            ->where('empresa_id', auth()->user()->empresa_id)
            ->select(['id', 'nome', 'login as email', 'ativo', 'ultimo_acesso'])
            ->orderBy('nome')
            ->get();

        return response()->json(['listaDeHabilidade' => $listaDeHabilidades->habilidades,
            'papel' => $papel,
            'usuariosVinculados' => $usuariosVinculados
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Papel $papel
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function update(\App\Http\Requests\Admin\UpdatePapelRequest $request, Papel $papel)
    {
        $this->authorize('configuracao_papel_update');
        $this->garantirPapelDaEmpresa($papel);
        $dados = $request->validated();
        $dados['empresa_id'] = (int) auth()->user()->empresa_id;
        $dados['master'] = false;
        $papel->update($dados);
        $habilidades = $this->colecaoIdsHabilidadesMarcadasComObrigatorias($request);
        $papel->habilidades()->sync($habilidades->all());
        return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\Papel $papel
     * @return \Illuminate\Http\Response
     */
    public function destroy(Papel $papel)
    {
        $this->authorize('configuracao_papel_delete');
        $this->garantirPapelDaEmpresa($papel);
        $papel->habilidades()->detach();
        $papel->delete();
    }

    public function atualizar(Request $request)
    {
        //$this->authorize('papel');
        $porPagina = $request->get('porPagina');
        $busca = false;

        $resultado = Papel::whereEmpresaId(auth()->user()->empresa_id)->where('master', false)->orderBy('nome');

        if ($request->has('campoBusca')) {
            $busca = $request->get('campoBusca');
            if (intval($busca) > 0) { // se encontrar um numero
                $resultado = $resultado->where('id', '=', intval($busca));
            } else {
                $resultado = $resultado->where('nome', 'like', '%' . $busca . '%');
            }
        }

        $resultado = $resultado->paginate($porPagina);

        $itens = collect($resultado->items())->transform(function ($item) {
            $item->usuariosVinculados = User::where('grupo_id', $item->id)
                ->where('empresa_id', auth()->user()->empresa_id)
                ->count();
            return $item;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => ['itens' => $itens, 'empresa_id' => auth()->user()->empresa_id]
        ]);
    }

    public function ativaDesativa(Papel $papel)
    {
        $this->authorize('configuracao_papel_update');
        $this->garantirPapelDaEmpresa($papel);
        $papel->ativo = !$papel->ativo;
        $papel->save();
        $papel->refresh();
        return response()->json(['ativo' => $papel->ativo], 201);
    }

    protected function garantirPapelDaEmpresa(Papel $papel): void
    {
        $empresaAutenticada = (int) auth()->user()->empresa_id;
        abort_unless(
            (int) $papel->empresa_id === $empresaAutenticada && !(bool) $papel->master,
            404
        );
    }

    /**
     * IDs das habilidades marcadas no payload filtradas pelo teto de habilidades
     * do papel master da empresa + permissão obrigatória "usuario_alterar-senha".
     */
    protected function colecaoIdsHabilidadesMarcadasComObrigatorias(Request $request): Collection
    {
        $lista = $request->input('listaDeHabilidades', []);
        if (!is_array($lista)) {
            $lista = [];
        }
        $ids = collect($lista)
            ->filter(function ($habilidade) {
                return ($habilidade['acesso'] ?? false) === true
                    || ($habilidade['acesso'] ?? '') == 'true';
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0);

        $papelMaster = Papel::whereEmpresaId(auth()->user()->empresa_id)
            ->where('master', true)
            ->first();

        if ($papelMaster) {
            $permitidas = $papelMaster->habilidades()->pluck('habilidades.id')->map(fn ($id) => (int) $id);
            $ids = $ids->intersect($permitidas)->values();
        } else {
            $ids = collect();
        }

        $obrigatorioId = Habilidade::query()->where('nome', 'usuario_alterar-senha')->value('id');
        if ($obrigatorioId) {
            $ids = $ids->push((int) $obrigatorioId)->unique()->values();
        }

        return $ids;
    }

}
