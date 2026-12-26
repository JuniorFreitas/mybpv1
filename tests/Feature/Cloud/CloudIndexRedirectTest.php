<?php

namespace Tests\Feature\Cloud;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * GET /g/cloud deve abrir um Cloud autorizado, sem renderizar a view sem $cloud.
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class CloudIndexRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
        $this->withoutMiddleware();
        Gate::define('cloud', fn () => true);
    }

    public function test_index_redireciona_para_o_primeiro_cloud_ativo_do_usuario(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $cloudId = $this->inserirCloud(10, 'BP HUB', 'bp-hub', true);
        $this->vincularCloud($user->id, $cloudId);
        $inativoId = $this->inserirCloud(10, 'Arquivo Morto', 'arquivo-morto', false);
        $this->vincularCloud($user->id, $inativoId);

        $this->get('/g/cloud')
            ->assertRedirect(route('g.cloud.cloud.single', ['slug' => 'bp-hub']));
    }

    public function test_index_com_apenas_cloud_inativo_retorna_404(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $inativoId = $this->inserirCloud(10, 'Arquivo Morto', 'arquivo-morto', false);
        $this->vincularCloud($user->id, $inativoId);

        $this->get('/g/cloud')->assertStatus(404);
    }

    public function test_index_sem_cloud_autorizado_retorna_404(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCloud(10, 'Sem Acesso', 'sem-acesso', true);

        $this->get('/g/cloud')->assertStatus(404);
    }

    public function test_index_nao_redireciona_para_cloud_de_outra_empresa(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $cloudOutraEmpresa = $this->inserirCloud(20, 'Cloud Alheio', 'cloud-alheio', true);
        $this->vincularCloud($user->id, $cloudOutraEmpresa);

        $this->get('/g/cloud')->assertStatus(404);
    }

    public function test_index_prefere_cloud_da_propria_empresa_mesmo_vinculado_a_outra(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $cloudOutraEmpresa = $this->inserirCloud(20, 'AAA Cloud Alheio', 'cloud-alheio', true);
        $this->vincularCloud($user->id, $cloudOutraEmpresa);
        $cloudLocal = $this->inserirCloud(10, 'ZZZ Cloud Local', 'cloud-local', true);
        $this->vincularCloud($user->id, $cloudLocal);

        $this->get('/g/cloud')
            ->assertRedirect(route('g.cloud.cloud.single', ['slug' => 'cloud-local']));
    }

    private function criarUsuario(int $empresaId): User
    {
        $id = DB::table('users')->insertGetId([
            'nome' => 'Usuario Cloud',
            'login' => 'cloud' . $empresaId . '@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'temp' => 0,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function inserirCloud(int $empresaId, string $nome, string $slug, bool $ativo): int
    {
        return (int) DB::table('clouds')->insertGetId([
            'empresa_id' => $empresaId,
            'nome' => $nome,
            'slug' => $slug,
            'ativo' => $ativo ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function vincularCloud(int $userId, int $cloudId): void
    {
        DB::table('user_clouds')->insert([
            'user_id' => $userId,
            'cloud_id' => $cloudId,
        ]);
    }

    private function garantirTabelas(): void
    {
        Schema::dropIfExists('user_clouds');
        Schema::dropIfExists('clouds');
        Schema::dropIfExists('activity_log');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('temp')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clouds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('nome');
            $table->string('slug')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('user_clouds', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('cloud_id');
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }
}
