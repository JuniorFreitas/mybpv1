<?php

namespace App\Domain\IntegrationHub\Services;

use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationMapping;
use App\Models\User;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Facades\DB;

final class ImportPreviewMappingService
{
    public function __construct(
        private readonly IntegrationAuditService $audit,
        private readonly IntegrationSanitizer $sanitizer,
    ) {}

    /**
     * Resolve manualmente um item de mapeamento (vincular a registro interno ou ignorar divergência — RF12).
     */
    public function resolveMapping(
        IntegrationMapping $mapping,
        string $status,
        ?int $internalId,
        ?string $notes,
        User $actor,
    ): IntegrationMapping {
        if (! in_array($status, [
            IntegrationMapping::STATUS_LINKED,
            IntegrationMapping::STATUS_IGNORED,
            IntegrationMapping::STATUS_PENDING_REVIEW,
        ], true)) {
            throw new IntegrationHubException('Status de mapeamento inválido.', 'INVALID_MAPPING_STATUS', 422);
        }

        if ($status === IntegrationMapping::STATUS_LINKED && ($internalId === null || $internalId <= 0)) {
            throw new IntegrationHubException(
                'Informe o identificador interno do colaborador para vincular o mapeamento.',
                'INTERNAL_ID_REQUIRED',
                422
            );
        }

        $safeNotes = $this->sanitizer->sanitizeMessage($notes, 500);

        $updated = DB::transaction(function () use ($mapping, $status, $internalId, $safeNotes, $actor): IntegrationMapping {
            $mapping->status = $status;
            $mapping->internal_id = $status === IntegrationMapping::STATUS_LINKED ? $internalId : null;
            $mapping->resolved_by = $actor->id;
            $mapping->resolved_at = now();
            $mapping->notes = $safeNotes;
            $mapping->save();

            IntegrationImportItem::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('tenant_id', $mapping->tenant_id)
                ->where('connection_id', $mapping->connection_id)
                ->where('resource_type', $mapping->resource_type)
                ->where('external_id', $mapping->external_id)
                ->update([
                    'mapping_status' => $mapping->status,
                    'internal_id' => $mapping->internal_id,
                ]);

            return $mapping;
        });

        $this->audit->record('mapping.resolved', $mapping->tenant_id, $actor, $updated, [
            'mapping_id' => $updated->id,
            'connection_id' => $updated->connection_id,
            'resource_type' => $updated->resource_type,
            'external_id' => $updated->external_id,
            'status' => $updated->status,
            'internal_id' => $updated->internal_id,
        ]);

        return $updated;
    }
}
