<?php

namespace App\Models\IntegrationHub;

use App\Tenant\Traits\IntegrationTenantTrait;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property int $tenant_id
 * @property int $connection_id
 * @property string $provider_code
 * @property string $operation
 * @property string $trigger
 * @property string $status
 * @property int $config_version
 * @property string $idempotency_key
 * @property int $attempt
 * @property int $max_attempts
 * @property string $correlation_id
 * @property string|null $fencing_token
 * @property CarbonInterface|null $lease_until
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $finished_at
 * @property int $items_received
 * @property int $items_created
 * @property int $items_updated
 * @property int $items_failed
 * @property string|null $error_code
 * @property string|null $error_category
 * @property string|null $error_message
 * @property bool $retry_eligible
 * @property CarbonInterface|null $retry_after_at
 * @property array<string, mixed>|null $metadata
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class IntegrationExecution extends Model
{
    use IntegrationTenantTrait;

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_RETRYING = 'retrying';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TERMINAL_STATUSES = [
        self::STATUS_SUCCEEDED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    protected $table = 'integration_executions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tenant_id',
        'connection_id',
        'provider_code',
        'operation',
        'trigger',
        'status',
        'config_version',
        'idempotency_key',
        'attempt',
        'max_attempts',
        'correlation_id',
        'fencing_token',
        'lease_until',
        'started_at',
        'finished_at',
        'items_received',
        'items_created',
        'items_updated',
        'items_failed',
        'error_code',
        'error_category',
        'error_message',
        'retry_eligible',
        'retry_after_at',
        'metadata',
    ];

    protected $hidden = [
        'fencing_token',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'connection_id' => 'integer',
        'config_version' => 'integer',
        'attempt' => 'integer',
        'max_attempts' => 'integer',
        'lease_until' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'items_received' => 'integer',
        'items_created' => 'integer',
        'items_updated' => 'integer',
        'items_failed' => 'integer',
        'retry_eligible' => 'boolean',
        'retry_after_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected $appends = [
        'started_at_br',
        'finished_at_br',
        'created_at_br',
        'duration_seconds',
    ];

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    public function importItems(): HasMany
    {
        return $this->hasMany(IntegrationImportItem::class, 'execution_id');
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function getStartedAtBrAttribute(): ?string
    {
        return $this->started_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getFinishedAtBrAttribute(): ?string
    {
        return $this->finished_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getCreatedAtBrAttribute(): ?string
    {
        return $this->created_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getDurationSecondsAttribute(): ?int
    {
        if (! $this->started_at || ! $this->finished_at) {
            return null;
        }

        return max(0, (int) $this->started_at->diffInSeconds($this->finished_at));
    }
}
