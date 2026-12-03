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
 * @property string $operation
 * @property string|null $cursor
 * @property CarbonInterface|null $last_success_at
 * @property string|null $last_execution_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationSyncState extends Model
{
    use IntegrationTenantTrait;

    protected $table = 'integration_sync_states';

    protected $fillable = [
        'tenant_id',
        'connection_id',
        'operation',
        'cursor',
        'last_success_at',
        'last_execution_id',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'connection_id' => 'integer',
        'last_success_at' => 'datetime',
    ];

    protected $appends = [
        'last_success_at_br',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    public function getLastSuccessAtBrAttribute(): ?string
    {
        return $this->last_success_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
