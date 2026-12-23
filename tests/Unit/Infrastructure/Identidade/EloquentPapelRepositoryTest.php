<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Identidade;

use App\Domain\Identidade\Exceptions\PapelMasterProtegidoException;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Identidade\EloquentPapelRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentPapelRepositoryTest extends TestCase
{
    private EloquentPapelRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::create('habilidades', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('descricao')->nullable();
        });

        Schema::create('papeis', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('descricao')->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('empresa_id');
            $table->boolean('ativo')->default(true);
            $table->boolean('master')->default(false);
        });

        Schema::create('papeis_habilidades', function (Blueprint $table) {
            $table->unsignedInteger('papel_id');
            $table->unsignedInteger('habilidade_id');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('grupo_id')->nullable();
            $table->softDeletes();
        });

        $this->repository = new EloquentPapelRepository;
    }

    #[Test]
    public function crud_teto_master_contagem_e_isolamento_funcionam_sem_auth(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        DB::table('habilidades')->insert(['id' => 1, 'nome' => 'usuario_alterar-senha', 'descricao' => 'Senha']);
        DB::table('habilidades')->insert(['id' => 2, 'nome' => 'cadastro_cargo', 'descricao' => 'Cargo']);

        // Sem master no tenant 20 -> lista vazia
        $this->assertSame([], $this->repository->listarIdsHabilidadesDoMasterNoTenant($tenant20));

        // Master no tenant 10
        $masterId = DB::table('papeis')->insertGetId([
            'nome' => 'Master 10',
            'descricao' => 'Master',
            'empresa_id' => 10,
            'ativo' => true,
            'master' => true,
        ]);
        DB::table('papeis_habilidades')->insert(['papel_id' => $masterId, 'habilidade_id' => 2]);

        $this->assertSame([2], $this->repository->listarIdsHabilidadesDoMasterNoTenant($tenant10));
        $this->assertSame(1, $this->repository->buscarIdHabilidadePorNome('usuario_alterar-senha'));

        // Criar no tenant 10
        $papelId = $this->repository->criarComHabilidades(
            $tenant10,
            DadosPapel::criar('Analista', 'Acesso RH', true),
            [1, 2],
        );

        $this->assertNotNull($this->repository->buscarPorIdNoTenant($tenant10, $papelId));
        $this->assertNull($this->repository->buscarPorIdNoTenant($tenant20, $papelId));

        // Contagem sem N+1 e ignorando soft-deleted / outro tenant
        $this->assertSame([], $this->repository->contarUsuariosVinculadosPorPapel($tenant10, []));
        DB::table('users')->insert(['nome' => 'U1', 'empresa_id' => 10, 'grupo_id' => $papelId, 'deleted_at' => null]);
        DB::table('users')->insert(['nome' => 'U2', 'empresa_id' => 10, 'grupo_id' => $papelId, 'deleted_at' => now()]);
        DB::table('users')->insert(['nome' => 'U3', 'empresa_id' => 20, 'grupo_id' => $papelId, 'deleted_at' => null]);
        $this->assertSame([$papelId => 1], $this->repository->contarUsuariosVinculadosPorPapel($tenant10, [$papelId]));

        // Atualizar e alternar
        $this->repository->atualizarComHabilidades(
            $tenant10,
            $papelId,
            DadosPapel::criar('Analista Sr', 'Acesso completo RH', true),
            [1],
        );
        $this->assertSame('Analista Sr', DB::table('papeis')->where('id', $papelId)->value('nome'));
        $this->assertFalse($this->repository->alternarAtivo($tenant10, $papelId));

        // Bloqueios de master e cross-tenant
        try {
            $this->repository->alternarAtivo($tenant10, $masterId);
            $this->fail('Deveria bloquear alteração de master.');
        } catch (PapelMasterProtegidoException) {
            $this->assertTrue(true);
        }

        try {
            $this->repository->excluir($tenant20, $papelId);
            $this->fail('Deveria bloquear exclusão cross-tenant.');
        } catch (PapelNaoEncontradoException) {
            $this->assertTrue(true);
        }

        // Excluir no tenant 10
        $this->repository->excluir($tenant10, $papelId);
        $this->assertNull($this->repository->buscarPorIdNoTenant($tenant10, $papelId));
        $this->assertSame(0, DB::table('papeis_habilidades')->where('papel_id', $papelId)->count());
    }
}
