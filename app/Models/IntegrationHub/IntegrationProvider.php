<?php

namespace App\Models\IntegrationHub;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $enabled
 * @property string $homologation_status
 * @property array<int, string>|null $allowed_hosts
 * @property array<string, mixed>|null $capabilities
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IntegrationProvider extends Model
{
    protected $table = 'integration_providers';

    protected $fillable = [
        'code',
        'name',
        'description',
        'enabled',
        'homologation_status',
        'allowed_hosts',
        'capabilities',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'allowed_hosts' => 'array',
        'capabilities' => 'array',
    ];

    public function connections(): HasMany
    {
        return $this->hasMany(IntegrationConnection::class, 'provider_id');
    }

    public function supportsOperation(string $operation): bool
    {
        if (! $this->enabled) {
            return false;
        }

        if ($this->code === 'vr_pontomais' && ! config('integration_hub.allow_real_pontomais', false)) {
            return false;
        }

        $capabilities = $this->capabilities ?? [];
        if (! isset($capabilities[$operation]) || ! is_array($capabilities[$operation])) {
            return false;
        }

        return (bool) ($capabilities[$operation]['supported'] ?? false);
    }

    public function getCreatedAtBrAttribute(): ?string
    {
        return $this->created_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i');
    }

    public function getUpdatedAtBrAttribute(): ?string
    {
        return $this->updated_at?->setTimezone(config('app.timezone', 'America/Sao_Paulo'))->format('d/m/Y H:i');
    }
}
