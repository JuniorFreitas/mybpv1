<?php

namespace App\Http\Controllers;

use App\Application\Identidade\DTOs\SalvarPapelInput;
use App\Application\Identidade\UseCases\AlternarStatusPapelUseCase;
use App\Application\Identidade\UseCases\AtualizarPapelUseCase;
use App\Application\Identidade\UseCases\CriarPapelUseCase;
use App\Application\Identidade\UseCases\ExcluirPapelUseCase;
use App\Application\Identidade\UseCases\ResolverHabilidadesPapelUseCase;
use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Exceptions\PapelMasterProtegidoException;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Http\Requests\Admin\StorePapelRequest;
use App\Http\Requests\Admin\UpdatePapelRequest;
use App\Models\Papel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class PapeisController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CriarPapelUseCase $criarPapelUseCase,
        private readonly AtualizarPapelUseCase $atualizarPapelUseCase,
        private readonly AlternarStatusPapelUseCase $alternarStatusPapelUseCase,
        private readonly ExcluirPapelUseCase $excluirPapelUseCase,
        private readonly ResolverHabilidadesPapelUseCase $resolverHabilidadesUseCase,
        private readonly PapelRepository $papelRepository,
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {

        return view('g.configuracoes.papeis.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //        $listaDeHabilidades = Habilidade::orderBy('nome', 'asc')->get()->map(function ($habilidade) {
        //            $habilidade->acesso = true;
        //            return $habilidade;
        //        });

        $listaDeHabilidades = Papel::whereEmpresaId(auth()->user()->empresa_id)->where('master', true)->firstOrFail()->habilidades->map(function ($habilidade) {
            $habilidade->acesso = true;

            return $habilidade;
        });

        return response()->json($listaDeHabilidades, 201);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function store(StorePapelRequest $request)
    {
        $this->authorize('configuracao_papel_insert');
        $lista = $request->input('listaDeHabilidades', []);
        $this->criarPapelUseCase->executar(
            $this->tenantContext->tenantIdAtual(),
            SalvarPapelInput::fromArray($request->validated(), is_array($lista) ? $lista : []),
        );

        return response()->json([], 201);
    }

    /**
     * Display the specified resource.
     *
     * @return JsonResponse
     */
    public function show(Papel $papel)
    {
        $this->garantirPapelDaEmpresa($papel);

        return response()->json($papel, 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return JsonResponse|Response
     */
    public function edit(Papel $papel)
    {
        $this->authorize('configuracao_papel_update');
        $this->garantirPapelDaEmpresa($papel);
        $papel->load('habilidades');

        $listaDeHabilidades = Papel::whereEmpresaId($papel->empresa_id)->where('master', true)->with('habilidades', function ($q) {
            $q->orderBy('nome');
        })->firstOrFail();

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
            'usuariosVinculados' => $usuariosVinculados,
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse|Response
     */
    public function update(UpdatePapelRequest $request, Papel $papel)
    {
        $this->authorize('configuracao_papel_update');
        $lista = $request->input('listaDeHabilidades', []);

        try {
            $this->atualizarPapelUseCase->executar(
                $this->tenantContext->tenantIdAtual(),
                (int) $papel->id,
                SalvarPapelInput::fromArray($request->validated(), is_array($lista) ? $lista : []),
            );
        } catch (PapelNaoEncontradoException|PapelMasterProtegidoException) {
            abort(404);
        }

        return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Papel $papel)
    {
        $this->authorize('configuracao_papel_delete');

        try {
            $this->excluirPapelUseCase->executar(
                $this->tenantContext->tenantIdAtual(),
                (int) $papel->id,
            );
        } catch (PapelNaoEncontradoException|PapelMasterProtegidoException) {
            abort(404);
        }
    }

    public function atualizar(Request $request)
    {
        // $this->authorize('papel');
        $tenantId = $this->tenantContext->tenantIdAtual();
        $porPagina = $request->get('porPagina');

        $resultado = Papel::whereEmpresaId($tenantId->valor())->where('master', false)->orderBy('nome');

        if ($request->has('campoBusca')) {
            $busca = $request->get('campoBusca');
            if (intval($busca) > 0) { // se encontrar um numero
                $resultado = $resultado->where('id', '=', intval($busca));
            } else {
                $resultado = $resultado->where('nome', 'like', '%'.$busca.'%');
            }
        }

        $resultado = $resultado->paginate($porPagina);

        $itensCol = collect($resultado->items());
        $ids = $itensCol->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $contagens = $this->papelRepository->contarUsuariosVinculadosPorPapel($tenantId, $ids);

        $itens = $itensCol->transform(function ($item) use ($contagens) {
            $item->usuariosVinculados = $contagens[(int) $item->id] ?? 0;

            return $item;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => ['itens' => $itens, 'empresa_id' => $tenantId->valor()],
        ]);
    }

    public function ativaDesativa(Papel $papel)
    {
        $this->authorize('configuracao_papel_update');

        try {
            $ativo = $this->alternarStatusPapelUseCase->executar(
                $this->tenantContext->tenantIdAtual(),
                (int) $papel->id,
            );
        } catch (PapelNaoEncontradoException|PapelMasterProtegidoException) {
            abort(404);
        }

        return response()->json(['ativo' => $ativo], 201);
    }

    protected function garantirPapelDaEmpresa(Papel $papel): void
    {
        $empresaAutenticada = $this->tenantContext->tenantIdAtual()->valor();
        abort_unless(
            (int) $papel->empresa_id === $empresaAutenticada && ! (bool) $papel->master,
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
        if (! is_array($lista)) {
            $lista = [];
        }

        return collect(
            $this->resolverHabilidadesUseCase->executar(
                $this->tenantContext->tenantIdAtual(),
                $lista,
            )
        );
    }
}
