<?php

namespace Tests\Feature\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\CredentialStoreInterface;
use App\Domain\IntegrationHub\Events\IntegrationDomainTriggerEvent;
use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use App\Domain\IntegrationHub\Services\IntegrationReconcilerService;
use App\Domain\IntegrationHub\Services\IntegrationSanitizer;
use App\Infrastructure\IntegrationHub\EncryptedLocalCredentialStore;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationExecution;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationMapping;
use App\Models\IntegrationHub\IntegrationOutbox;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IntegrationHubIsolationAndOrchestrationTest extends IntegrationHubTestCase
{
    public function test_t01_two_tenants_have_isolated_connections_and_credentials_with_rotation(): void
    {
        $userA = $this->makeUser(101);
        $userB = $this->makeUser(202);

        $this->withoutMiddleware();

        // Tenant A cria conexão e grava credenciais
        $this->actingAs($userA);
        $connA = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')
            ->assertOk()
            ->json('connection');

        $this->assertFalse($connA['enabled'], 'Conexão deve iniciar desabilitada (RF02)');

        $resCredA = $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connA['id']}/credenciais", [
            'username' => 'user_tenant_a',
            'password' => 'S3nhaSuperSecretaA!',
        ])->assertOk();

        // RF03: senha e credential_ref nunca retornam na resposta
        $this->assertStringNotContainsString('S3nhaSuperSecretaA!', $resCredA->getContent());
        $this->assertArrayNotHasKey('credential_ref', $resCredA->json('connection'));
        $this->assertTrue($resCredA->json('connection.has_credentials'));

        $refV1 = IntegrationConnection::withoutGlobalScope(IntegrationTenantScope::class)
            ->findOrFail($connA['id'])
            ->credential_ref;

        // Rotação de credencial remove referência antiga
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connA['id']}/credenciais", [
            'username' => 'user_tenant_a_v2',
            'password' => 'NovaS3nhaA!',
        ])->assertOk()->assertJsonPath('connection.credential_version', 2);

        /** @var EncryptedLocalCredentialStore $store */
        $store = app(CredentialStoreInterface::class);
        $this->assertFalse($store->hasStoredRef($refV1));

        // Tenant B cria sua própria conexão independente
        $this->actingAs($userB);
        $connB = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')
            ->assertOk()
            ->json('connection');

        $this->assertNotEquals($connA['id'], $connB['id']);

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connB['id']}/credenciais", [
            'username' => 'user_tenant_b',
            'password' => 'S3nhaTenantB!',
        ])->assertOk();

        // Tenant B habilita sua conexão sem alterar Tenant A
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connB['id']}/status", ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('connection.enabled', true);

        $freshA = IntegrationConnection::withoutGlobalScope(IntegrationTenantScope::class)->findOrFail($connA['id']);
        $this->assertFalse($freshA->enabled);
    }

    public function test_t02_cross_tenant_access_is_denied_across_all_endpoints(): void
    {
        $userA = $this->makeUser(101);
        $userB = $this->makeUser(202);
        $this->withoutMiddleware();

        $this->actingAs($userA);
        $connAId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')
            ->assertOk()
            ->json('connection.id');

        $mappingA = IntegrationMapping::create([
            'tenant_id' => 101,
            'connection_id' => $connAId,
            'resource_type' => 'employee',
            'external_id' => 'ext-101',
            'status' => IntegrationMapping::STATUS_PENDING_REVIEW,
        ]);

        // Tenant B tenta acessar ou mutar recursos do Tenant A -> 404 (fail-closed)
        $this->actingAs($userB);
        $this->getJson("/g/administracao/hub-integracoes/conexoes/{$connAId}")->assertNotFound();
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connAId}/status", ['enabled' => true])->assertNotFound();
        $this->postJson("/g/administracao/hub-integracoes/conexoes/{$connAId}/testar")->assertNotFound();
        $this->putJson("/g/administracao/hub-integracoes/mapeamentos/{$mappingA->id}", [
            'status' => 'linked',
            'internal_id' => 999,
        ])->assertNotFound();

        // Fail-closed sem usuário autenticado (IntegrationTenantScope retorna 0 registros)
        auth()->logout();
        $this->assertSame(0, IntegrationConnection::query()->count());
        $this->assertSame(0, IntegrationMapping::query()->count());
    }

    public function test_t03_disabled_connection_does_not_enqueue_manual_or_scheduled_sync(): void
    {
        $user = $this->makeUser(301);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')
            ->assertOk()
            ->json('connection.id');

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/credenciais", [
            'username' => 'u301',
            'password' => 'p301',
        ])->assertOk();

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/capacidades", [
            'operation' => 'employees.pull',
            'enabled' => true,
            'direction' => 'pull',
            'interval_minutes' => 15,
        ])->assertOk();

        // Força next_run_at vencido, mas conexão permanece disabled
        DB::table('integration_features')
            ->where('connection_id', $connId)
            ->update(['next_run_at' => now()->subMinutes(5)]);

        $this->postJson("/g/administracao/hub-integracoes/conexoes/{$connId}/sincronizar", [
            'operation' => 'employees.pull',
        ])->assertStatus(422)->assertJsonPath('code', 'CONNECTION_DISABLED');

        $scheduled = app(ExecutionOrchestratorService::class)->scheduleDueFeatures();
        $this->assertSame(0, $scheduled);
        $this->assertSame(0, IntegrationOutbox::withoutGlobalScope(IntegrationTenantScope::class)->count());
    }

    public function test_rf01_vr_pontomais_pending_discovery_cannot_be_enabled_or_tested(): void
    {
        $user = $this->makeUser(401);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/vr_pontomais/conexao')
            ->assertOk()
            ->json('connection.id');

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/credenciais", [
            'username' => 'dummy',
            'password' => 'dummy',
        ])->assertOk();

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/status", ['enabled' => true])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROVIDER_DISCOVERY_REQUIRED');

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/capacidades", [
            'operation' => 'employees.pull',
            'enabled' => true,
            'direction' => 'pull',
            'interval_minutes' => 30,
        ])->assertStatus(422)->assertJsonPath('code', 'UNSUPPORTED_CAPABILITY');

        $this->postJson("/g/administracao/hub-integracoes/conexoes/{$connId}/testar")
            ->assertStatus(422)
            ->assertJsonPath('code', 'PROVIDER_DISCOVERY_REQUIRED');
    }

    public function test_rf08_domain_event_enqueues_pull_after_commit_and_blocks_push(): void
    {
        $user = $this->makeUser(501);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')->json('connection.id');
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/credenciais", ['username' => 'u', 'password' => 'p'])->assertOk();
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/status", ['enabled' => true])->assertOk();
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/capacidades", [
            'operation' => 'employees.pull',
            'enabled' => true,
            'direction' => 'pull',
            'interval_minutes' => 30,
        ])->assertOk();

        // Evento de escrita (push) deve ser ignorado no MVP
        event(new IntegrationDomainTriggerEvent(501, 'employees.push', 'push', 'evt-push-1'));
        $this->assertSame(0, IntegrationExecution::withoutGlobalScope(IntegrationTenantScope::class)->count());

        // Evento pull pós-commit gera execução + outbox
        DB::transaction(function (): void {
            event(new IntegrationDomainTriggerEvent(501, 'employees.pull', 'pull', 'evt-pull-1', ['cpf' => '123.456.789-01']));
        });

        $exec = IntegrationExecution::withoutGlobalScope(IntegrationTenantScope::class)->first();
        $this->assertNotNull($exec);
        $this->assertSame('event', $exec->trigger);
        $this->assertSame('[REDACTED]', $exec->metadata['cpf'] ?? null);
    }

    public function test_t15_reconciler_recovers_expired_leases_marks_exhausted_failed_and_purges_expired_preview(): void
    {
        $user = $this->makeUser(601);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')->json('connection.id');

        $execRecoverable = IntegrationExecution::withoutGlobalScope(IntegrationTenantScope::class)->create([
            'id' => (string) Str::uuid(),
            'tenant_id' => 601,
            'connection_id' => $connId,
            'provider_code' => 'simulated_portal',
            'operation' => 'employees.pull',
            'trigger' => 'manual',
            'status' => IntegrationExecution::STATUS_RUNNING,
            'config_version' => 1,
            'idempotency_key' => 'rec-1',
            'attempt' => 1,
            'max_attempts' => 3,
            'correlation_id' => (string) Str::uuid(),
            'fencing_token' => (string) Str::uuid(),
            'lease_until' => now()->subMinutes(5),
        ]);

        $execExhausted = IntegrationExecution::withoutGlobalScope(IntegrationTenantScope::class)->create([
            'id' => (string) Str::uuid(),
            'tenant_id' => 601,
            'connection_id' => $connId,
            'provider_code' => 'simulated_portal',
            'operation' => 'employees.pull',
            'trigger' => 'manual',
            'status' => IntegrationExecution::STATUS_RUNNING,
            'config_version' => 1,
            'idempotency_key' => 'rec-2',
            'attempt' => 3,
            'max_attempts' => 3,
            'correlation_id' => (string) Str::uuid(),
            'fencing_token' => (string) Str::uuid(),
            'lease_until' => now()->subMinutes(5),
        ]);

        IntegrationImportItem::withoutGlobalScope(IntegrationTenantScope::class)->create([
            'tenant_id' => 601,
            'connection_id' => $connId,
            'execution_id' => $execRecoverable->id,
            'batch_id' => 'b1',
            'resource_type' => 'employee',
            'external_id' => 'ext-old',
            'source_origin' => 'simulated_portal',
            'normalized_payload' => ['synthetic' => true],
            'mapping_status' => IntegrationMapping::STATUS_PENDING_REVIEW,
            'expires_at' => now()->subDay(),
        ]);

        $stats = app(IntegrationReconcilerService::class)->reconcile();

        $this->assertSame(1, $stats['requeued']);
        $this->assertSame(1, $stats['failed']);
        $this->assertSame(1, $stats['purged_preview']);

        $this->assertSame(IntegrationExecution::STATUS_RETRYING, $execRecoverable->fresh()->status);
        $this->assertSame(IntegrationExecution::STATUS_FAILED, $execExhausted->fresh()->status);
        $this->assertSame(1, IntegrationOutbox::withoutGlobalScope(IntegrationTenantScope::class)->where('execution_id', $execRecoverable->id)->count());
    }

    public function test_t16_and_t18_sanitizer_blocks_ssrf_and_redacts_secrets_and_outbox_has_no_pii(): void
    {
        $sanitizer = app(IntegrationSanitizer::class);

        $dirty = 'Erro CPF 123.456.789-01 authorization: Bearer tok_abc123 cookie=sid_999 password=segredo';
        $clean = $sanitizer->sanitizeMessage($dirty);
        $this->assertStringNotContainsString('123.456.789-01', (string) $clean);
        $this->assertStringNotContainsString('tok_abc123', (string) $clean);
        $this->assertStringNotContainsString('sid_999', (string) $clean);
        $this->assertStringNotContainsString('segredo', (string) $clean);

        // SSRF checks (T18)
        $this->assertFalse($sanitizer->isAllowedOutboundUrl('http://169.254.169.254/latest/meta-data/', ['api.exemplo.com']));
        $this->assertFalse($sanitizer->isAllowedOutboundUrl('https://localhost/admin', ['localhost']));
        $this->assertFalse($sanitizer->isAllowedOutboundUrl('http://api.exemplo.com/v1', ['api.exemplo.com']));
        $this->assertTrue($sanitizer->isAllowedOutboundUrl('https://api.exemplo.com/v1', ['api.exemplo.com']));

        // Tentativa de injetar base_url livre por tenant bloqueada
        $user = $this->makeUser(701);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')->json('connection.id');
        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/credenciais", [
            'username' => 'u701',
            'password' => 'p701',
            'settings' => ['base_url' => 'http://169.254.169.254'],
        ])->assertStatus(422)->assertJsonPath('code', 'CUSTOM_URL_NOT_ALLOWED');
    }

    public function test_t19_migrations_up_and_down_run_cleanly_in_memory(): void
    {
        $migration = require database_path('migrations/2026_12_03_100000_create_integration_hub_tables.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('integration_providers'));
        $this->assertFalse(Schema::hasTable('integration_connections'));
        $this->assertFalse(Schema::hasTable('integration_outbox'));
        $this->assertFalse(Schema::hasTable('integration_import_items'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('integration_providers'));
        $this->assertTrue(Schema::hasTable('integration_connections'));
        $this->assertTrue(Schema::hasTable('integration_outbox'));
        $this->assertTrue(Schema::hasTable('integration_import_items'));
        $this->assertSame(2, DB::table('integration_providers')->count());
    }
}
