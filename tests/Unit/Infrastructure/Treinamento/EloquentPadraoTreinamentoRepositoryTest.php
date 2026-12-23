<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Treinamento;

use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoNaoEncontradoException;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;
use App\Infrastructure\Treinamento\EloquentPadraoTreinamentoRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentPadraoTreinamentoRepositoryTest extends TestCase
{
    private EloquentPadraoTreinamentoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::create('carteiras_treinamento', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id')->nullable();
            $table->string('nome');
            $table->string('slug');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('etiquetas_bloqueio', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id')->nullable();
            $table->string('nome');
            $table->string('slug');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('cliente_filials', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->json('dados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('vencimentos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id')->nullable();
            $table->string('label');
            $table->boolean('ativo')->default(true);
        });

        Schema::create('padroes_treinamento', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('nome');
            $table->string('slug');
            $table->boolean('ativo')->default(true);
            $table->boolean('tem_carteira')->default(false);
            $table->unsignedInteger('carteira_treinamento_id')->nullable();
            $table->boolean('tem_etiqueta_bloqueio')->default(false);
            $table->unsignedInteger('etiqueta_bloqueio_id')->nullable();
            $table->timestamps();
        });

        Schema::create('padrao_treinamento_lotacao', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('padrao_treinamento_id');
            $table->boolean('is_matriz')->default(false);
            $table->unsignedInteger('cliente_filial_id')->nullable();
            $table->string('lotacao_key');
            $table->timestamps();
        });

        Schema::create('padrao_treinamento_vencimento', function (Blueprint $table) {
            $table->unsignedInteger('padrao_treinamento_id');
            $table->unsignedInteger('vencimento_id');
        });

        $this->repository = new EloquentPadraoTreinamentoRepository;
    }

    #[Test]
    public function crud_e_filtros_de_visibilidade_funcionam_sem_auth_e_isolam_tenants(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        DB::table('carteiras_treinamento')->insert(['id' => 1, 'empresa_id' => null, 'nome' => 'Global', 'slug' => 'global']);
        DB::table('carteiras_treinamento')->insert(['id' => 2, 'empresa_id' => 10, 'nome' => 'E10', 'slug' => 'e10']);
        DB::table('carteiras_treinamento')->insert(['id' => 3, 'empresa_id' => 20, 'nome' => 'E20', 'slug' => 'e20']);

        DB::table('etiquetas_bloqueio')->insert(['id' => 1, 'empresa_id' => null, 'nome' => 'Global', 'slug' => 'global']);
        DB::table('etiquetas_bloqueio')->insert(['id' => 2, 'empresa_id' => 20, 'nome' => 'E20', 'slug' => 'e20']);

        DB::table('cliente_filials')->insert(['id' => 11, 'empresa_id' => 10, 'ativo' => true, 'deleted_at' => null]);
        DB::table('cliente_filials')->insert(['id' => 12, 'empresa_id' => 10, 'ativo' => false, 'deleted_at' => null]);
        DB::table('cliente_filials')->insert(['id' => 13, 'empresa_id' => 10, 'ativo' => true, 'deleted_at' => now()]);
        DB::table('cliente_filials')->insert(['id' => 21, 'empresa_id' => 20, 'ativo' => true, 'deleted_at' => null]);

        DB::table('vencimentos')->insert(['id' => 31, 'empresa_id' => 10, 'label' => 'NR10']);
        DB::table('vencimentos')->insert(['id' => 32, 'empresa_id' => 20, 'label' => 'NR35']);

        $this->assertTrue($this->repository->carteiraVisivelNoTenant($tenant10, 1));
        $this->assertTrue($this->repository->carteiraVisivelNoTenant($tenant10, 2));
        $this->assertFalse($this->repository->carteiraVisivelNoTenant($tenant10, 3));

        $this->assertTrue($this->repository->etiquetaVisivelNoTenant($tenant10, 1));
        $this->assertFalse($this->repository->etiquetaVisivelNoTenant($tenant10, 2));

        $this->assertSame([], $this->repository->filtrarFiliaisAtivasDoTenant($tenant10, []));
        $this->assertSame([11], $this->repository->filtrarFiliaisAtivasDoTenant($tenant10, [11, 12, 13, 21]));

        $this->assertSame([], $this->repository->filtrarVencimentosDoTenant($tenant10, []));
        $this->assertSame([31], $this->repository->filtrarVencimentosDoTenant($tenant10, [31, 32]));

        $dados = DadosPadraoTreinamento::criar(
            'Padrão Matriz',
            true,
            true,
            2,
            true,
            1,
            [['is_matriz' => true], ['is_matriz' => false, 'cliente_filial_id' => 11]],
            [31],
        );

        $id = $this->repository->criar($tenant10, $dados, 'padrao-matriz');
        $this->assertTrue($this->repository->existeNoTenant($tenant10, $id));
        $this->assertFalse($this->repository->existeNoTenant($tenant20, $id));
        $this->assertTrue($this->repository->slugExisteNoTenant($tenant10, 'padrao-matriz'));
        $this->assertFalse($this->repository->slugExisteNoTenant($tenant20, 'padrao-matriz'));
        $this->assertSame(2, DB::table('padrao_treinamento_lotacao')->where('padrao_treinamento_id', $id)->count());
        $this->assertSame(1, DB::table('padrao_treinamento_vencimento')->where('padrao_treinamento_id', $id)->count());

        // Atualizar no tenant 10 preserva slug e substitui lotações/vencimentos
        $dadosNovos = DadosPadraoTreinamento::criar('Novo Nome', false, false, null, false, null, [['is_matriz' => true]], []);
        $this->repository->atualizar($tenant10, $id, $dadosNovos);
        $row = DB::table('padroes_treinamento')->where('id', $id)->first();
        $this->assertSame('Novo Nome', $row->nome);
        $this->assertSame('padrao-matriz', $row->slug);
        $this->assertSame(1, DB::table('padrao_treinamento_lotacao')->where('padrao_treinamento_id', $id)->count());
        $this->assertSame(0, DB::table('padrao_treinamento_vencimento')->where('padrao_treinamento_id', $id)->count());

        // Cross-tenant update bloqueado
        $this->expectException(PadraoTreinamentoNaoEncontradoException::class);
        $this->repository->atualizar($tenant20, $id, $dadosNovos);
    }
}
