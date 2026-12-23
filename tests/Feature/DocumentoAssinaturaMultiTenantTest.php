<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\AssinaturaDigital\UseCases\CancelarDocumentoAssinaturaUseCase;
use App\Application\AssinaturaDigital\UseCases\ReenviarEmailDocumentoAssinaturaUseCase;
use App\Application\AssinaturaDigital\UseCases\SalvarConfiguracaoCotaAssinaturaUseCase;
use App\Domain\Shared\Contracts\TenantContext;
use App\Http\Controllers\DocumentoAssinaturaController;
use App\Jobs\AssinaturaDigital\JobEnvioEmailAssinatura;
use App\Models\User;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use App\Services\AssinaturaDigital\AssinaturaDigitalService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentoAssinaturaMultiTenantTest extends TestCase
{
    private DocumentoAssinaturaController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id')->nullable();
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('papeis', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->unsignedInteger('empresa_id');
        });

        Schema::create('cliente_configs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id');
            $table->integer('limite_assinaturas_mensal')->nullable();
            $table->json('assinatura_alerta_user_ids')->nullable();
            $table->json('assinatura_alerta_grupo_ids')->nullable();
        });

        Schema::create('documento_para_assinatura', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('token')->nullable();
            $table->string('tipo_documento')->nullable();
            $table->string('documentable_type')->nullable();
            $table->unsignedInteger('documentable_id')->nullable();
            $table->unsignedInteger('arquivo_id')->nullable();
            $table->unsignedInteger('arquivo_assinado_id')->nullable();
            $table->string('status');
            $table->string('ordem_assinatura')->nullable();
            $table->timestamps();
        });

        Schema::create('documento_assinatura_eventos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('documento_para_assinatura_id');
            $table->string('evento');
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        $this->controller = new DocumentoAssinaturaController(
            $this->createStub(AssinaturaDigitalService::class),
            $this->createStub(AssinaturaCotaService::class),
        );
    }

    #[Test]
    public function cancelar_reenviar_e_salvar_config_isolam_tenant_e_validam_estados(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'Admin 10');
        $user20 = $this->criarUsuario(201, 20, 'Admin 20');
        DB::table('papeis')->insert(['id' => 11, 'nome' => 'RH 10', 'empresa_id' => 10]);
        DB::table('papeis')->insert(['id' => 21, 'nome' => 'RH 20', 'empresa_id' => 20]);

        $docEmAssinatura = DB::table('documento_para_assinatura')->insertGetId([
            'empresa_id' => 10,
            'token' => 'tok-ativo-10',
            'status' => 'em_assinatura',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $docConcluido = DB::table('documento_para_assinatura')->insertGetId([
            'empresa_id' => 10,
            'token' => 'tok-concluido-10',
            'status' => 'concluido',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tenantContext = app(TenantContext::class);
        $cancelarUc = app(CancelarDocumentoAssinaturaUseCase::class);
        $reenviarUc = app(ReenviarEmailDocumentoAssinaturaUseCase::class);
        $configUc = app(SalvarConfiguracaoCotaAssinaturaUseCase::class);

        // 1. Sem autenticação -> 403 em todos
        $this->assertSame(403, $this->controller->cancelar(Request::create('/c', 'POST'), $docEmAssinatura, $cancelarUc, $tenantContext)->getStatusCode());
        $this->assertSame(403, $this->controller->reenviarEmail($docEmAssinatura, $reenviarUc, $tenantContext)->getStatusCode());
        $this->assertSame(403, $this->controller->salvarConfig(Request::create('/cfg', 'POST'), $configUc, $tenantContext)->getStatusCode());

        // 2. Tenant 20 bloqueado em recursos do Tenant 10
        $this->actingAs($user20);
        $this->assertSame(404, $this->controller->cancelar(Request::create('/c', 'POST'), $docEmAssinatura, $cancelarUc, $tenantContext)->getStatusCode());
        $this->assertSame(404, $this->controller->reenviarEmail('tok-ativo-10', $reenviarUc, $tenantContext)->getStatusCode());

        // Tenant 20 não consegue associar user/papel do Tenant 10 na cota
        $cfgCross = $this->controller->salvarConfig(
            Request::create('/cfg', 'POST', [
                'limite_assinaturas_mensal' => 50,
                'assinatura_alerta_user_ids' => [101],
            ]),
            $configUc,
            $tenantContext,
        );
        $this->assertSame(422, $cfgCross->getStatusCode());

        // 3. Tenant 10: fluxos válidos e bloqueio de status inválido
        $this->actingAs($user10);
        $cfgOk = $this->controller->salvarConfig(
            Request::create('/cfg', 'POST', [
                'limite_assinaturas_mensal' => 120,
                'assinatura_alerta_user_ids' => [101],
                'assinatura_alerta_grupo_ids' => [11],
            ]),
            $configUc,
            $tenantContext,
        );
        $this->assertSame(200, $cfgOk->getStatusCode());
        $this->assertSame(
            'Configurações de cota de assinatura salvas com sucesso.',
            $cfgOk->getData(true)['message']
        );

        $this->assertSame(422, $this->controller->cancelar(Request::create('/c', 'POST'), $docConcluido, $cancelarUc, $tenantContext)->getStatusCode());
        $this->assertSame(422, $this->controller->reenviarEmail($docConcluido, $reenviarUc, $tenantContext)->getStatusCode());

        $reenvioOk = $this->controller->reenviarEmail('tok-ativo-10', $reenviarUc, $tenantContext);
        $this->assertSame(200, $reenvioOk->getStatusCode());
        Queue::assertPushed(JobEnvioEmailAssinatura::class, 1);

        $cancelarOk = $this->controller->cancelar(Request::create('/c', 'POST'), $docEmAssinatura, $cancelarUc, $tenantContext);
        $this->assertSame(200, $cancelarOk->getStatusCode());
        $this->assertSame('Documento cancelado.', $cancelarOk->getData(true)['message']);
        $this->assertSame('cancelado', DB::table('documento_para_assinatura')->where('id', $docEmAssinatura)->value('status'));
    }

    private function criarUsuario(int $id, int $empresaId, string $nome): User
    {
        DB::table('users')->insert([
            'id' => $id,
            'nome' => $nome,
            'login' => "user{$id}@teste.local",
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }
}
