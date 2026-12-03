<?php

namespace App\Infrastructure\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\CredentialStoreInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

/**
 * Driver local de credenciais para desenvolvimento e testes automatizados.
 * Nunca permitido em ambiente de produção.
 */
final class EncryptedLocalCredentialStore implements CredentialStoreInterface
{
    public function put(int $tenantId, int $connectionId, int $version, string $username, string $password): string
    {
        $this->assertNotProduction();

        $prefix = rtrim((string) config('integration_hub.aws.ssm_prefix', '/mybp/local/integrations'), '/');
        $path = sprintf('%s/tenant-%d/conn-%d/v%d', $prefix, $tenantId, $connectionId, $version);

        $encrypted = Crypt::encryptString(json_encode([
            'username' => $username,
            'password' => $password,
        ], JSON_THROW_ON_ERROR));

        Cache::put($this->cacheKey($path), $encrypted, now()->addDays(7));

        return $path;
    }

    public function delete(string $credentialRef): void
    {
        $this->assertNotProduction();

        if (trim($credentialRef) === '') {
            return;
        }

        Cache::forget($this->cacheKey($credentialRef));
    }

    /**
     * Exclusivo para inspeção em testes automatizados (nunca exposto em API/UI).
     */
    public function hasStoredRef(string $credentialRef): bool
    {
        $this->assertNotProduction();

        return Cache::has($this->cacheKey($credentialRef));
    }

    private function cacheKey(string $path): string
    {
        return 'integration_hub:local_cred:'.hash('sha256', $path);
    }

    private function assertNotProduction(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('EncryptedLocalCredentialStore não é permitido em produção. Configure INTEGRATION_HUB_CREDENTIAL_DRIVER=ssm.');
        }
    }
}
