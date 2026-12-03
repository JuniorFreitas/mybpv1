<?php

namespace App\Tenant\Traits;

use App\Models\User;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait IntegrationTenantTrait
{
    protected static function bootIntegrationTenantTrait(): void
    {
        static::addGlobalScope(new IntegrationTenantScope);

        static::creating(function (Model $model): void {
            $user = Auth::user();
            if ($user instanceof User && $user->empresa_id) {
                $model->setAttribute('tenant_id', (int) $user->empresa_id);
            }
        });

        static::updating(function (Model $model): void {
            if (Auth::check() && $model->isDirty('tenant_id')) {
                $model->setAttribute('tenant_id', (int) $model->getOriginal('tenant_id'));
            }
        });
    }
}
