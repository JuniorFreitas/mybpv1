<?php

namespace App\Domain\IntegrationHub\Services;

use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationExecution;
use App\Models\IntegrationHub\IntegrationFeature;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationMapping;
use App\Models\IntegrationHub\IntegrationSyncState;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Protocolo de execução entre Worker Go (Lambda) e MyBP:
 * claim (lease + fencing), batches (deduplicação + anti-race), complete (cursor) e fail.
 */
final class ExecutionWorkerProtocolService
{
    public function __construct(
        private readonly IntegrationSanitizer $sanitizer,
        private readonly IntegrationAuditService $audit,
    ) {}

    /**
     * Reivindica execução com validação de tenant, config_version, capacidade, exclusão mútua e lease atômico.
     *
     * @return array<string, mixed>
     */
    public function claim(
        string $executionId,
        string $workerId,
        int $expectedTenantId,
        int $expectedConnectionId,
        int $expectedConfigVersion,
    ): array {
        return DB::transaction(function () use ($executionId, $workerId, $expectedTenantId, $expectedConnectionId, $expectedConfigVersion): array {
            $execution = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('id', $executionId)
                ->lockForUpdate()
                ->first();

            if ($execution === null) {
                throw new IntegrationHubException('Execução não encontrada.', 'EXECUTION_NOT_FOUND', 404);
            }

            // Revalidação estrita de escopo (não confiar na fila isoladamente)
            if ($execution->tenant_id !== $expectedTenantId || $execution->connection_id !== $expectedConnectionId) {
                throw new IntegrationHubException('Escopo de tenant/conexão divergente.', 'SCOPE_MISMATCH', 403);
            }

            if ($execution->isTerminal()) {
                return [
                    'success' => true,
                    'action' => 'already_terminal',
                    'reason' => 'execution_already_'.$execution->status,
                    'execution_id' => $execution->id,
                ];
            }

            $connection = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->with('provider')
                ->where('id', $execution->connection_id)
                ->where('tenant_id', $execution->tenant_id)
                ->lockForUpdate()
                ->first();

            if ($connection === null || $connection->provider === null) {
                return $this->cancelExecution($execution, 'connection_not_found');
            }

            // Revalidação de versão de configuração (RF09, RF15)
            if ($connection->config_version !== $expectedConfigVersion || $connection->config_version !== $execution->config_version) {
                return $this->cancelExecution($execution, 'stale_config_version');
            }

            if (! $connection->has_credentials) {
                return $this->cancelExecution($execution, 'missing_credentials');
            }

            if ($execution->operation !== 'connection.test') {
                if (! $connection->enabled) {
                    return $this->cancelExecution($execution, 'connection_disabled');
                }

                $feature = IntegrationFeature::query()->withoutGlobalScope(IntegrationTenantScope::class)
                    ->where('connection_id', $connection->id)
                    ->where('tenant_id', $connection->tenant_id)
                    ->where('operation', $execution->operation)
                    ->first();

                if ($feature === null || ! $feature->enabled) {
                    return $this->cancelExecution($execution, 'feature_disabled');
                }
            }

            if (! $connection->provider->supportsOperation($execution->operation)) {
                return $this->cancelExecution($execution, 'provider_operation_not_supported');
            }

            $now = now();

            // Se a própria execução já está running com lease vigente, rejeita corrida
            if ($execution->status === IntegrationExecution::STATUS_RUNNING
                && $execution->lease_until !== null
                && $execution->lease_until->isFuture()) {
                throw new IntegrationHubException(
                    'Execução já possui lease ativo em outro worker.',
                    'EXECUTION_LEASE_ACTIVE',
                    409,
                    ['retry_after_seconds' => max(5, (int) $now->diffInSeconds($execution->lease_until, false))]
                );
            }

            // Exclusão mútua por conexão (PRD §11)
            $otherActive = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('connection_id', $connection->id)
                ->where('id', '!=', $execution->id)
                ->where('status', IntegrationExecution::STATUS_RUNNING)
                ->where('lease_until', '>', $now)
                ->exists();

            if ($otherActive) {
                throw new IntegrationHubException(
                    'Já existe outra execução em andamento para esta conexão.',
                    'CONNECTION_BUSY',
                    409,
                    ['retry_after_seconds' => 15]
                );
            }

            $leaseSeconds = (int) config('integration_hub.execution.lease_seconds', 90);
            $fencingToken = (string) Str::uuid();
            $leaseUntil = $now->copy()->addSeconds($leaseSeconds);

            $execution->status = IntegrationExecution::STATUS_RUNNING;
            $execution->attempt = $execution->attempt + 1;
            $execution->fencing_token = $fencingToken;
            $execution->lease_until = $leaseUntil;
            $execution->started_at = $execution->started_at ?? $now;
            $execution->metadata = array_merge($execution->metadata ?? [], [
                'last_worker_id' => $this->sanitizer->sanitizeMessage($workerId, 120),
            ]);
            $execution->save();

            $syncState = IntegrationSyncState::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('tenant_id', $connection->tenant_id)
                ->where('connection_id', $connection->id)
                ->where('operation', $execution->operation)
                ->first();

            return [
                'success' => true,
                'action' => 'proceed',
                'reason' => null,
                'execution_id' => $execution->id,
                'fencing_token' => $fencingToken,
                'lease_until' => $leaseUntil->copy()->utc()->toIso8601String(),
                'provider' => $connection->provider->code,
                'operation' => $execution->operation,
                'credential_ref' => $connection->credential_ref,
                'allowed_hosts' => $connection->provider->allowed_hosts ?? [],
                'cursor' => $syncState?->cursor,
                'settings' => $connection->settings ?? [],
            ];
        });
    }

    /**
     * Persiste lote normalizado com verificação de fencing_token, lease, corrida de desativação e deduplicação.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function applyBatch(
        string $executionId,
        string $fencingToken,
        string $batchId,
        array $items,
        ?string $checkpointCursor = null,
    ): array {
        $result = DB::transaction(function () use ($executionId, $fencingToken, $batchId, $items, $checkpointCursor): array {
            [$execution, $connection] = $this->lockActiveExecution($executionId, $fencingToken);

            // Controle de desativação em corrida antes de persistir (RF15 / T17)
            if ($execution->operation !== 'connection.test') {
                if (! $connection->enabled || $connection->config_version !== $execution->config_version) {
                    $this->cancelExecution($execution, 'deactivated_mid_execution');

                    return ['_cancelled_mid_execution' => true];
                }
            }

            $now = now();
            $previewDays = max(1, (int) config('integration_hub.retention.preview_days', 7));
            $expiresAt = $now->copy()->addDays($previewDays);

            $received = count($items);
            $created = 0;
            $updated = 0;
            $deduplicated = 0;

            foreach ($items as $item) {
                $resourceType = (string) ($item['resource_type'] ?? 'employee');
                $externalId = trim((string) ($item['external_id'] ?? ''));
                $sourceOrigin = trim((string) ($item['source_origin'] ?? $execution->provider_code));
                $displayName = isset($item['display_name']) ? $this->sanitizer->sanitizeMessage((string) $item['display_name'], 191) : null;
                $docMasked = isset($item['document_masked']) ? $this->sanitizer->maskCpf((string) $item['document_masked']) : null;
                $normalizedPayload = $this->sanitizer->sanitizeArray(is_array($item['payload'] ?? null) ? $item['payload'] : []);

                if ($externalId === '') {
                    continue;
                }

                // Deduplicação idempotente de lote (falha após gravar e antes do ACK - T13)
                $existingItem = IntegrationImportItem::query()->withoutGlobalScope(IntegrationTenantScope::class)
                    ->where('execution_id', $execution->id)
                    ->where('batch_id', $batchId)
                    ->where('external_id', $externalId)
                    ->first();

                if ($existingItem !== null) {
                    $deduplicated++;

                    continue;
                }

                $externalHash = hash('sha256', json_encode($normalizedPayload, JSON_THROW_ON_ERROR));

                $mapping = IntegrationMapping::query()->withoutGlobalScope(IntegrationTenantScope::class)
                    ->where('tenant_id', $execution->tenant_id)
                    ->where('connection_id', $execution->connection_id)
                    ->where('resource_type', $resourceType)
                    ->where('external_id', $externalId)
                    ->first();

                $mappingStatus = IntegrationMapping::STATUS_PENDING_REVIEW;
                $internalId = null;

                if ($mapping === null) {
                    $mapping = new IntegrationMapping([
                        'tenant_id' => $execution->tenant_id,
                        'connection_id' => $execution->connection_id,
                        'resource_type' => $resourceType,
                        'external_id' => $externalId,
                        'status' => IntegrationMapping::STATUS_PENDING_REVIEW,
                        'external_hash' => $externalHash,
                    ]);
                    $mapping->save();
                    $created++;
                } else {
                    $mappingStatus = $mapping->status;
                    $internalId = $mapping->internal_id;

                    if ($mapping->external_hash !== $externalHash) {
                        $mapping->external_hash = $externalHash;
                        // Divergência em registro já vinculado fica marcada para decisão humana (RF12)
                        if ($mapping->status === IntegrationMapping::STATUS_LINKED) {
                            $mapping->status = IntegrationMapping::STATUS_CONFLICT;
                            $mappingStatus = IntegrationMapping::STATUS_CONFLICT;
                        }
                        $mapping->save();
                        $updated++;
                    }
                }

                $importItem = new IntegrationImportItem([
                    'tenant_id' => $execution->tenant_id,
                    'connection_id' => $execution->connection_id,
                    'execution_id' => $execution->id,
                    'batch_id' => $batchId,
                    'resource_type' => $resourceType,
                    'external_id' => $externalId,
                    'source_origin' => $sourceOrigin,
                    'display_name' => $displayName,
                    'document_masked' => $docMasked,
                    'normalized_payload' => $normalizedPayload,
                    'mapping_status' => $mappingStatus,
                    'internal_id' => $internalId,
                    'expires_at' => $expiresAt,
                ]);
                $importItem->save();
            }

            // Renova lease durante streaming de lotes válidos
            $leaseSeconds = (int) config('integration_hub.execution.lease_seconds', 90);
            $execution->lease_until = $now->copy()->addSeconds($leaseSeconds);
            $execution->items_received = $execution->items_received + ($received - $deduplicated);
            $execution->items_created = $execution->items_created + $created;
            $execution->items_updated = $execution->items_updated + $updated;
            $execution->save();

            // Avança checkpoint apenas após confirmação durável dos dados na mesma transação (PRD §11 / T12)
            if ($checkpointCursor !== null && $checkpointCursor !== '') {
                $this->upsertSyncState($execution, $checkpointCursor, false);
            }

            return [
                'success' => true,
                'execution_id' => $execution->id,
                'batch_id' => $batchId,
                'received' => $received,
                'created' => $created,
                'updated' => $updated,
                'deduplicated' => $deduplicated,
            ];
        });

        if (($result['_cancelled_mid_execution'] ?? false) === true) {
            throw new IntegrationHubException(
                'Conexão foi desativada ou alterada durante a execução. Persistência cancelada.',
                'CONNECTION_DEACTIVATED_MID_EXECUTION',
                409
            );
        }

        return $result;
    }

    /**
     * Finaliza execução com sucesso, atualiza estado da conexão e confirma cursor.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    public function complete(
        string $executionId,
        string $fencingToken,
        ?string $nextCursor = null,
        bool $hasMore = false,
        array $summary = [],
    ): array {
        return DB::transaction(function () use ($executionId, $fencingToken, $nextCursor, $hasMore, $summary): array {
            [$execution, $connection] = $this->lockActiveExecution($executionId, $fencingToken);
            $now = now();

            $execution->status = IntegrationExecution::STATUS_SUCCEEDED;
            $execution->finished_at = $now;
            $execution->lease_until = null;
            $execution->error_code = null;
            $execution->error_category = null;
            $execution->error_message = null;
            $execution->retry_eligible = false;
            $execution->metadata = array_merge(
                $execution->metadata ?? [],
                ['has_more' => $hasMore],
                $this->sanitizer->sanitizeArray($summary)
            );
            $execution->save();

            if ($execution->operation === 'connection.test') {
                // PRD §7: teste bem-sucedido marca "connected", mas NÃO ativa automaticamente.
                $connection->last_test_at = $now;
                $connection->last_test_status = 'succeeded';
                $connection->last_test_error = null;
                $connection->scheduling_suspended_until = null;
                $connection->status = IntegrationConnection::STATUS_CONNECTED;
                $connection->save();
            } else {
                $connection->last_success_at = $now;
                $connection->save();

                if ($nextCursor !== null && $nextCursor !== '') {
                    $this->upsertSyncState($execution, $nextCursor, true);
                } else {
                    $this->upsertSyncState($execution, null, true);
                }
            }

            return [
                'success' => true,
                'execution_id' => $execution->id,
                'status' => $execution->status,
            ];
        });
    }

    /**
     * Registra falha sanitizada, categoria e decide retry ou suspensão de agendamento.
     *
     * @return array<string, mixed>
     */
    public function fail(
        string $executionId,
        string $fencingToken,
        string $errorCode,
        string $errorCategory,
        string $errorMessage,
        bool $retryEligible,
        ?int $retryAfterSeconds = null,
        ?string $checkpointCursor = null,
    ): array {
        return DB::transaction(function () use (
            $executionId,
            $fencingToken,
            $errorCode,
            $errorCategory,
            $errorMessage,
            $retryEligible,
            $retryAfterSeconds,
            $checkpointCursor
        ): array {
            [$execution, $connection] = $this->lockActiveExecution($executionId, $fencingToken);
            $now = now();
            $safeMessage = $this->sanitizer->sanitizeMessage($errorMessage) ?? 'Falha na integração.';

            if ($checkpointCursor !== null && $checkpointCursor !== '') {
                $this->upsertSyncState($execution, $checkpointCursor, false);
            }

            $canRetryNow = $retryEligible
                && in_array($errorCategory, ['transient', 'rate_limit'], true)
                && $execution->attempt < $execution->max_attempts;

            $execution->status = $canRetryNow
                ? IntegrationExecution::STATUS_RETRYING
                : IntegrationExecution::STATUS_FAILED;
            $execution->finished_at = $canRetryNow ? null : $now;
            $execution->lease_until = null;
            $execution->error_code = substr($errorCode, 0, 80);
            $execution->error_category = substr($errorCategory, 0, 40);
            $execution->error_message = $safeMessage;
            $execution->retry_eligible = $retryEligible && ! in_array($errorCategory, ['permanent', 'ssrf_blocked'], true);
            $execution->retry_after_at = $retryAfterSeconds !== null ? $now->copy()->addSeconds($retryAfterSeconds) : null;
            $execution->save();

            // Regras de estado da conexão por categoria (PRD §7 e §11)
            if ($errorCategory === 'auth') {
                $connection->status = IntegrationConnection::STATUS_AUTH_FAILED;
                $connection->scheduling_suspended_until = $now->copy()->addYears(10);
                if ($execution->operation === 'connection.test') {
                    $connection->last_test_at = $now;
                    $connection->last_test_status = 'failed';
                    $connection->last_test_error = $safeMessage;
                }
                $connection->save();
            } elseif ($errorCategory === 'mfa_required') {
                $connection->status = IntegrationConnection::STATUS_ATTENTION_REQUIRED;
                $connection->scheduling_suspended_until = $now->copy()->addYears(10);
                if ($execution->operation === 'connection.test') {
                    $connection->last_test_at = $now;
                    $connection->last_test_status = 'failed';
                    $connection->last_test_error = $safeMessage;
                }
                $connection->save();
            } elseif ($execution->operation === 'connection.test') {
                $connection->last_test_at = $now;
                $connection->last_test_status = 'failed';
                $connection->last_test_error = $safeMessage;
                $connection->status = IntegrationConnection::STATUS_ATTENTION_REQUIRED;
                $connection->save();
            }

            return [
                'success' => true,
                'execution_id' => $execution->id,
                'status' => $execution->status,
                'will_retry' => $canRetryNow,
                'retry_after_at' => $execution->retry_after_at?->copy()->utc()->toIso8601String(),
            ];
        });
    }

    /**
     * @return array{0: IntegrationExecution, 1: IntegrationConnection}
     */
    private function lockActiveExecution(string $executionId, string $fencingToken): array
    {
        $execution = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('id', $executionId)
            ->lockForUpdate()
            ->first();

        if ($execution === null) {
            throw new IntegrationHubException('Execução não encontrada.', 'EXECUTION_NOT_FOUND', 404);
        }

        if ($execution->status !== IntegrationExecution::STATUS_RUNNING) {
            throw new IntegrationHubException(
                'Execução não está em andamento.',
                'EXECUTION_NOT_RUNNING',
                409
            );
        }

        if (! is_string($execution->fencing_token) || ! hash_equals($execution->fencing_token, $fencingToken)) {
            throw new IntegrationHubException(
                'Fencing token inválido ou revogado por outro worker.',
                'INVALID_FENCING_TOKEN',
                409
            );
        }

        if ($execution->lease_until === null || $execution->lease_until->isPast()) {
            throw new IntegrationHubException(
                'Lease expirada. O worker não pode mais gravar dados nesta execução.',
                'LEASE_EXPIRED',
                409
            );
        }

        $connection = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('id', $execution->connection_id)
            ->where('tenant_id', $execution->tenant_id)
            ->lockForUpdate()
            ->firstOrFail();

        return [$execution, $connection];
    }

    /**
     * @return array<string, mixed>
     */
    private function cancelExecution(IntegrationExecution $execution, string $reason): array
    {
        $execution->status = IntegrationExecution::STATUS_CANCELLED;
        $execution->finished_at = now();
        $execution->lease_until = null;
        $execution->error_code = strtoupper($reason);
        $execution->error_category = 'cancelled';
        $execution->error_message = 'Execução cancelada: '.$reason;
        $execution->retry_eligible = false;
        $execution->save();

        $this->audit->record('execution.cancelled', $execution->tenant_id, null, $execution, [
            'execution_id' => $execution->id,
            'reason' => $reason,
        ]);

        return [
            'success' => true,
            'action' => 'cancel',
            'reason' => $reason,
            'execution_id' => $execution->id,
        ];
    }

    private function upsertSyncState(IntegrationExecution $execution, ?string $cursor, bool $markSuccess): void
    {
        $state = IntegrationSyncState::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->firstOrNew([
                'tenant_id' => $execution->tenant_id,
                'connection_id' => $execution->connection_id,
                'operation' => $execution->operation,
            ]);

        if ($cursor !== null) {
            $state->cursor = $cursor;
        }
        if ($markSuccess) {
            $state->last_success_at = now();
            $state->last_execution_id = $execution->id;
        }
        $state->save();
    }
}
