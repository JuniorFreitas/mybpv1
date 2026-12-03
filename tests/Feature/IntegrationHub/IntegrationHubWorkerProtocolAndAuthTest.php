<?php

namespace Tests\Feature\IntegrationHub;

use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use App\Models\IntegrationHub\IntegrationConnection;
use App\Models\IntegrationHub\IntegrationImportItem;
use App\Models\IntegrationHub\IntegrationMapping;
use App\Models\IntegrationHub\IntegrationSyncState;
use App\Tenant\Scopes\IntegrationTenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IntegrationHubWorkerProtocolAndAuthTest extends IntegrationHubTestCase
{
    private function setupActiveSimulatedConnection(int $tenantId): array
    {
        $user = $this->makeUser($tenantId);
        $this->withoutMiddleware();
        $this->actingAs($user);

        $connId = $this->postJson('/g/administracao/hub-integracoes/providers/simulated_portal/conexao')
            ->assertOk()
            ->json('connection.id');

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/credenciais", [
            'username' => 'tenant_'.$tenantId,
            'password' => 'secret_'.$tenantId,
        ])->assertOk();

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/status", ['enabled' => true])
            ->assertOk();

        $this->putJson("/g/administracao/hub-integracoes/conexoes/{$connId}/capacidades", [
            'operation' => 'employees.pull',
            'enabled' => true,
            'direction' => 'pull',
            'interval_minutes' => 30,
        ])->assertOk();

        $conn = IntegrationConnection::withoutGlobalScope(IntegrationTenantScope::class)->findOrFail($connId);

        // Reabilita middlewares para testes da API interna HMAC
        $this->withMiddleware();

        return [$user, $conn];
    }

    public function test_t14_hmac_internal_auth_blocks_replay_expired_timestamp_bad_sig_and_supports_rotation(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(801);
        $exec = app(ExecutionOrchestratorService::class)->requestManualSync($conn, 'employees.pull', $user);
        $path = "/api/v3/internal/integrations/executions/{$exec->id}/claim";
        $body = [
            'worker_id' => 'w-auth',
            'tenant_id' => 801,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ];

        // Sem assinatura -> 401
        $this->postJson($path, $body)->assertStatus(401);

        // Timestamp expirado -> 401
        $this->signedInternalPost($path, $body, timestamp: now()->utc()->subMinutes(10)->timestamp)
            ->assertStatus(401)
            ->assertJsonPath('code', 'TIMESTAMP_OUT_OF_WINDOW');

        // Assinatura adulterada -> 401
        $this->signedInternalPost($path, $body, overrideHeaders: ['X-Mybp-Signature' => str_repeat('a', 64)])
            ->assertStatus(401)
            ->assertJsonPath('code', 'INVALID_SIGNATURE');

        // Chamada válida com chave anterior (rotação dual-key) -> 200
        $fixedNonce = (string) Str::uuid();
        $this->signedInternalPost(
            path: $path,
            payload: $body,
            keyId: 'v0',
            secret: 'previous-rotation-secret-32bytes',
            nonce: $fixedNonce,
        )->assertOk()->assertJsonPath('action', 'proceed');

        // Replay com mesmo nonce -> 401 REPLAY_DETECTED
        $this->signedInternalPost(
            path: $path,
            payload: $body,
            keyId: 'v0',
            secret: 'previous-rotation-secret-32bytes',
            nonce: $fixedNonce,
        )->assertStatus(401)->assertJsonPath('code', 'REPLAY_DETECTED');
    }

    public function test_t04_and_t05_stale_config_version_and_disabled_feature_cancel_on_claim(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(802);
        $exec1 = app(ExecutionOrchestratorService::class)->requestManualSync($conn, 'employees.pull', $user);

        // Alteração de config_version antes do claim (T04)
        $conn->config_version = $conn->config_version + 1;
        $conn->save();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/claim", [
            'worker_id' => 'w1',
            'tenant_id' => 802,
            'connection_id' => $conn->id,
            'config_version' => $exec1->config_version,
        ])->assertOk()->assertJsonPath('action', 'cancel')->assertJsonPath('reason', 'stale_config_version');

        // Desabilita a capacidade diretamente para validar T05
        $exec2 = app(ExecutionOrchestratorService::class)->requestManualSync($conn->fresh(), 'employees.pull', $user);
        DB::table('integration_features')->where('connection_id', $conn->id)->update(['enabled' => false]);

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec2->id}/claim", [
            'worker_id' => 'w1',
            'tenant_id' => 802,
            'connection_id' => $conn->id,
            'config_version' => $exec2->config_version,
        ])->assertOk()->assertJsonPath('action', 'cancel')->assertJsonPath('reason', 'feature_disabled');
    }

    public function test_t06_t07_t08_t13_concurrency_expired_lease_fencing_dedup_and_terminal_redelivery(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(803);
        $orchestrator = app(ExecutionOrchestratorService::class);
        $exec1 = $orchestrator->requestManualSync($conn, 'employees.pull', $user);
        $exec2 = $orchestrator->requestManualSync($conn, 'employees.pull', $user);

        // Worker 1 reivindica exec1
        $claim1 = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/claim", [
            'worker_id' => 'worker-1',
            'tenant_id' => 803,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        // T07: Concorrência — exec2 na mesma conexão recebe 409 CONNECTION_BUSY
        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec2->id}/claim", [
            'worker_id' => 'worker-2',
            'tenant_id' => 803,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertStatus(409)->assertJsonPath('code', 'CONNECTION_BUSY');

        // T13: Envia lote 1 e simula reentrega do mesmo batch_id (falha antes do ACK)
        $batchPayload = [
            'fencing_token' => $claim1['fencing_token'],
            'batch_id' => 'employees-p1',
            'checkpoint_cursor' => '1',
            'items' => [
                [
                    'resource_type' => 'employee',
                    'external_id' => 'emp-803-1',
                    'source_origin' => 'simulated_portal',
                    'display_name' => 'Maria Teste',
                    'document_masked' => '123.456.789-01',
                    'payload' => ['department' => 'RH'],
                ],
            ],
        ];

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/batches", $batchPayload)
            ->assertOk()
            ->assertJsonPath('created', 1)
            ->assertJsonPath('deduplicated', 0);

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/batches", $batchPayload)
            ->assertOk()
            ->assertJsonPath('created', 0)
            ->assertJsonPath('deduplicated', 1);

        $this->assertSame(1, IntegrationImportItem::withoutGlobalScope(IntegrationTenantScope::class)->where('execution_id', $exec1->id)->count());

        // T08: Expira a lease do worker-1; worker-2 assume com novo fencing_token; worker-1 antigo é rejeitado!
        DB::table('integration_executions')
            ->where('id', $exec1->id)
            ->update(['lease_until' => now()->subSeconds(10)]);

        $claimReclaimed = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/claim", [
            'worker_id' => 'worker-2',
            'tenant_id' => 803,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        $this->assertNotEquals($claim1['fencing_token'], $claimReclaimed['fencing_token']);

        // Worker-1 antigo tenta gravar lote com fencing antigo -> 409 INVALID_FENCING_TOKEN
        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/batches", [
            'fencing_token' => $claim1['fencing_token'],
            'batch_id' => 'employees-p2',
            'items' => [
                [
                    'resource_type' => 'employee',
                    'external_id' => 'emp-803-2',
                    'source_origin' => 'simulated_portal',
                ],
            ],
        ])->assertStatus(409)->assertJsonPath('code', 'INVALID_FENCING_TOKEN');

        // Worker-2 finaliza execução com sucesso
        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/complete", [
            'fencing_token' => $claimReclaimed['fencing_token'],
            'next_cursor' => '2',
            'has_more' => false,
        ])->assertOk()->assertJsonPath('status', 'succeeded');

        // T06: Reentrega de execução terminal não repete efeito
        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec1->id}/claim", [
            'worker_id' => 'worker-3',
            'tenant_id' => 803,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->assertJsonPath('action', 'already_terminal');

        // RF14: Execução succeeded não pode ser reprocessada
        $this->withoutMiddleware();
        $this->actingAs($user);
        $this->postJson("/g/administracao/hub-integracoes/execucoes/{$exec1->id}/reprocessar")
            ->assertStatus(409)
            ->assertJsonPath('code', 'EXECUTION_ALREADY_SUCCEEDED');
    }

    public function test_t09_t10_t11_t12_auth_failure_mfa_rate_limit_and_interrupted_pagination(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(804);
        $orchestrator = app(ExecutionOrchestratorService::class);

        // T11 + T12: Rate limit com checkpoint da página 1 preservado
        $execRate = $orchestrator->requestManualSync($conn, 'employees.pull', $user);
        $claimRate = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execRate->id}/claim", [
            'worker_id' => 'w-rate',
            'tenant_id' => 804,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execRate->id}/fail", [
            'fencing_token' => $claimRate['fencing_token'],
            'error_code' => 'HTTP_429_RATE_LIMITED',
            'error_category' => 'rate_limit',
            'error_message' => 'Rate limit atingido',
            'retry_eligible' => true,
            'retry_after_seconds' => 60,
            'checkpoint_cursor' => '1',
        ])->assertOk()->assertJsonPath('status', 'retrying')->assertJsonPath('will_retry', true);

        $syncState = IntegrationSyncState::withoutGlobalScope(IntegrationTenantScope::class)
            ->where('connection_id', $conn->id)
            ->where('operation', 'employees.pull')
            ->first();
        $this->assertSame('1', $syncState?->cursor);

        // T09: Falha de autenticação marca auth_failed e suspende agendamento
        $execAuth = $orchestrator->requestManualSync($conn, 'employees.pull', $user);
        $claimAuth = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execAuth->id}/claim", [
            'worker_id' => 'w-auth',
            'tenant_id' => 804,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execAuth->id}/fail", [
            'fencing_token' => $claimAuth['fencing_token'],
            'error_code' => 'INVALID_CREDENTIALS',
            'error_category' => 'auth',
            'error_message' => 'Credenciais rejeitadas password=vazamento',
            'retry_eligible' => false,
        ])->assertOk()->assertJsonPath('status', 'failed')->assertJsonPath('will_retry', false);

        $conn->refresh();
        $this->assertSame(IntegrationConnection::STATUS_AUTH_FAILED, $conn->status);
        $this->assertNotNull($conn->scheduling_suspended_until);
        $this->assertStringNotContainsString('vazamento', (string) $execAuth->fresh()->error_message);

        // T10: MFA exigido marca attention_required e suspende agendamento
        $execMfa = $orchestrator->requestManualSync($conn, 'employees.pull', $user);
        $claimMfa = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execMfa->id}/claim", [
            'worker_id' => 'w-mfa',
            'tenant_id' => 804,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$execMfa->id}/fail", [
            'fencing_token' => $claimMfa['fencing_token'],
            'error_code' => 'MFA_CHALLENGE_REQUIRED',
            'error_category' => 'mfa_required',
            'error_message' => 'MFA obrigatorio',
            'retry_eligible' => false,
        ])->assertOk();

        $this->assertSame(IntegrationConnection::STATUS_ATTENTION_REQUIRED, $conn->fresh()->status);
    }

    public function test_t17_deactivation_mid_execution_blocks_batch_persist_and_rf04_test_does_not_auto_enable(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(805);
        $exec = app(ExecutionOrchestratorService::class)->requestManualSync($conn, 'employees.pull', $user);

        $claim = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec->id}/claim", [
            'worker_id' => 'w-race',
            'tenant_id' => 805,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        // Cliente desabilita a conexão enquanto o worker já está rodando (T17)
        $conn->enabled = false;
        $conn->config_version = $conn->config_version + 1;
        $conn->save();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec->id}/batches", [
            'fencing_token' => $claim['fencing_token'],
            'batch_id' => 'race-b1',
            'items' => [
                [
                    'resource_type' => 'employee',
                    'external_id' => 'emp-race-1',
                    'source_origin' => 'simulated_portal',
                ],
            ],
        ])->assertStatus(409)->assertJsonPath('code', 'CONNECTION_DEACTIVATED_MID_EXECUTION');

        $this->assertSame(0, IntegrationImportItem::withoutGlobalScope(IntegrationTenantScope::class)->where('execution_id', $exec->id)->count());

        // RF04 + PRD §7: Teste assíncrono em conexão desabilitada retorna 202 e NÃO habilita automaticamente ao concluir
        $testExec = app(ExecutionOrchestratorService::class)->requestConnectionTest($conn->fresh(), $user);
        $testClaim = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$testExec->id}/claim", [
            'worker_id' => 'w-test',
            'tenant_id' => 805,
            'connection_id' => $conn->id,
            'config_version' => $conn->fresh()->config_version,
        ])->assertOk()->json();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$testExec->id}/complete", [
            'fencing_token' => $testClaim['fencing_token'],
            'summary' => ['connection_test' => 'ok'],
        ])->assertOk();

        $conn->refresh();
        $this->assertSame(IntegrationConnection::STATUS_CONNECTED, $conn->status);
        $this->assertFalse($conn->enabled, 'Teste bem-sucedido não deve habilitar conexão automaticamente');
    }

    public function test_rf12_mapping_resolution_and_outbox_publication(): void
    {
        [$user, $conn] = $this->setupActiveSimulatedConnection(806);
        $orchestrator = app(ExecutionOrchestratorService::class);
        $exec = $orchestrator->requestManualSync($conn, 'employees.pull', $user);

        // Publica outbox no InMemoryOutboxPublisher e verifica ausência de credenciais/PII
        $pubStats = $orchestrator->publishPendingOutbox();
        $this->assertSame(1, $pubStats['published']);
        $this->assertCount(1, $this->fakePublisher->published);
        $msgPayload = $this->fakePublisher->published[0]['payload'];
        $this->assertSame(1, $msgPayload['schema_version']);
        $this->assertArrayNotHasKey('password', $msgPayload);
        $this->assertArrayNotHasKey('credential_ref', $msgPayload);

        // Aplica lote e depois resolve mapeamento manualmente via UI web
        $claim = $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec->id}/claim", [
            'worker_id' => 'w-map',
            'tenant_id' => 806,
            'connection_id' => $conn->id,
            'config_version' => $conn->config_version,
        ])->assertOk()->json();

        $this->signedInternalPost("/api/v3/internal/integrations/executions/{$exec->id}/batches", [
            'fencing_token' => $claim['fencing_token'],
            'batch_id' => 'map-p1',
            'items' => [
                [
                    'resource_type' => 'employee',
                    'external_id' => 'ext-806-1',
                    'source_origin' => 'simulated_portal',
                    'display_name' => 'Joao Silva',
                    'document_masked' => '999.888.777-66',
                    'payload' => ['department' => 'TI'],
                ],
            ],
        ])->assertOk();

        $mapping = IntegrationMapping::withoutGlobalScope(IntegrationTenantScope::class)
            ->where('tenant_id', 806)
            ->where('external_id', 'ext-806-1')
            ->firstOrFail();

        $this->withoutMiddleware();
        $this->actingAs($user);

        $this->putJson("/g/administracao/hub-integracoes/mapeamentos/{$mapping->id}", [
            'status' => 'linked',
            'internal_id' => 4567,
            'notes' => 'Vinculado manualmente na homologacao',
        ])->assertOk()->assertJsonPath('mapping.status', 'linked')->assertJsonPath('mapping.internal_id', 4567);

        $item = IntegrationImportItem::withoutGlobalScope(IntegrationTenantScope::class)
            ->where('external_id', 'ext-806-1')
            ->firstOrFail();
        $this->assertSame('linked', $item->mapping_status);
        $this->assertSame(4567, $item->internal_id);
        $this->assertSame('***.888.***-66', $item->document_masked);
    }
}
