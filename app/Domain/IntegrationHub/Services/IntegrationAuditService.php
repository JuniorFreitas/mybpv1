<?php

namespace App\Domain\IntegrationHub\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

final class IntegrationAuditService
{
    public function __construct(
        private readonly IntegrationSanitizer $sanitizer,
    ) {}

    /**
     * Registra ação auditável (RF17) sem nenhum segredo ou dado sensível.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $action,
        int $tenantId,
        ?User $actor = null,
        ?Model $subject = null,
        array $properties = [],
    ): void {
        $safeProps = $this->sanitizer->sanitizeArray(array_merge($properties, [
            'tenant_id' => $tenantId,
            'action' => $action,
            'actor_id' => $actor?->id,
            'recorded_at_utc' => now()->utc()->toIso8601String(),
        ]));

        Log::info('integration_hub.audit', $safeProps);

        if (! config('activitylog.enabled', true)) {
            return;
        }

        try {
            $logger = activity('integration_hub')->withProperties($safeProps);
            if ($actor !== null) {
                $logger->causedBy($actor);
            }
            if ($subject !== null) {
                $logger->performedOn($subject);
            }
            $logger->log($action);
        } catch (\Throwable) {
            // Não interrompe operação de negócio caso a tabela activity_log não esteja disponível em testes parciais.
        }
    }
}
