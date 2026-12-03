<?php

namespace App\Domain\IntegrationHub\Services;

use App\Domain\IntegrationHub\Contracts\OutboxPublisherInterface;
use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationExecution;
use App\Models\IntegrationHub\IntegrationFeature;
use App\Models\IntegrationHub\IntegrationOutbox;
use App\Models\User;
use App\Tenant\Scopes\IntegrationTenantScope;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ExecutionOrchestratorService
{
    public function __construct(
        private readonly OutboxPublisherInterface $publisher,
        private readonly IntegrationAuditService $audit,
        private readonly IntegrationSanitizer $sanitizer,
    ) {}

    /**
     * Solicita teste assíncrono de conexão (RF04 — retorna execução pending para 202 Accepted).
     */
    public function requestConnectionTest(IntegrationConnection $connection, ?User $actor = null): IntegrationExecution
    {
        $this->assertHubEnabled();
        $connection->loadMissing('provider');

        if (! $connection->has_credentials) {
            throw new IntegrationHubException(
                'Configure as credenciais antes de solicitar o teste de conexão.',
                'CREDENTIALS_REQUIRED',
                422
            );
        }

        if ($connection->provider === null || ! $connection->provider->supportsOperation('connection.test')) {
            throw new IntegrationHubException(
                'Este fornecedor ainda não possui interface autorizada e validada para teste de conexão (POC E0 pendente).',
                'PROVIDER_DISCOVERY_REQUIRED',
                422
            );
        }

        $execution = DB::transaction(function () use ($connection): IntegrationExecution {
            $connection->status = IntegrationConnection::STATUS_PENDING_TEST;
            $connection->last_test_status = 'pending';
            $connection->last_test_error = null;
            $connection->save();

            return $this->createExecutionWithOutbox(
                connection: $connection,
                operation: 'connection.test',
                trigger: 'test',
                idempotencyKey: sprintf('conn-%d-test-%s', $connection->id, (string) Str::uuid()),
                availableAt: now(),
            );
        });

        $this->audit->record('connection.test_requested', $connection->tenant_id, $actor, $execution, [
            'connection_id' => $connection->id,
            'execution_id' => $execution->id,
            'correlation_id' => $execution->correlation_id,
        ]);

        return $execution;
    }

    /**
     * Disparo manual de sincronização pelo operador/admin autorizado (RF06).
     */
    public function requestManualSync(
        IntegrationConnection $connection,
        string $operation,
        ?User $actor = null,
    ): IntegrationExecution {
        $this->assertHubEnabled();
        $connection->loadMissing(['provider', 'features']);

        if (! $connection->enabled) {
            throw new IntegrationHubException(
                'A conexão está desabilitada. Habilite-a antes de disparar sincronizações.',
                'CONNECTION_DISABLED',
                422
            );
        }

        if (! $connection->has_credentials) {
            throw new IntegrationHubException('Credenciais não configuradas.', 'CREDENTIALS_REQUIRED', 422);
        }

        if ($connection->provider === null || ! $connection->provider->supportsOperation($operation)) {
            throw new IntegrationHubException(
                sprintf('Operação "%s" não suportada pelo fornecedor.', $operation),
                'UNSUPPORTED_CAPABILITY',
                422
            );
        }

        $feature = $connection->features->firstWhere('operation', $operation);
        if (! $feature instanceof IntegrationFeature || ! $feature->enabled) {
            throw new IntegrationHubException(
                sprintf('A capacidade "%s" está desabilitada nesta conexão.', $operation),
                'FEATURE_DISABLED',
                422
            );
        }

        $execution = DB::transaction(function () use ($connection, $operation): IntegrationExecution {
            return $this->createExecutionWithOutbox(
                connection: $connection,
                operation: $operation,
                trigger: 'manual',
                idempotencyKey: sprintf('conn-%d-%s-manual-%s', $connection->id, $operation, (string) Str::uuid()),
                availableAt: now(),
            );
        });

        $this->audit->record('execution.manual_triggered', $connection->tenant_id, $actor, $execution, [
            'connection_id' => $connection->id,
            'operation' => $operation,
            'execution_id' => $execution->id,
        ]);

        return $execution;
    }

    /**
     * Reprocessa uma execução com falha elegível (RF14).
     * Execuções já concluídas (succeeded) jamais duplicam efeito.
     */
    public function retryExecution(IntegrationExecution $original, ?User $actor = null): IntegrationExecution
    {
        $this->assertHubEnabled();

        if ($original->status === IntegrationExecution::STATUS_SUCCEEDED) {
            throw new IntegrationHubException(
                'Execuções concluídas com sucesso não podem ser reprocessadas para evitar duplicação.',
                'EXECUTION_ALREADY_SUCCEEDED',
                409
            );
        }

        if ($original->status !== IntegrationExecution::STATUS_FAILED || ! $original->retry_eligible) {
            throw new IntegrationHubException(
                'Esta execução não é elegível para reprocessamento.',
                'RETRY_NOT_ELIGIBLE',
                422
            );
        }

        $connection = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->with(['provider', 'features'])
            ->where('id', $original->connection_id)
            ->where('tenant_id', $original->tenant_id)
            ->firstOrFail();

        if ($original->operation !== 'connection.test' && ! $connection->enabled) {
            throw new IntegrationHubException('Conexão desabilitada.', 'CONNECTION_DISABLED', 422);
        }

        $newExecution = DB::transaction(function () use ($connection, $original): IntegrationExecution {
            return $this->createExecutionWithOutbox(
                connection: $connection,
                operation: $original->operation,
                trigger: 'retry',
                idempotencyKey: sprintf('conn-%d-%s-retry-%s', $connection->id, $original->operation, (string) Str::uuid()),
                availableAt: now(),
                metadata: ['retried_from_execution_id' => $original->id],
            );
        });

        $this->audit->record('execution.retried', $original->tenant_id, $actor, $newExecution, [
            'original_execution_id' => $original->id,
            'new_execution_id' => $newExecution->id,
            'operation' => $original->operation,
        ]);

        return $newExecution;
    }

    /**
     * Consulta conexões ativas e capacidades vencidas e enfileira com jitter (RF07, §11).
     */
    public function scheduleDueFeatures(?CarbonInterface $now = null): int
    {
        if (! config('integration_hub.enabled', false)) {
            return 0;
        }

        $utcNow = ($now ?? now())->copy();
        $limit = (int) config('integration_hub.scheduling.max_per_tick', 25);
        $jitterMax = max(0, (int) config('integration_hub.scheduling.jitter_max_seconds', 90));

        $dueFeatures = IntegrationFeature::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('enabled', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', $utcNow)
            ->orderBy('next_run_at')
            ->limit($limit)
            ->get();

        $scheduled = 0;

        foreach ($dueFeatures as $feature) {
            $connection = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->with('provider')
                ->where('id', $feature->connection_id)
                ->where('tenant_id', $feature->tenant_id)
                ->first();

            if ($connection === null || ! $connection->enabled || ! $connection->has_credentials) {
                continue;
            }

            if ($connection->scheduling_suspended_until !== null && $connection->scheduling_suspended_until->isFuture()) {
                continue;
            }

            if ($connection->provider === null || ! $connection->provider->supportsOperation($feature->operation)) {
                continue;
            }

            $windowKey = sprintf(
                'conn-%d-%s-window-%s',
                $connection->id,
                $feature->operation,
                $utcNow->format('Ymd\THi\Z')
            );

            $jitterSeconds = $jitterMax > 0 ? random_int(0, $jitterMax) : 0;

            DB::transaction(function () use ($connection, $feature, $windowKey, $utcNow, $jitterSeconds, &$scheduled): void {
                $alreadyExists = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
                    ->where('tenant_id', $connection->tenant_id)
                    ->where('operation', $feature->operation)
                    ->where('idempotency_key', $windowKey)
                    ->exists();

                if (! $alreadyExists) {
                    $this->createExecutionWithOutbox(
                        connection: $connection,
                        operation: $feature->operation,
                        trigger: 'scheduled',
                        idempotencyKey: $windowKey,
                        availableAt: $utcNow->copy()->addSeconds($jitterSeconds),
                    );
                    $scheduled++;
                }

                $feature->last_run_at = $utcNow;
                $feature->next_run_at = $utcNow->copy()->addMinutes(max(15, $feature->interval_minutes));
                $feature->save();
            });
        }

        return $scheduled;
    }

    /**
     * Disparo orientado a evento de domínio após commit, sem chamada externa síncrona (RF08).
     */
    public function scheduleFromDomainEvent(
        int $tenantId,
        string $operation,
        string $direction,
        string $eventIdempotencyKey,
        array $metadata = [],
    ): ?IntegrationExecution {
        if (! config('integration_hub.enabled', false)) {
            return null;
        }

        // Eventos de escrita externos desabilitados no MVP (PRD §3 e RF08)
        if ($direction !== 'pull' && ! config('integration_hub.allow_external_write_events', false)) {
            return null;
        }

        $connections = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->with(['provider', 'features'])
            ->where('tenant_id', $tenantId)
            ->where('enabled', true)
            ->get();

        $created = null;

        foreach ($connections as $connection) {
            if (! $connection->has_credentials || $connection->provider === null) {
                continue;
            }

            if (! $connection->provider->supportsOperation($operation)) {
                continue;
            }

            $feature = $connection->features->firstWhere('operation', $operation);
            if (! $feature instanceof IntegrationFeature || ! $feature->enabled || $feature->direction !== 'pull') {
                continue;
            }

            $idemKey = sprintf('conn-%d-%s-evt-%s', $connection->id, $operation, $eventIdempotencyKey);

            $exists = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('operation', $operation)
                ->where('idempotency_key', $idemKey)
                ->exists();

            if ($exists) {
                continue;
            }

            $created = DB::transaction(function () use ($connection, $operation, $idemKey, $metadata): IntegrationExecution {
                return $this->createExecutionWithOutbox(
                    connection: $connection,
                    operation: $operation,
                    trigger: 'event',
                    idempotencyKey: $idemKey,
                    availableAt: now(),
                    metadata: $this->sanitizer->sanitizeArray($metadata),
                );
            });
        }

        return $created;
    }

    /**
     * Publica registros pendentes da tabela outbox na SQS (ou driver configurado).
     *
     * @return array{published: int, failed: int}
     */
    public function publishPendingOutbox(?int $batchSize = null): array
    {
        $limit = $batchSize ?? (int) config('integration_hub.execution.outbox_batch_size', 50);
        $now = now();

        $rows = IntegrationOutbox::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('status', IntegrationOutbox::STATUS_PENDING)
            ->where('available_at', '<=', $now)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $published = 0;
        $failed = 0;

        foreach ($rows as $row) {
            try {
                $this->publisher->publish($row->payload);
                $row->status = IntegrationOutbox::STATUS_PUBLISHED;
                $row->attempts = $row->attempts + 1;
                $row->published_at = now();
                $row->last_error = null;
                $row->save();
                $published++;
            } catch (\Throwable $e) {
                $row->attempts = $row->attempts + 1;
                $row->last_error = $this->sanitizer->sanitizeMessage($e->getMessage());
                if ($row->attempts >= 5) {
                    $row->status = IntegrationOutbox::STATUS_FAILED;
                } else {
                    $row->available_at = now()->addSeconds(min(300, 15 * $row->attempts));
                }
                $row->save();
                $failed++;
            }
        }

        return ['published' => $published, 'failed' => $failed];
    }

    /**
     * Cria execução + mensagem outbox na mesma transação (payload v1 sem credenciais ou PII).
     *
     * @param  array<string, mixed>  $metadata
     */
    private function createExecutionWithOutbox(
        IntegrationConnection $connection,
        string $operation,
        string $trigger,
        string $idempotencyKey,
        CarbonInterface $availableAt,
        array $metadata = [],
    ): IntegrationExecution {
        $executionId = (string) Str::uuid();
        $correlationId = (string) Str::uuid();
        $providerCode = $connection->provider !== null ? $connection->provider->code : 'unknown';

        $execution = new IntegrationExecution([
            'id' => $executionId,
            'tenant_id' => $connection->tenant_id,
            'connection_id' => $connection->id,
            'provider_code' => $providerCode,
            'operation' => $operation,
            'trigger' => $trigger,
            'status' => IntegrationExecution::STATUS_PENDING,
            'config_version' => $connection->config_version,
            'idempotency_key' => $idempotencyKey,
            'attempt' => 0,
            'max_attempts' => (int) config('integration_hub.execution.max_attempts', 5),
            'correlation_id' => $correlationId,
            'metadata' => $metadata,
        ]);
        $execution->save();

        // Contrato SQS v1 (PRD §9): zero credenciais, zero PII, zero URL arbitrária.
        $payload = [
            'schema_version' => 1,
            'execution_id' => $executionId,
            'tenant_id' => $connection->tenant_id,
            'connection_id' => $connection->id,
            'config_version' => $connection->config_version,
            'provider' => $providerCode,
            'operation' => $operation,
            'trigger' => $trigger,
            'idempotency_key' => $idempotencyKey,
            'correlation_id' => $correlationId,
        ];

        $outbox = new IntegrationOutbox([
            'tenant_id' => $connection->tenant_id,
            'execution_id' => $executionId,
            'payload' => $payload,
            'status' => IntegrationOutbox::STATUS_PENDING,
            'attempts' => 0,
            'available_at' => $availableAt,
        ]);
        $outbox->save();

        return $execution;
    }

    private function assertHubEnabled(): void
    {
        if (! config('integration_hub.enabled', false)) {
            throw new IntegrationHubException(
                'O módulo Hub de Integrações está desabilitado nesta instância (feature flag off).',
                'INTEGRATION_HUB_DISABLED',
                503
            );
        }
    }
}
