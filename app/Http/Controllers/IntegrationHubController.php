<?php

namespace App\Http\Controllers;

use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Domain\IntegrationHub\Services\ConnectionManagementService;
use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use App\Domain\IntegrationHub\Services\ImportPreviewMappingService;
use App\Http\Requests\IntegrationHub\ConfigureFeatureRequest;
use App\Http\Requests\IntegrationHub\ResolveMappingRequest;
use App\Http\Requests\IntegrationHub\StoreCredentialsRequest;
use App\Http\Requests\IntegrationHub\TriggerSyncRequest;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationExecution;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationMapping;
use App\Models\IntegrationHub\IntegrationProvider;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IntegrationHubController extends Controller
{
    public function __construct(
        private readonly ConnectionManagementService $connectionService,
        private readonly ExecutionOrchestratorService $orchestrator,
        private readonly ImportPreviewMappingService $previewMappingService,
    ) {}

    public function indexView(Request $request): View
    {
        $this->authorizeReadOrOperate($request);

        return view('g.administracao.hub-integracoes.index', [
            'hubEnabled' => (bool) config('integration_hub.enabled', false),
            'canManage' => Gate::allows('administracao_hub_integracoes'),
            'canOperate' => Gate::allows('administracao_hub_integracoes') || Gate::allows('administracao_hub_integracoes_operar'),
            'canPlatform' => $this->isPlatformAdmin($request),
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $providers = IntegrationProvider::query()
            ->orderBy('id')
            ->get();

        $connectionsByProvider = IntegrationConnection::query()
            ->with(['features', 'syncStates'])
            ->get()
            ->keyBy('provider_id');

        $catalog = $providers->map(function (IntegrationProvider $provider) use ($connectionsByProvider): array {
            $connection = $connectionsByProvider->get($provider->id);

            return [
                'id' => $provider->id,
                'code' => $provider->code,
                'name' => $provider->name,
                'description' => $provider->description,
                'enabled' => $provider->enabled,
                'homologation_status' => $provider->homologation_status,
                'capabilities' => $provider->capabilities,
                'connection' => $connection?->toArray(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'hub_enabled' => (bool) config('integration_hub.enabled', false),
            'providers' => $catalog,
        ]);
    }

    public function ensureConnection(Request $request, string $providerCode): JsonResponse
    {
        $this->authorizeAdmin($request);

        try {
            $provider = IntegrationProvider::query()->where('code', $providerCode)->firstOrFail();
            $connection = $this->connectionService->ensureConnection(
                tenantId: (int) $request->user()->empresa_id,
                provider: $provider,
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'connection' => $connection,
            ], 200);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function showConnection(Request $request, int $connectionId): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $connection = IntegrationConnection::query()
            ->with(['provider', 'features', 'syncStates'])
            ->where('id', $connectionId)
            ->first();

        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        return response()->json([
            'success' => true,
            'connection' => $connection,
        ]);
    }

    public function storeCredentials(StoreCredentialsRequest $request, int $connectionId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $connection = IntegrationConnection::query()->where('id', $connectionId)->first();
        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        try {
            $data = $request->validated();
            $updated = $this->connectionService->storeCredentials(
                connection: $connection,
                username: (string) $data['username'],
                password: (string) $data['password'],
                settings: is_array($data['settings'] ?? null) ? $data['settings'] : [],
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'msg' => 'Credenciais armazenadas com segurança (write-only).',
                'connection' => $updated,
            ]);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function toggleConnection(Request $request, int $connectionId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $connection = IntegrationConnection::query()->where('id', $connectionId)->first();
        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        try {
            $updated = $this->connectionService->setEnabled(
                connection: $connection,
                enabled: (bool) $validated['enabled'],
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'connection' => $updated,
            ]);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function configureFeature(ConfigureFeatureRequest $request, int $connectionId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $connection = IntegrationConnection::query()->where('id', $connectionId)->first();
        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        try {
            $data = $request->validated();
            $feature = $this->connectionService->configureFeature(
                connection: $connection,
                operation: (string) $data['operation'],
                enabled: (bool) $data['enabled'],
                direction: (string) ($data['direction'] ?? 'pull'),
                intervalMinutes: (int) ($data['interval_minutes'] ?? 30),
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'feature' => $feature,
            ]);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function testConnection(Request $request, int $connectionId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $connection = IntegrationConnection::query()->where('id', $connectionId)->first();
        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        try {
            $execution = $this->orchestrator->requestConnectionTest($connection, $request->user());

            return response()->json([
                'success' => true,
                'msg' => 'Teste de conexão enfileirado para processamento assíncrono.',
                'execution_id' => $execution->id,
                'correlation_id' => $execution->correlation_id,
                'status' => $execution->status,
            ], 202);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function triggerSync(TriggerSyncRequest $request, int $connectionId): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $connection = IntegrationConnection::query()->where('id', $connectionId)->first();
        if ($connection === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Conexão não encontrada.'], 404);
        }

        try {
            $data = $request->validated();
            $execution = $this->orchestrator->requestManualSync(
                connection: $connection,
                operation: (string) $data['operation'],
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'msg' => 'Sincronização solicitada e enfileirada para execução assíncrona.',
                'execution_id' => $execution->id,
                'correlation_id' => $execution->correlation_id,
                'status' => $execution->status,
            ], 202);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function executions(Request $request): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $query = IntegrationExecution::query()->orderByDesc('created_at');

        if ($request->filled('connection_id')) {
            $query->where('connection_id', (int) $request->input('connection_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('operation')) {
            $query->where('operation', (string) $request->input('operation'));
        }

        $perPage = min(50, max(5, (int) $request->input('per_page', 15)));

        return response()->json([
            'success' => true,
            'executions' => $query->paginate($perPage),
        ]);
    }

    public function showExecution(Request $request, string $executionId): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $execution = IntegrationExecution::query()->where('id', $executionId)->first();
        if ($execution === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Execução não encontrada.'], 404);
        }

        return response()->json([
            'success' => true,
            'execution' => $execution,
        ]);
    }

    public function retryExecution(Request $request, string $executionId): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $execution = IntegrationExecution::query()->where('id', $executionId)->first();
        if ($execution === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Execução não encontrada.'], 404);
        }

        try {
            $newExecution = $this->orchestrator->retryExecution($execution, $request->user());

            return response()->json([
                'success' => true,
                'msg' => 'Reprocessamento enfileirado com sucesso.',
                'execution_id' => $newExecution->id,
                'status' => $newExecution->status,
            ], 202);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    public function previewItems(Request $request): JsonResponse
    {
        $this->authorizeReadOrOperate($request);

        $query = IntegrationImportItem::query()->orderByDesc('created_at');

        if ($request->filled('connection_id')) {
            $query->where('connection_id', (int) $request->input('connection_id'));
        }
        if ($request->filled('resource_type')) {
            $query->where('resource_type', (string) $request->input('resource_type'));
        }
        if ($request->filled('mapping_status')) {
            $query->where('mapping_status', (string) $request->input('mapping_status'));
        }

        $perPage = min(50, max(5, (int) $request->input('per_page', 20)));

        $mappings = IntegrationMapping::query()
            ->when($request->filled('connection_id'), fn ($q) => $q->where('connection_id', (int) $request->input('connection_id')))
            ->orderByDesc('updated_at')
            ->limit(200)
            ->get();

        return response()->json([
            'success' => true,
            'items' => $query->paginate($perPage),
            'mappings' => $mappings,
        ]);
    }

    public function resolveMapping(ResolveMappingRequest $request, int $mappingId): JsonResponse
    {
        $this->authorizeAdmin($request);

        $mapping = IntegrationMapping::query()->where('id', $mappingId)->first();
        if ($mapping === null) {
            return response()->json(['success' => false, 'code' => 'NOT_FOUND', 'msg' => 'Mapeamento não encontrado.'], 404);
        }

        try {
            $data = $request->validated();
            $updated = $this->previewMappingService->resolveMapping(
                mapping: $mapping,
                status: (string) $data['status'],
                internalId: isset($data['internal_id']) ? (int) $data['internal_id'] : null,
                notes: $data['notes'] ?? null,
                actor: $request->user(),
            );

            return response()->json([
                'success' => true,
                'mapping' => $updated,
            ]);
        } catch (IntegrationHubException $e) {
            return $this->errorResponse($e);
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        if (! Gate::allows('administracao_hub_integracoes')) {
            abort(403, 'Acesso negado. Permissão de administrador do Hub de Integrações necessária.');
        }
    }

    private function authorizeReadOrOperate(Request $request): void
    {
        if (! Gate::allows('administracao_hub_integracoes')
            && ! Gate::allows('administracao_hub_integracoes_operar')
            && ! $this->isPlatformAdmin($request)) {
            abort(403, 'Acesso negado ao Hub de Integrações.');
        }
    }

    private function isPlatformAdmin(Request $request): bool
    {
        $user = $request->user();

        return $user !== null
            && (int) $user->empresa_id === User::MYBP_EMPRESA_ID
            && Gate::allows('administracao_hub_integracoes_plataforma');
    }

    private function errorResponse(IntegrationHubException $e): JsonResponse
    {
        return response()->json(array_merge([
            'success' => false,
            'code' => $e->errorCode,
            'msg' => $e->getMessage(),
        ], $e->context), $e->httpStatus);
    }
}
