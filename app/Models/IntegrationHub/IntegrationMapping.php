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
 * @property string $resource_type
 * @property string $external_id
 * @property int|null $internal_id
 * @property string $status
 * @property string|null $external_hash
 * @property int|null $resolved_by
 * @property CarbonInterface|null $resolved_at
 * @property string|null $notes
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationMapping extends Model
{
    use IntegrationTenantTrait;

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_LINKED = 'linked';

    public const STATUS_CONFLICT = 'conflict';

    public const STATUS_IGNORED = 'ignored';

    protected $table = 'integration_mappings';

    protected $fillable = [
        'tenant_id',
        'connection_id',
        'resource_type',
        'external_id',
        'internal_id',
        'status',
        'external_hash',
        'resolved_by',
        'resolved_at',
        'notes',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'connection_id' => 'integer',
        'internal_id' => 'integer',
        'resolved_by' => 'integer',
        'resolved_at' => 'datetime',
    ];

    protected $appends = [
        'resolved_at_br',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    public function getResolvedAtBrAttribute(): ?string
    {
        return $this->resolved_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
