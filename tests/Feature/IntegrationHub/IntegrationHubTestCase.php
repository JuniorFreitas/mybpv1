<?php

namespace Tests\Feature\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\OutboxPublisherInterface;
use App\Domain\IntegrationHub\Services\InternalSignatureService;
use App\Infrastructure\IntegrationHub\InMemoryOutboxPublisher;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class IntegrationHubTestCase extends TestCase
{
    protected InMemoryOutboxPublisher $fakePublisher;

    protected string $hmacKeyId = 'v1';

    protected string $hmacSecret = 'phpunit-integration-hub-hmac-secret-32b';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'activitylog.enabled' => false,
            'integration_hub.enabled' => true,
            'integration_hub.allow_real_pontomais' => false,
            'integration_hub.queue_driver' => 'local',
            'integration_hub.credential_driver' => 'local',
            'integration_hub.internal_auth.key_id' => $this->hmacKeyId,
            'integration_hub.internal_auth.secret' => $this->hmacSecret,
            'integration_hub.internal_auth.previous_key_id' => 'v0',
            'integration_hub.internal_auth.previous_secret' => 'previous-rotation-secret-32bytes',
            'integration_hub.internal_auth.max_clock_skew_seconds' => 300,
            'integration_hub.internal_auth.nonce_ttl_seconds' => 600,
            'integration_hub.execution.lease_seconds' => 90,
            'integration_hub.execution.max_attempts' => 3,
        ]);

        Cache::flush();
        $this->fakePublisher = new InMemoryOutboxPublisher;
        $this->app->instance(OutboxPublisherInterface::class, $this->fakePublisher);

        $this->prepareInMemorySchema();
        $this->registerDefaultGates();
    }

    protected function prepareInMemorySchema(): void
    {
        // Garante isolamento total em SQLite :memory:
        $this->assertSame('sqlite', config('database.default'));

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nome')->default('Usuario Teste');
                $table->string('login')->nullable();
                $table->string('password')->nullable();
                $table->string('tipo')->default('Colaborador');
                $table->unsignedBigInteger('grupo_id')->nullable();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('habilidades')) {
            Schema::create('habilidades', function (Blueprint $table) {
                $table->id();
                $table->string('nome')->unique();
                $table->string('descricao')->nullable();
            });
        }

        $migration = require database_path('migrations/2026_12_03_100000_create_integration_hub_tables.php');
        $migration->down();
        $migration->up();
    }

    protected function registerDefaultGates(): void
    {
        Gate::define('administracao_hub_integracoes', static fn (User $user): bool => true);
        Gate::define('administracao_hub_integracoes_operar', static fn (User $user): bool => true);
        Gate::define('administracao_hub_integracoes_plataforma', static fn (User $user): bool => (int) $user->empresa_id === User::MYBP_EMPRESA_ID);
    }

    protected function makeUser(int $tenantId, ?int $id = null): User
    {
        $userId = $id ?? random_int(1000, 999999);
        DB::table('users')->insert([
            'id' => $userId,
            'nome' => 'Admin Tenant '.$tenantId,
            'login' => 'user_'.$userId.'@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => 'Administrador',
            'empresa_id' => $tenantId,
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($userId);
    }

    /**
     * Envia POST assinado por HMAC-SHA256 para a API interna /api/v3/internal/integrations/*.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $overrideHeaders
     */
    protected function signedInternalPost(
        string $path,
        array $payload,
        ?string $keyId = null,
        ?string $secret = null,
        ?int $timestamp = null,
        ?string $nonce = null,
        array $overrideHeaders = [],
    ): TestResponse {
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $signer = app(InternalSignatureService::class);
        $headers = array_merge(
            $signer->sign(
                method: 'POST',
                path: $path,
                rawBody: $rawBody,
                keyId: $keyId ?? $this->hmacKeyId,
                secret: $secret ?? $this->hmacSecret,
                timestamp: $timestamp,
                nonce: $nonce,
            ),
            ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            $overrideHeaders
        );

        return $this->call('POST', $path, [], [], [], $this->transformHeadersToServerVars($headers), $rawBody);
    }
}
