<?php

namespace App\Http\Controllers;

use App\Application\Treinamento\DTOs\SalvarPadraoTreinamentoInput;
use App\Application\Treinamento\UseCases\AtualizarPadraoTreinamentoUseCase;
use App\Application\Treinamento\UseCases\CriarPadraoTreinamentoUseCase;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoInvalidoException;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoNaoEncontradoException;
use App\Domain\Treinamento\Services\FormatadorLotacaoLabel;
use App\Models\Cliente;
use App\Models\ClienteFilial;
use App\Models\PadraoTreinamento;
use App\Models\Vencimento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PadraoTreinamentoController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CriarPadraoTreinamentoUseCase $criarPadraoUseCase,
        private readonly AtualizarPadraoTreinamentoUseCase $atualizarPadraoUseCase,
    ) {}

    public function index()
    {
        return view('g.cadastros.padroestreinamento.index');
    }

    /**
     * Lista padrões da empresa (cadastro de treinamento indústria / combos).
     */
    public function listar(Request $request): JsonResponse
    {
        $empresaId = $this->tenantContext->tenantIdAtual()->valor();
        $apenasAtivos = ! $request->boolean('com_inativos');

        $query = PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->orderBy('nome');
        if ($apenasAtivos) {
            $query->ativos();
        }

        return response()->json($query->get(['id', 'nome', 'slug', 'ativo']));
    }

    /**
     * Padrões ativos da empresa (selects de admissão/carteira).
     * Query: is_matriz=1 e/ou cliente_filial_id=
     */
    public function habilitadosEmpresa(Request $request): JsonResponse
    {
        $empresaId = $this->tenantContext->tenantIdAtual()->valor();
        $query = PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->ativos()
            ->orderBy('nome');

        if ($request->boolean('is_matriz')) {
            $query->paraLotacao(true);
        } elseif ($request->filled('cliente_filial_id')) {
            $query->paraLotacao(false, (int) $request->input('cliente_filial_id'));
        }

        $padroes = $query->get(['id', 'nome', 'slug', 'tem_carteira', 'tem_etiqueta_bloqueio']);

        return response()->json($padroes);
    }

    /**
     * Opções do formulário de padrão: lotações (Nome - CNPJ) e treinamentos da empresa.
     */
    public function opcoesFormulario(): JsonResponse
    {
        $empresaId = $this->tenantContext->tenantIdAtual()->valor();

        $empresa = Cliente::query()
            ->where('id', $empresaId)
            ->first(['id', 'cnpj', 'nome_fantasia', 'razao_social', 'apelido']);

        $lotacoes = [];
        if ($empresa) {
            $nomeMatriz = $empresa->nome_fantasia ?: $empresa->razao_social ?: $empresa->apelido ?: 'Empresa';
            $cnpjMatriz = (string) ($empresa->cnpj ?? '');
            $lotacoes[] = [
                'key' => 'matriz',
                'label' => FormatadorLotacaoLabel::formatar((string) $nomeMatriz, $cnpjMatriz),
                'meta' => 'Matriz',
                'is_matriz' => true,
                'cliente_filial_id' => null,
                'cnpj' => $cnpjMatriz,
                'nome' => $nomeMatriz,
            ];
        }

        $filiais = ClienteFilial::query()
            ->where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->orderBy('id')
            ->get(['id', 'dados']);

        foreach ($filiais as $filial) {
            $dados = is_array($filial->dados) ? $filial->dados : (array) $filial->dados;
            $nome = $dados['nome_fantasia']
                ?? $dados['nome_fntasia']
                ?? $dados['razao_social']
                ?? ('Filial #'.$filial->id);
            $cnpj = (string) ($dados['cnpj'] ?? '');
            $lotacoes[] = [
                'key' => 'f:'.$filial->id,
                'label' => FormatadorLotacaoLabel::formatar((string) $nome, $cnpj),
                'meta' => 'Filial',
                'is_matriz' => false,
                'cliente_filial_id' => (int) $filial->id,
                'cnpj' => $cnpj,
                'nome' => $nome,
            ];
        }

        $vencimentos = Vencimento::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->whereNotNull('label')
            ->where('label', '!=', '')
            ->orderBy('label')
            ->get(['id', 'label', 'ativo'])
            ->map(fn (Vencimento $v) => [
                'id' => (int) $v->id,
                'label' => $v->label.($v->ativo ? '' : ' (inativo)'),
                'ativo' => (bool) $v->ativo,
            ])
            ->values();

        return response()->json([
            'lotacoes' => $lotacoes,
            'vencimentos' => $vencimentos,
        ]);
    }

    public function atualizar(Request $request): JsonResponse
    {
        $empresaId = $this->tenantContext->tenantIdAtual()->valor();

        $query = PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $empresaId)
            ->with([
                'CarteiraTreinamento:id,nome,slug,empresa_id',
                'EtiquetaBloqueio:id,nome,slug,empresa_id',
                'Lotacoes.ClienteFilial:id,empresa_id,dados',
                'Vencimentos:id,label,empresa_id',
            ])
            ->orderBy('nome');

        if ($request->filled('campoBusca')) {
            $busca = trim((string) $request->input('campoBusca'));
            $query->where(function ($q) use ($busca) {
                $q->where('nome', 'like', "%{$busca}%")
                    ->orWhere('slug', 'like', "%{$busca}%");
                if (ctype_digit($busca)) {
                    $q->orWhere('id', (int) $busca);
                }
            });
        }

        if ($request->filled('campoStatus')) {
            $query->where('ativo', filter_var($request->input('campoStatus'), FILTER_VALIDATE_BOOLEAN));
        }

        $resultado = $query->paginate((int) $request->input('per_page', 50));

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => ['items' => $resultado->items()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $validated = $this->validarFormato($request);

        try {
            $this->criarPadraoUseCase->executar($tenantId, SalvarPadraoTreinamentoInput::fromArray($validated));
        } catch (PadraoTreinamentoInvalidoException $e) {
            throw ValidationException::withMessages([$e->campo => $e->getMessage()]);
        }

        return response()->json([], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $validated = $this->validarFormato($request);

        try {
            $this->atualizarPadraoUseCase->executar($tenantId, $id, SalvarPadraoTreinamentoInput::fromArray($validated));
        } catch (PadraoTreinamentoNaoEncontradoException) {
            abort(404);
        } catch (PadraoTreinamentoInvalidoException $e) {
            throw ValidationException::withMessages([$e->campo => $e->getMessage()]);
        }

        return response()->json([], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function validarFormato(Request $request): array
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'ativo' => 'boolean',
            'tem_carteira' => 'boolean',
            'carteira_treinamento_id' => 'nullable|integer|min:1',
            'tem_etiqueta_bloqueio' => 'boolean',
            'etiqueta_bloqueio_id' => 'nullable|integer|min:1',
            'lotacoes' => 'required|array|min:1',
            'vencimento_ids' => 'nullable|array',
            'vencimento_ids.*' => 'integer|min:1',
        ]);

        $validated['ativo'] = $request->boolean('ativo', true);
        $validated['tem_carteira'] = $request->boolean('tem_carteira');
        $validated['tem_etiqueta_bloqueio'] = $request->boolean('tem_etiqueta_bloqueio');

        return $validated;
    }
}
