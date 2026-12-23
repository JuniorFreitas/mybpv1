<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\AssinaturaDigital;

use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;
use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\AssinaturaDigital\ValueObjects\IdentificadorDocumentoAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\AssinaturaDigital\EloquentConfiguracaoCotaAssinaturaRepository;
use App\Infrastructure\AssinaturaDigital\EloquentDocumentoAssinaturaRepository;
use App\Infrastructure\AssinaturaDigital\LaravelDespachanteEmailAssinaturaGateway;
use App\Jobs\AssinaturaDigital\JobEnvioEmailAssinatura;
use App\Models\DocumentoAssinaturaEvento;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAssinaturaDigitalRepositoriesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->unsignedInteger('empresa_id');
            $table->softDeletes();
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
    }

    #[Test]
    public function documento_repository_isola_tenants_cancela_e_registra_eventos_sem_auth(): void
    {
        $repo = new EloquentDocumentoAssinaturaRepository;
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $docId = DB::table('documento_para_assinatura')->insertGetId([
            'empresa_id' => 10,
            'token' => 'tok-empresa-10',
            'status' => 'em_assinatura',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Busca por ID e por Token no tenant correto
        $snapId = $repo->buscarPorIdOuTokenNoTenant($tenant10, IdentificadorDocumentoAssinatura::fromMixed($docId));
        $snapTok = $repo->buscarPorIdOuTokenNoTenant($tenant10, IdentificadorDocumentoAssinatura::fromMixed('tok-empresa-10'));
        $this->assertNotNull($snapId);
        $this->assertNotNull($snapTok);
        $this->assertSame($docId, $snapTok->id);

        // Tenant 20 não enxerga
        $this->assertNull($repo->buscarPorIdOuTokenNoTenant($tenant20, IdentificadorDocumentoAssinatura::fromMixed($docId)));
        $this->assertNull($repo->buscarPorIdOuTokenNoTenant($tenant20, IdentificadorDocumentoAssinatura::fromMixed('tok-empresa-10')));

        // Registrar evento de reenvio no tenant 10 + bloqueio tenant 20
        $repo->registrarEventoReenvio($tenant10, $docId, 5, 'Admin 10');
        $this->assertSame(
            1,
            DB::table('documento_assinatura_eventos')
                ->where('documento_para_assinatura_id', $docId)
                ->where('evento', DocumentoAssinaturaEvento::EVENTO_REENVIADO)
                ->count()
        );

        try {
            $repo->registrarEventoReenvio($tenant20, $docId, 9, 'Invasor');
            $this->fail('Deveria bloquear reenvio cross-tenant.');
        } catch (DocumentoAssinaturaNaoEncontradoException) {
            $this->assertTrue(true);
        }

        // Cancelar cross-tenant falha; cancelar no tenant 10 funciona e grava evento
        try {
            $repo->cancelarNoTenant($tenant20, $docId, 9);
            $this->fail('Deveria bloquear cancelamento cross-tenant.');
        } catch (DocumentoAssinaturaNaoEncontradoException) {
            $this->assertSame('em_assinatura', DB::table('documento_para_assinatura')->where('id', $docId)->value('status'));
        }

        $repo->cancelarNoTenant($tenant10, $docId, 5);
        $this->assertSame('cancelado', DB::table('documento_para_assinatura')->where('id', $docId)->value('status'));
        $this->assertSame(
            1,
            DB::table('documento_assinatura_eventos')
                ->where('documento_para_assinatura_id', $docId)
                ->where('evento', DocumentoAssinaturaEvento::EVENTO_CANCELADO)
                ->count()
        );

        // Despachante de e-mail envia Job para fila
        (new LaravelDespachanteEmailAssinaturaGateway)->despacharReenvio($docId);
        Queue::assertPushed(JobEnvioEmailAssinatura::class, 1);
    }

    #[Test]
    public function config_cota_repository_filtra_por_tenant_ignora_soft_deleted_e_salva(): void
    {
        $repo = new EloquentConfiguracaoCotaAssinaturaRepository;
        $tenant10 = TenantId::fromInt(10);

        DB::table('users')->insert(['id' => 1, 'nome' => 'Ativo 10', 'empresa_id' => 10, 'deleted_at' => null]);
        DB::table('users')->insert(['id' => 2, 'nome' => 'Excluído 10', 'empresa_id' => 10, 'deleted_at' => now()]);
        DB::table('users')->insert(['id' => 3, 'nome' => 'Outro 20', 'empresa_id' => 20, 'deleted_at' => null]);

        DB::table('papeis')->insert(['id' => 10, 'nome' => 'RH 10', 'empresa_id' => 10]);
        DB::table('papeis')->insert(['id' => 20, 'nome' => 'RH 20', 'empresa_id' => 20]);

        $this->assertSame([], $repo->filtrarUsuariosDoTenant($tenant10, []));
        $this->assertSame([1], $repo->filtrarUsuariosDoTenant($tenant10, [1, 2, 3]));
        $this->assertSame([], $repo->filtrarGruposDoTenant($tenant10, []));
        $this->assertSame([10], $repo->filtrarGruposDoTenant($tenant10, [10, 20]));

        $repo->salvar($tenant10, ConfiguracaoCotaAssinatura::criar(250, [1], [10]));

        $row = DB::table('cliente_configs')->where('cliente_id', 10)->first();
        $this->assertNotNull($row);
        $this->assertSame(250, (int) $row->limite_assinaturas_mensal);
        $this->assertSame([1], json_decode((string) $row->assinatura_alerta_user_ids, true));
        $this->assertSame([10], json_decode((string) $row->assinatura_alerta_grupo_ids, true));
    }
}
