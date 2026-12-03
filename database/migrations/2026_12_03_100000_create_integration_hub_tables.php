<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('integration_providers')) {
            Schema::create('integration_providers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name', 120);
                $table->string('description', 500)->nullable();
                $table->boolean('enabled')->default(true);
                $table->string('homologation_status', 32)->default('pending_discovery');
                $table->json('allowed_hosts')->nullable();
                $table->json('capabilities');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('integration_connections')) {
            Schema::create('integration_connections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('provider_id');
                $table->boolean('enabled')->default(false);
                $table->string('credential_ref', 255)->nullable();
                $table->unsignedInteger('credential_version')->default(0);
                $table->unsignedInteger('config_version')->default(1);
                $table->string('status', 32)->default('not_configured');
                $table->json('settings')->nullable();
                $table->timestamp('last_test_at')->nullable();
                $table->string('last_test_status', 32)->nullable();
                $table->string('last_test_error', 500)->nullable();
                $table->timestamp('last_success_at')->nullable();
                $table->timestamp('scheduling_suspended_until')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'provider_id'], 'ih_connections_tenant_provider_uq');
                $table->unique(['id', 'tenant_id'], 'ih_connections_id_tenant_uq');
                $table->index(['tenant_id', 'enabled', 'status'], 'ih_connections_tenant_enabled_status_idx');
                $table->foreign('provider_id', 'ih_connections_provider_fk')
                    ->references('id')
                    ->on('integration_providers');
            });
        }

        if (! Schema::hasTable('integration_features')) {
            Schema::create('integration_features', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('connection_id');
                $table->string('operation', 64);
                $table->boolean('enabled')->default(false);
                $table->string('direction', 16)->default('pull');
                $table->unsignedInteger('interval_minutes')->default(30);
                $table->timestamp('next_run_at')->nullable();
                $table->timestamp('last_run_at')->nullable();
                $table->timestamps();

                $table->unique(['connection_id', 'operation'], 'ih_features_conn_op_uq');
                $table->index(['enabled', 'next_run_at'], 'ih_features_enabled_next_run_idx');
                $table->index(['tenant_id', 'connection_id'], 'ih_features_tenant_conn_idx');
                $table->foreign(['connection_id', 'tenant_id'], 'ih_features_conn_tenant_fk')
                    ->references(['id', 'tenant_id'])
                    ->on('integration_connections')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('integration_executions')) {
            Schema::create('integration_executions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('connection_id');
                $table->string('provider_code', 64);
                $table->string('operation', 64);
                $table->string('trigger', 32);
                $table->string('status', 24)->default('pending');
                $table->unsignedInteger('config_version')->default(1);
                $table->string('idempotency_key', 191);
                $table->unsignedInteger('attempt')->default(0);
                $table->unsignedInteger('max_attempts')->default(5);
                $table->uuid('correlation_id');
                $table->uuid('fencing_token')->nullable();
                $table->timestamp('lease_until')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->unsignedInteger('items_received')->default(0);
                $table->unsignedInteger('items_created')->default(0);
                $table->unsignedInteger('items_updated')->default(0);
                $table->unsignedInteger('items_failed')->default(0);
                $table->string('error_code', 80)->nullable();
                $table->string('error_category', 40)->nullable();
                $table->string('error_message', 500)->nullable();
                $table->boolean('retry_eligible')->default(false);
                $table->timestamp('retry_after_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'operation', 'idempotency_key'], 'ih_exec_tenant_op_idem_uq');
                $table->index(['tenant_id', 'connection_id', 'created_at'], 'ih_exec_tenant_conn_created_idx');
                $table->index(['connection_id', 'status', 'lease_until'], 'ih_exec_conn_status_lease_idx');
                $table->index(['status', 'lease_until'], 'ih_exec_status_lease_idx');
                $table->index('correlation_id', 'ih_exec_correlation_idx');
                $table->foreign(['connection_id', 'tenant_id'], 'ih_exec_conn_tenant_fk')
                    ->references(['id', 'tenant_id'])
                    ->on('integration_connections')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('integration_sync_states')) {
            Schema::create('integration_sync_states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('connection_id');
                $table->string('operation', 64);
                $table->string('cursor', 500)->nullable();
                $table->timestamp('last_success_at')->nullable();
                $table->uuid('last_execution_id')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'connection_id', 'operation'], 'ih_sync_state_tenant_conn_op_uq');
                $table->foreign(['connection_id', 'tenant_id'], 'ih_sync_state_conn_tenant_fk')
                    ->references(['id', 'tenant_id'])
                    ->on('integration_connections')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('integration_mappings')) {
            Schema::create('integration_mappings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('connection_id');
                $table->string('resource_type', 32);
                $table->string('external_id', 191);
                $table->unsignedBigInteger('internal_id')->nullable();
                $table->string('status', 32)->default('pending_review');
                $table->string('external_hash', 64)->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'connection_id', 'resource_type', 'external_id'], 'ih_mappings_unique_ext');
                $table->index(['tenant_id', 'connection_id', 'status'], 'ih_mappings_tenant_conn_status_idx');
                $table->foreign(['connection_id', 'tenant_id'], 'ih_mappings_conn_tenant_fk')
                    ->references(['id', 'tenant_id'])
                    ->on('integration_connections')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('integration_outbox')) {
            Schema::create('integration_outbox', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->uuid('execution_id');
                $table->json('payload');
                $table->string('status', 24)->default('pending');
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('available_at');
                $table->timestamp('published_at')->nullable();
                $table->string('last_error', 500)->nullable();
                $table->timestamps();

                $table->index(['status', 'available_at'], 'ih_outbox_status_available_idx');
                $table->index(['tenant_id', 'execution_id'], 'ih_outbox_tenant_exec_idx');
                $table->foreign('execution_id', 'ih_outbox_exec_fk')
                    ->references('id')
                    ->on('integration_executions')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('integration_import_items')) {
            Schema::create('integration_import_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('connection_id');
                $table->uuid('execution_id');
                $table->string('batch_id', 128);
                $table->string('resource_type', 32);
                $table->string('external_id', 191);
                $table->string('source_origin', 64);
                $table->string('display_name', 191)->nullable();
                $table->string('document_masked', 32)->nullable();
                $table->json('normalized_payload');
                $table->string('mapping_status', 32)->default('pending_review');
                $table->unsignedBigInteger('internal_id')->nullable();
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->unique(['execution_id', 'batch_id', 'external_id'], 'ih_import_exec_batch_ext_uq');
                $table->index(['tenant_id', 'connection_id', 'resource_type', 'mapping_status'], 'ih_import_tenant_conn_type_status_idx');
                $table->index('expires_at', 'ih_import_expires_idx');
                $table->foreign(['connection_id', 'tenant_id'], 'ih_import_conn_tenant_fk')
                    ->references(['id', 'tenant_id'])
                    ->on('integration_connections')
                    ->onDelete('cascade');
                $table->foreign('execution_id', 'ih_import_exec_fk')
                    ->references('id')
                    ->on('integration_executions')
                    ->onDelete('cascade');
            });
        }

        $this->seedProviders();
        $this->seedAbilities();
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_import_items');
        Schema::dropIfExists('integration_outbox');
        Schema::dropIfExists('integration_mappings');
        Schema::dropIfExists('integration_sync_states');
        Schema::dropIfExists('integration_executions');
        Schema::dropIfExists('integration_features');
        Schema::dropIfExists('integration_connections');
        Schema::dropIfExists('integration_providers');

        if (Schema::hasTable('habilidades')) {
            DB::table('habilidades')
                ->whereIn('nome', [
                    'administracao_hub_integracoes',
                    'administracao_hub_integracoes_operar',
                    'administracao_hub_integracoes_plataforma',
                ])
                ->delete();
        }
    }

    private function seedProviders(): void
    {
        $now = now()->utc();

        $providers = [
            [
                'code' => 'vr_pontomais',
                'name' => 'VR Pontomais',
                'description' => 'Conector de ponto e colaboradores VR Pontomais. Bloqueado até conclusão da POC E0 com acesso oficial autorizado.',
                'enabled' => true,
                'homologation_status' => 'pending_discovery',
                'allowed_hosts' => json_encode([], JSON_THROW_ON_ERROR),
                'capabilities' => json_encode([
                    'connection.test' => [
                        'label' => 'Teste de conexão',
                        'direction' => 'pull',
                        'supported' => false,
                        'reason' => 'Pendente de discovery oficial autorizado (POC E0)',
                    ],
                    'employees.pull' => [
                        'label' => 'Consulta de colaboradores (prévia)',
                        'direction' => 'pull',
                        'supported' => false,
                        'reason' => 'Pendente de discovery oficial autorizado (POC E0)',
                    ],
                    'attendance.pull' => [
                        'label' => 'Consulta incremental de ponto',
                        'direction' => 'pull',
                        'supported' => false,
                        'reason' => 'Condicional à validação de contrato na POC E0',
                    ],
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'simulated_portal',
                'name' => 'Provider Simulado (Homologação)',
                'description' => 'Conector simulado read-only para validação do núcleo, testes E2E, filas, reprocessamento e prévia sem acesso externo real.',
                'enabled' => true,
                'homologation_status' => 'simulated_only',
                'allowed_hosts' => json_encode(['simulated.internal.invalid'], JSON_THROW_ON_ERROR),
                'capabilities' => json_encode([
                    'connection.test' => [
                        'label' => 'Teste de conexão',
                        'direction' => 'pull',
                        'supported' => true,
                    ],
                    'employees.pull' => [
                        'label' => 'Consulta de colaboradores (prévia)',
                        'direction' => 'pull',
                        'supported' => true,
                        'default_interval_minutes' => 30,
                        'min_interval_minutes' => 15,
                    ],
                    'attendance.pull' => [
                        'label' => 'Consulta incremental de ponto',
                        'direction' => 'pull',
                        'supported' => true,
                        'default_interval_minutes' => 30,
                        'min_interval_minutes' => 15,
                    ],
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($providers as $provider) {
            if (! DB::table('integration_providers')->where('code', $provider['code'])->exists()) {
                DB::table('integration_providers')->insert($provider);
            }
        }
    }

    private function seedAbilities(): void
    {
        if (! Schema::hasTable('habilidades')) {
            return;
        }

        $abilities = [
            [
                'nome' => 'administracao_hub_integracoes',
                'descricao' => 'Administrar conexões, credenciais e capacidades no Hub de Integrações',
            ],
            [
                'nome' => 'administracao_hub_integracoes_operar',
                'descricao' => 'Solicitar sincronizações e consultar histórico/prévia no Hub de Integrações',
            ],
            [
                'nome' => 'administracao_hub_integracoes_plataforma',
                'descricao' => 'Gerenciar catálogo de fornecedores e diagnóstico da plataforma no Hub de Integrações',
            ],
        ];

        foreach ($abilities as $ability) {
            if (! DB::table('habilidades')->where('nome', $ability['nome'])->exists()) {
                DB::table('habilidades')->insert($ability);
            }
        }
    }
};
