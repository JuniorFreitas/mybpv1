<?php

namespace App\Models\IntegrationHub;

use App\Tenant\Traits\IntegrationTenantTrait;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $provider_id
 * @property bool $enabled
 * @property string|null $credential_ref
 * @property int $credential_version
 * @property int $config_version
 * @property string $status
 * @property array<string, mixed>|null $settings
 * @property CarbonInterface|null $last_test_at
 * @property string|null $last_test_status
 * @property string|null $last_test_error
 * @property CarbonInterface|null $last_success_at
 * @property CarbonInterface|null $scheduling_suspended_until
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read bool $has_credentials
 * @property-read IntegrationProvider|null $provider
 * @property-read Collection<int, IntegrationFeature> $features
 */
class IntegrationConnection extends Model
{
    use IntegrationTenantTrait;

    public const STATUS_NOT_CONFIGURED = 'not_configured';

    public const STATUS_DISABLED = 'disabled';

    public const STATUS_PENDING_TEST = 'pending_test';

    public const STATUS_CONNECTED = 'connected';

    public const STATUS_AUTH_FAILED = 'auth_failed';

    public const STATUS_ATTENTION_REQUIRED = 'attention_required';

    protected $table = 'integration_connections';

    protected $fillable = [
        'tenant_id',
        'provider_id',
        'enabled',
        'credential_ref',
        'credential_version',
        'config_version',
        'status',
        'settings',
        'last_test_at',
        'last_test_status',
        'last_test_error',
        'last_success_at',
        'scheduling_suspended_until',
    ];

    protected $hidden = [
        'credential_ref',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'provider_id' => 'integer',
        'enabled' => 'boolean',
        'credential_version' => 'integer',
        'config_version' => 'integer',
        'settings' => 'array',
        'last_test_at' => 'datetime',
        'last_success_at' => 'datetime',
        'scheduling_suspended_until' => 'datetime',
    ];

    protected $appends = [
        'has_credentials',
        'last_test_at_br',
        'last_success_at_br',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(IntegrationProvider::class, 'provider_id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(IntegrationFeature::class, 'connection_id');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(IntegrationExecution::class, 'connection_id');
    }

    public function syncStates(): HasMany
    {
        return $this->hasMany(IntegrationSyncState::class, 'connection_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(IntegrationMapping::class, 'connection_id');
    }

    public function getHasCredentialsAttribute(): bool
    {
        return ! empty($this->credential_ref) && $this->credential_version > 0;
    }

    public function getLastTestAtBrAttribute(): ?string
    {
        return $this->last_test_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }

    public function getLastSuccessAtBrAttribute(): ?string
    {
        return $this->last_success_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i:s');
    }
}
