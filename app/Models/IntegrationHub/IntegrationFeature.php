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
 * @property bool $enabled
 * @property string $direction
 * @property int $interval_minutes
 * @property CarbonInterface|null $next_run_at
 * @property CarbonInterface|null $last_run_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationFeature extends Model
{
    use IntegrationTenantTrait;

    protected $table = 'integration_features';

    protected $fillable = [
        'tenant_id',
        'connection_id',
        'operation',
        'enabled',
        'direction',
        'interval_minutes',
        'next_run_at',
        'last_run_at',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'connection_id' => 'integer',
        'enabled' => 'boolean',
        'interval_minutes' => 'integer',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    protected $appends = [
        'next_run_at_br',
        'last_run_at_br',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    public function getNextRunAtBrAttribute(): ?string
    {
        return $this->next_run_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getLastRunAtBrAttribute(): ?string
    {
        return $this->last_run_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
