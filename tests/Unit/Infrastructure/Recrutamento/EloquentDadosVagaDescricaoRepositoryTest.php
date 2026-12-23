<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Recrutamento;

use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Recrutamento\EloquentDadosVagaDescricaoRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentDadosVagaDescricaoRepositoryTest extends TestCase
{
    private EloquentDadosVagaDescricaoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::dropIfExists('vagas');
        Schema::dropIfExists('cbos');
        Schema::dropIfExists('cbo_familias');
        Schema::dropIfExists('categoria_vagas');
        Schema::dropIfExists('municipios');
        Schema::dropIfExists('cliente_configs');

        Schema::create('categoria_vagas', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('cbo_familias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo');
            $table->string('titulo');
            $table->text('descricao_sumaria')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('cbos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo');
            $table->string('titulo');
            $table->string('codigo_familia')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('vagas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->unsignedBigInteger('cbo_id')->nullable();
            $table->string('nome');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('uf');
            $table->boolean('capital')->default(false);
        });
        Schema::create('cliente_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->boolean('descricao_vaga_ia_habilitada')->default(false);
            $table->timestamps();
        });

        $this->repository = new EloquentDadosVagaDescricaoRepository;
    }

    #[Test]
    public function busca_fatos_isolado_por_tenant_e_verifica_flag_ia(): void
    {
        DB::table('cbo_familias')->insert([
            'id' => 1,
            'codigo' => '3171',
            'titulo' => 'TI',
            'descricao_sumaria' => 'Desenvolve sistemas.',
            'ativo' => true,
        ]);
        DB::table('cbos')->insert([
            'id' => 2,
            'codigo' => '317110',
            'titulo' => 'Programador',
            'codigo_familia' => '3171',
            'ativo' => true,
        ]);
        DB::table('vagas')->insert([
            'id' => 10,
            'empresa_id' => 10,
            'cbo_id' => 2,
            'nome' => 'Dev PHP',
            'ativo' => true,
        ]);
        DB::table('vagas')->insert([
            'id' => 20,
            'empresa_id' => 20,
            'cbo_id' => 2,
            'nome' => 'Dev Tenant 20',
            'ativo' => true,
        ]);
        DB::table('municipios')->insert([
            'id' => 5,
            'nome' => 'Curitiba',
            'uf' => 'PR',
            'capital' => true,
        ]);
        DB::table('cliente_configs')->insert([
            'cliente_id' => 10,
            'descricao_vaga_ia_habilitada' => true,
        ]);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $fatos = $this->repository->buscarFatosNoTenant($tenant10, 10, 5, 'Dev Pleno');
        $this->assertNotNull($fatos);
        $this->assertSame([
            'titulo_vaga' => 'Dev Pleno',
            'cargo' => 'Dev PHP',
            'cbo' => 'Programador',
            'resumo_ocupacao' => 'Desenvolve sistemas.',
            'cidade' => 'Curitiba',
            'uf' => 'PR',
        ], $fatos->toArrayFiltrado());

        // Bloqueio cross-tenant
        $this->assertNull($this->repository->buscarFatosNoTenant($tenant10, 20, 5, null));
        $this->assertTrue($this->repository->empresaHabilitouIa($tenant10));
        $this->assertFalse($this->repository->empresaHabilitouIa($tenant20));
    }
}
