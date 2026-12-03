<?php

namespace App\Domain\IntegrationHub\Services;

use App\Models\IntegrationHub\IntegrationExecution;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationOutbox;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reconciliador operacional (PRD §11 e §12):
 * - Detecta execuções com lease expirada (recupera para retrying + outbox ou marca failed terminal).
 * - Aplica retenção LGPD na prévia (7 dias) e no histórico (90 dias).
 */
final class IntegrationReconcilerService
{
    /**
     * @return array{requeued: int, failed: int, purged_preview: int, purged_history: int}
     */
    public function reconcile(?Carbon $now = null): array
    {
        $utcNow = ($now ?? now())->copy();

        $requeued = 0;
        $failed = 0;

        $expired = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('status', IntegrationExecution::STATUS_RUNNING)
            ->whereNotNull('lease_until')
            ->where('lease_until', '<', $utcNow)
            ->limit(100)
            ->get();

        foreach ($expired as $execution) {
            DB::transaction(function () use ($execution, $utcNow, &$requeued, &$failed): void {
                $locked = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
                    ->where('id', $execution->id)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null
                    || $locked->status !== IntegrationExecution::STATUS_RUNNING
                    || $locked->lease_until === null
                    || $locked->lease_until->isFuture()) {
                    return;
                }

                if ($locked->attempt < $locked->max_attempts) {
                    $locked->status = IntegrationExecution::STATUS_RETRYING;
                    $locked->lease_until = null;
                    $locked->fencing_token = null;
                    $locked->error_code = 'LEASE_EXPIRED_REQUEUED';
                    $locked->error_category = 'transient';
                    $locked->error_message = 'Lease expirada; execução reenfileirada automaticamente.';
                    $locked->retry_eligible = true;
                    $locked->save();

                    $outbox = new IntegrationOutbox([
                        'tenant_id' => $locked->tenant_id,
                        'execution_id' => $locked->id,
                        'payload' => [
                            'schema_version' => 1,
                            'execution_id' => $locked->id,
                            'tenant_id' => $locked->tenant_id,
                            'connection_id' => $locked->connection_id,
                            'config_version' => $locked->config_version,
                            'provider' => $locked->provider_code,
                            'operation' => $locked->operation,
                            'trigger' => $locked->trigger,
                            'idempotency_key' => $locked->idempotency_key,
                            'correlation_id' => $locked->correlation_id,
                        ],
                        'status' => IntegrationOutbox::STATUS_PENDING,
                        'attempts' => 0,
                        'available_at' => $utcNow,
                    ]);
                    $outbox->save();
                    $requeued++;
                } else {
                    $locked->status = IntegrationExecution::STATUS_FAILED;
                    $locked->finished_at = $utcNow;
                    $locked->lease_until = null;
                    $locked->fencing_token = null;
                    $locked->error_code = 'LEASE_EXPIRED_EXHAUSTED';
                    $locked->error_category = 'transient';
                    $locked->error_message = 'Execução expirou após atingir o limite máximo de tentativas.';
                    $locked->retry_eligible = true;
                    $locked->save();
                    $failed++;
                }
            });
        }

        $purgedPreview = IntegrationImportItem::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->where('expires_at', '<', $utcNow)
            ->delete();

        $historyDays = max(7, (int) config('integration_hub.retention.history_days', 90));
        $cutoff = $utcNow->copy()->subDays($historyDays);

        $purgedHistory = IntegrationExecution::query()->withoutGlobalScope(IntegrationTenantScope::class)
            ->whereIn('status', IntegrationExecution::TERMINAL_STATUSES)
            ->where('created_at', '<', $cutoff)
            ->delete();

        return [
            'requeued' => $requeued,
            'failed' => $failed,
            'purged_preview' => $purgedPreview,
            'purged_history' => $purgedHistory,
        ];
    }
}
