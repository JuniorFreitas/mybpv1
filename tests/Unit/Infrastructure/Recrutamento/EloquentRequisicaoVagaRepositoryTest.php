<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Recrutamento;

use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Recrutamento\EloquentRequisicaoVagaRepository;
use App\Infrastructure\Recrutamento\LaravelNotificadorRequisicaoVaga;
use App\Jobs\RequisicaoVaga\JobNotificacaoRecursiva;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentRequisicaoVagaRepositoryTest extends TestCase
{
    private EloquentRequisicaoVagaRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();

        Schema::dropIfExists('requisicao_vagas_movimentacao');
        Schema::dropIfExists('requisicao_vaga_custom_campos');
        Schema::dropIfExists('aprovacao_extra_configs');
        Schema::dropIfExists('papeis_habilidades');
        Schema::dropIfExists('habilidades');
        Schema::dropIfExists('papeis');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->string('tipo')->default('FUNCIONARIO');
            $table->boolean('ativo')->default(true);
            $table->softDeletes();
        });
        Schema::create('papeis', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
        });
        Schema::create('habilidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
        });
        Schema::create('papeis_habilidades', function (Blueprint $table) {
            $table->unsignedBigInteger('papel_id');
            $table->unsignedBigInteger('habilidade_id');
        });

        Schema::create('requisicao_vaga_custom_campos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->string('tipo')->default('texto');
            $table->json('opcoes')->nullable();
            $table->boolean('obrigatorio')->default(false);
            $table->integer('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('aprovacao_extra_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo_processo');
            $table->string('nome_aprovacao')->default('Diretoria');
            $table->json('usuarios_autorizados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('requisicao_vagas_movimentacao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('cargo_id')->nullable();
            $table->integer('quantidade')->default(1);
            $table->json('custom_values')->nullable();
            $table->unsignedBigInteger('user_aprovacao_id')->nullable();
            $table->string('data_aprovacao')->nullable();
            $table->string('obs_aprovacao')->nullable();
            $table->string('status_aprovacao')->nullable();
            $table->unsignedBigInteger('aprovacao_extra_id')->nullable();
            $table->string('data_aprovacao_extra')->nullable();
            $table->string('obs_aprovacao_extra')->nullable();
            $table->string('status_aprovacao_extra')->nullable();
            $table->unsignedBigInteger('rh_aprovacao_id')->nullable();
            $table->string('data_aprovacao_rh')->nullable();
            $table->string('obs_rh')->nullable();
            $table->string('status_aprovacao_rh')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->repository = new EloquentRequisicaoVagaRepository;
    }

    #[Test]
    public function cria_atualiza_aprova_tres_etapas_e_isola_tenant_e_soft_delete(): void
    {
        DB::table('requisicao_vaga_custom_campos')->insert([
            'id' => 1,
            'empresa_id' => 10,
            'label' => 'Centro',
            'obrigatorio' => true,
            'ordem' => 1,
        ]);
        DB::table('requisicao_vaga_custom_campos')->insert([
            'id' => 2,
            'empresa_id' => 20,
            'label' => 'Outro',
            'obrigatorio' => true,
            'ordem' => 1,
        ]);
        DB::table('aprovacao_extra_configs')->insert([
            'empresa_id' => 10,
            'tipo_processo' => 'requisicao_vaga',
            'usuarios_autorizados' => json_encode([102]),
            'ativo' => true,
        ]);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $campos10 = $this->repository->listarCamposCustomizadosNoTenant($tenant10);
        $this->assertCount(1, $campos10);
        $this->assertSame(1, $campos10[0]->id());

        $this->assertTrue($this->repository->configuracaoAprovacaoExtraAtiva($tenant10));
        $this->assertFalse($this->repository->configuracaoAprovacaoExtraAtiva($tenant20));
        $this->assertTrue($this->repository->usuarioPodeAprovarExtra($tenant10, 102));
        $this->assertFalse($this->repository->usuarioPodeAprovarExtra($tenant10, 999));

        $id10 = $this->repository->criarRequisicao($tenant10, 101, ['quantidade' => 2], ['1' => 'TI']);
        $id20 = $this->repository->criarRequisicao($tenant20, 201, ['quantidade' => 1], ['2' => 'Ops']);

        $this->repository->atualizarRequisicao($tenant10, $id10, ['quantidade' => 4], ['1' => 'Dados']);
        $this->assertSame(4, (int) DB::table('requisicao_vagas_movimentacao')->where('id', $id10)->value('quantidade'));

        $this->repository->registrarAprovacao($tenant10, $id10, EtapaAprovacaoRequisicaoVaga::GESTOR, DecisaoRequisicaoVaga::APROVADO, 101, 'Ok', '2026-12-19 10:00:00');
        $this->repository->registrarAprovacao($tenant10, $id10, EtapaAprovacaoRequisicaoVaga::EXTRA, DecisaoRequisicaoVaga::APROVADO, 102, 'Ok extra', '2026-12-19 11:00:00');
        $this->repository->registrarAprovacao($tenant10, $id10, EtapaAprovacaoRequisicaoVaga::RH, DecisaoRequisicaoVaga::APROVADO, 103, 'Ok rh', '2026-12-19 12:00:00');

        $estado = $this->repository->buscarEstadoAprovacaoNoTenant($tenant10, $id10);
        $this->assertNotNull($estado);
        $this->assertSame('aprovado', $estado->statusGestor());
        $this->assertSame('aprovado', $estado->statusExtra());
        $this->assertSame('aprovado', $estado->statusRh());

        // Cross-tenant bloqueado
        $this->assertNull($this->repository->buscarEstadoAprovacaoNoTenant($tenant10, $id20));

        // Notificador
        (new LaravelNotificadorRequisicaoVaga)->notificar($tenant10, $id10);
        Queue::assertPushed(JobNotificacaoRecursiva::class, 1);

        try {
            $this->repository->atualizarRequisicao($tenant10, $id20, ['quantidade' => 9], []);
            $this->fail('Esperava RequisicaoVagaNaoEncontradaException cross-tenant no update.');
        } catch (RequisicaoVagaNaoEncontradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Soft delete respeitado
        DB::table('requisicao_vagas_movimentacao')->where('id', $id10)->update(['deleted_at' => now()]);
        $this->assertNull($this->repository->buscarEstadoAprovacaoNoTenant($tenant10, $id10));

        $this->expectException(RequisicaoVagaNaoEncontradaException::class);
        $this->repository->registrarAprovacao($tenant10, $id10, EtapaAprovacaoRequisicaoVaga::GESTOR, DecisaoRequisicaoVaga::REPROVADO, 101, null, '2026-12-19 13:00:00');
    }
}
