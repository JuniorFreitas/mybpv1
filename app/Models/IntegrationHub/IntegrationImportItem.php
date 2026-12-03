<?php

namespace App\Models\IntegrationHub;

use App\Tenant\Traits\IntegrationTenantTrait;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $connection_id
 * @property string $execution_id
 * @property string $batch_id
 * @property string $resource_type
 * @property string $external_id
 * @property string $source_origin
 * @property string|null $display_name
 * @property string|null $document_masked
 * @property array<string, mixed> $normalized_payload
 * @property string $mapping_status
 * @property int|null $internal_id
 * @property CarbonInterface|null $expires_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationImportItem extends Model
{
    use IntegrationTenantTrait;

    protected $table = 'integration_import_items';

    protected $fillable = [
        'tenant_id',
        'connection_id',
        'execution_id',
        'batch_id',
        'resource_type',
        'external_id',
        'source_origin',
        'display_name',
        'document_masked',
        'normalized_payload',
        'mapping_status',
        'internal_id',
        'expires_at',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'connection_id' => 'integer',
        'normalized_payload' => 'array',
        'internal_id' => 'integer',
        'expires_at' => 'datetime',
    ];

    protected $appends = [
        'expires_at_br',
        'created_at_br',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'execution_id');
    }

    public function getExpiresAtBrAttribute(): ?string
    {
        return $this->expires_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getCreatedAtBrAttribute(): ?string
    {
        return $this->created_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
