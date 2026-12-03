<?php

namespace App\Domain\IntegrationHub\Services;

use App\Domain\IntegrationHub\Contracts\CredentialStoreInterface;
use App\Domain\IntegrationHub\Exceptions\IntegrationHubException;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationFeature;
use App\Models\IntegrationHub\IntegrationProvider;
use App\Models\User;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Facades\DB;

final class ConnectionManagementService
{
    public function __construct(
        private readonly CredentialStoreInterface $credentialStore,
        private readonly IntegrationAuditService $audit,
        private readonly IntegrationSanitizer $sanitizer,
    ) {}

    public function ensureConnection(int $tenantId, IntegrationProvider $provider, ?User $actor = null): IntegrationConnection
    {
        if (! $provider->enabled) {
            throw new IntegrationHubException(
                'Este fornecedor está desabilitado no catálogo da plataforma.',
                'PROVIDER_DISABLED',
                422
            );
        }

        return DB::transaction(function () use ($tenantId, $provider, $actor): IntegrationConnection {
            $existing = IntegrationConnection::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('provider_id', $provider->id)
                ->first();

            if ($existing !== null) {
                return $existing->load(['provider', 'features']);
            }

            $connection = new IntegrationConnection([
                'tenant_id' => $tenantId,
                'provider_id' => $provider->id,
                'enabled' => false,
                'credential_version' => 0,
                'config_version' => 1,
                'status' => IntegrationConnection::STATUS_NOT_CONFIGURED,
                'settings' => [],
            ]);
            $connection->save();

            $this->audit->record('connection.created', $tenantId, $actor, $connection, [
                'provider_code' => $provider->code,
                'connection_id' => $connection->id,
            ]);

            return $connection->load(['provider', 'features']);
        });
    }

    /**
     * Grava ou substitui credenciais de forma estritamente write-only (RF03).
     *
     * @param  array<string, mixed>  $settings
     */
    public function storeCredentials(
        IntegrationConnection $connection,
        string $username,
        string $password,
        array $settings = [],
        ?User $actor = null,
    ): IntegrationConnection {
        $connection->loadMissing('provider');

        if ($connection->provider === null || ! $connection->provider->enabled) {
            throw new IntegrationHubException('Fornecedor indisponível.', 'PROVIDER_DISABLED', 422);
        }

        // Impede URLs livres por tenant (mitigação SSRF - PRD §12)
        if (array_key_exists('base_url', $settings) || array_key_exists('endpoint', $settings) || array_key_exists('url', $settings)) {
            throw new IntegrationHubException(
                'URLs customizadas por cliente não são permitidas por política de segurança (SSRF).',
                'CUSTOM_URL_NOT_ALLOWED',
                422
            );
        }

        $oldRef = $connection->credential_ref;
        $newVersion = $connection->credential_version + 1;

        $newRef = $this->credentialStore->put(
            $connection->tenant_id,
            $connection->id,
            $newVersion,
            $username,
            $password
        );

        try {
            $updated = DB::transaction(function () use ($connection, $newRef, $newVersion, $settings): IntegrationConnection {
                $safeSettings = $this->sanitizer->sanitizeArray($settings);

                $connection->credential_ref = $newRef;
                $connection->credential_version = $newVersion;
                $connection->config_version = $connection->config_version + 1;
                $connection->status = $connection->enabled
                    ? IntegrationConnection::STATUS_PENDING_TEST
                    : IntegrationConnection::STATUS_DISABLED;
                $connection->scheduling_suspended_until = null;
                $connection->last_test_error = null;
                if ($safeSettings !== []) {
                    $connection->settings = array_merge($connection->settings ?? [], $safeSettings);
                }
                $connection->save();

                return $connection;
            });
        } catch (\Throwable $e) {
            // Rollback do segredo recém-gravado em caso de falha na transação de banco.
            $this->credentialStore->delete($newRef);
            throw $e;
        }

        if (is_string($oldRef) && $oldRef !== '' && $oldRef !== $newRef) {
            $this->credentialStore->delete($oldRef);
        }

        $this->audit->record('connection.credentials_updated', $connection->tenant_id, $actor, $updated, [
            'connection_id' => $updated->id,
            'provider_code' => $connection->provider->code,
            'credential_version' => $newVersion,
            'config_version' => $updated->config_version,
            'rotated' => $oldRef !== null && $oldRef !== '',
        ]);

        return $updated->fresh(['provider', 'features']);
    }

    public function setEnabled(IntegrationConnection $connection, bool $enabled, ?User $actor = null): IntegrationConnection
    {
        $connection->loadMissing('provider');

        if ($enabled) {
            if (! $connection->has_credentials) {
                throw new IntegrationHubException(
                    'Configure as credenciais antes de habilitar a conexão.',
                    'CREDENTIALS_REQUIRED',
                    422
                );
            }

            if ($connection->provider === null || $connection->provider->homologation_status === 'pending_discovery') {
                if (! config('integration_hub.allow_real_pontomais', false)) {
                    throw new IntegrationHubException(
                        'Este fornecedor aguarda homologação e autorização da POC antes de ser habilitado.',
                        'PROVIDER_DISCOVERY_REQUIRED',
                        422
                    );
                }
            }
        }

        $updated = DB::transaction(function () use ($connection, $enabled): IntegrationConnection {
            $connection->enabled = $enabled;
            $connection->config_version = $connection->config_version + 1;

            if (! $enabled) {
                $connection->status = $connection->has_credentials
                    ? IntegrationConnection::STATUS_DISABLED
                    : IntegrationConnection::STATUS_NOT_CONFIGURED;
            } elseif ($connection->status === IntegrationConnection::STATUS_DISABLED) {
                $connection->status = $connection->last_test_status === 'succeeded'
                    ? IntegrationConnection::STATUS_CONNECTED
                    : IntegrationConnection::STATUS_PENDING_TEST;
            }

            $connection->save();

            return $connection;
        });

        $this->audit->record(
            $enabled ? 'connection.enabled' : 'connection.disabled',
            $connection->tenant_id,
            $actor,
            $updated,
            [
                'connection_id' => $updated->id,
                'provider_code' => $connection->provider?->code,
                'config_version' => $updated->config_version,
            ]
        );

        return $updated->fresh(['provider', 'features']);
    }

    public function configureFeature(
        IntegrationConnection $connection,
        string $operation,
        bool $enabled,
        string $direction = 'pull',
        int $intervalMinutes = 30,
        ?User $actor = null,
    ): IntegrationFeature {
        $connection->loadMissing('provider');

        if ($direction !== 'pull') {
            throw new IntegrationHubException(
                'Operações de escrita externas (push) estão desabilitadas no MVP.',
                'WRITE_DIRECTION_DISABLED',
                422
            );
        }

        $minInterval = (int) config('integration_hub.scheduling.min_interval_minutes', 15);
        $maxInterval = (int) config('integration_hub.scheduling.max_interval_minutes', 1440);
        if ($intervalMinutes < $minInterval || $intervalMinutes > $maxInterval) {
            throw new IntegrationHubException(
                sprintf('Intervalo deve estar entre %d e %d minutos.', $minInterval, $maxInterval),
                'INVALID_INTERVAL',
                422
            );
        }

        if ($enabled && ($connection->provider === null || ! $connection->provider->supportsOperation($operation))) {
            throw new IntegrationHubException(
                sprintf('A operação "%s" não é suportada ou validada para este fornecedor.', $operation),
                'UNSUPPORTED_CAPABILITY',
                422
            );
        }

        $feature = DB::transaction(function () use ($connection, $operation, $enabled, $direction, $intervalMinutes): IntegrationFeature {
            $feature = IntegrationFeature::query()->withoutGlobalScope(IntegrationTenantScope::class)
                ->firstOrNew([
                    'connection_id' => $connection->id,
                    'operation' => $operation,
                ]);

            $feature->tenant_id = $connection->tenant_id;
            $feature->enabled = $enabled;
            $feature->direction = $direction;
            $feature->interval_minutes = $intervalMinutes;
            $feature->next_run_at = $enabled ? now()->addMinutes($intervalMinutes) : null;
            $feature->save();

            // Incrementa config_version para invalidar mensagens obsoletas caso uma capacidade tenha sido desativada.
            if (! $enabled) {
                $connection->config_version = $connection->config_version + 1;
                $connection->save();
            }

            return $feature;
        });

        $this->audit->record('feature.configured', $connection->tenant_id, $actor, $feature, [
            'connection_id' => $connection->id,
            'operation' => $operation,
            'enabled' => $enabled,
            'direction' => $direction,
            'interval_minutes' => $intervalMinutes,
        ]);

        return $feature;
    }
}
