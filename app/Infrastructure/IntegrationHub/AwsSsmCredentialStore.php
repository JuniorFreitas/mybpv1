<?php

namespace App\Infrastructure\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\CredentialStoreInterface;
use Aws\Ssm\SsmClient;
use RuntimeException;

final class AwsSsmCredentialStore implements CredentialStoreInterface
{
    private ?SsmClient $client;

    public function __construct(?SsmClient $client = null)
    {
        $this->client = $client;
    }

    public function put(int $tenantId, int $connectionId, int $version, string $username, string $password): string
    {
        $prefix = rtrim((string) config('integration_hub.aws.ssm_prefix', '/mybp/dev/integrations'), '/');
        $path = sprintf('%s/tenant-%d/conn-%d/v%d', $prefix, $tenantId, $connectionId, $version);

        $value = json_encode([
            'username' => $username,
            'password' => $password,
        ], JSON_THROW_ON_ERROR);

        $this->ssm()->putParameter([
            'Name' => $path,
            'Value' => $value,
            'Type' => 'SecureString',
            'Tier' => 'Standard',
            'Overwrite' => true,
            'Description' => sprintf('MyBP Integration Hub write-only credential (tenant=%d conn=%d)', $tenantId, $connectionId),
        ]);

        return $path;
    }

    public function delete(string $credentialRef): void
    {
        if (trim($credentialRef) === '') {
            return;
        }

        try {
            $this->ssm()->deleteParameter([
                'Name' => $credentialRef,
            ]);
        } catch (\Throwable $e) {
            // Limpeza best-effort de versões antigas já inexistentes.
            if (! str_contains($e->getMessage(), 'ParameterNotFound')) {
                throw new RuntimeException('Falha ao remover referência antiga de credencial no SSM.', 0, $e);
            }
        }
    }

    private function ssm(): SsmClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $options = [
            'version' => 'latest',
            'region' => (string) config('integration_hub.aws.region', 'us-east-1'),
        ];

        $endpoint = config('integration_hub.aws.endpoint');
        if (is_string($endpoint) && trim($endpoint) !== '') {
            $options['endpoint'] = $endpoint;
        }

        return $this->client = new SsmClient($options);
    }
}
