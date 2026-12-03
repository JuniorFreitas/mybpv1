<?php

namespace App\Models\IntegrationHub;

use App\Tenant\Traits\IntegrationTenantTrait;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $execution_id
 * @property array<string, mixed> $payload
 * @property string $status
 * @property int $attempts
 * @property CarbonInterface|null $available_at
 * @property CarbonInterface|null $published_at
 * @property string|null $last_error
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationOutbox extends Model
{
    use IntegrationTenantTrait;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FAILED = 'failed';

    protected $table = 'integration_outbox';

    protected $fillable = [
        'tenant_id',
        'execution_id',
        'payload',
        'status',
        'attempts',
        'available_at',
        'published_at',
        'last_error',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'payload' => 'array',
        'attempts' => 'integer',
        'available_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected $appends = [
        'available_at_br',
        'published_at_br',
    ];

    public function execution(): BelongsTo
    {
        return $this->belongsTo(IntegrationExecution::class, 'execution_id');
    }

    public function getAvailableAtBrAttribute(): ?string
    {
        return $this->available_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getPublishedAtBrAttribute(): ?string
    {
        return $this->published_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
