<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PapeisController;
use App\Http\Requests\Admin\StorePapelRequest;
use App\Http\Requests\Admin\UpdatePapelRequest;
use App\Models\Papel;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PapeisMultiTenantTest extends TestCase
{
    private PapeisController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Gate::before(static fn () => true);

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
            $table->string('login')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id')->nullable();
            $table->unsignedInteger('grupo_id')->nullable();
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        $this->controller = app(PapeisController::class);
    }

    #[Test]
    public function store_update_ativa_desativa_destroy_e_atualizar_isolam_tenant(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'Admin 10');
        $user20 = $this->criarUsuario(201, 20, 'Admin 20');

        DB::table('habilidades')->insert(['id' => 1, 'nome' => 'usuario_alterar-senha', 'descricao' => 'Senha']);
        DB::table('habilidades')->insert(['id' => 2, 'nome' => 'cadastro_cargo', 'descricao' => 'Cargo']);
        DB::table('habilidades')->insert(['id' => 3, 'nome' => 'administracao_clientes', 'descricao' => 'Admin Global']);

        $master10 = DB::table('papeis')->insertGetId([
            'nome' => 'Master 10',
            'descricao' => 'Master',
            'empresa_id' => 10,
            'ativo' => true,
            'master' => true,
        ]);
        DB::table('papeis_habilidades')->insert(['papel_id' => $master10, 'habilidade_id' => 2]);

        $this->actingAs($user10);

        // 1. Store com tentativa de escalação (habilidade 3 fora do teto)
        $storeReq = $this->criarStoreRequest([
            'nome' => 'Equipe RH',
            'descricao' => 'Perfil de RH',
            'ativo' => true,
            'listaDeHabilidades' => [
                ['id' => 2, 'acesso' => true],
                ['id' => 3, 'acesso' => true],
            ],
        ]);
        $this->assertSame(201, $this->controller->store($storeReq)->getStatusCode());

        $papel = Papel::query()->where('nome', 'Equipe RH')->firstOrFail();
        $this->assertSame(10, (int) $papel->empresa_id);
        $this->assertFalse((bool) $papel->master);
        $habs = DB::table('papeis_habilidades')->where('papel_id', $papel->id)->pluck('habilidade_id')->all();
        $this->assertContains(1, $habs);
        $this->assertContains(2, $habs);
        $this->assertNotContains(3, $habs);

        // 2. Atualizar lista retorna contagem agregada de usuários do tenant
        DB::table('users')->where('id', 101)->update(['grupo_id' => $papel->id]);
        $listaResp = $this->controller->atualizar(Request::create('/papeis/atualizar', 'POST', ['porPagina' => 10]));
        $dados = $listaResp->getData(true);
        $this->assertSame(1, $dados['total']);
        $this->assertSame(1, $dados['dados']['itens'][0]['usuariosVinculados']);

        // 3. Tenant 20 recebe 404 em ativaDesativa, update e destroy sobre Papel do Tenant 10
        $this->actingAs($user20);
        foreach ([
            fn () => $this->controller->ativaDesativa($papel),
            fn () => $this->controller->destroy($papel),
            fn () => $this->controller->update($this->criarUpdateRequest(['nome' => 'Hijack', 'descricao' => 'Hijack', 'ativo' => true]), $papel),
        ] as $call) {
            try {
                $call();
                $this->fail('Esperava HttpException 404 cross-tenant.');
            } catch (HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }

        // 4. Tenant 10 atualiza, alterna e exclui com sucesso
        $this->actingAs($user10);
        $this->assertSame(
            201,
            $this->controller->update($this->criarUpdateRequest([
                'nome' => 'Equipe RH Atualizada',
                'descricao' => 'Perfil atualizado',
                'ativo' => true,
                'listaDeHabilidades' => [['id' => 2, 'acesso' => true]],
            ]), $papel)->getStatusCode()
        );
        $toggleResp = $this->controller->ativaDesativa($papel);
        $this->assertFalse($toggleResp->getData(true)['ativo']);

        $this->controller->destroy($papel);
        $this->assertNull(Papel::query()->find($papel->id));
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function criarStoreRequest(array $dados): StorePapelRequest
    {
        $request = StorePapelRequest::create('/papeis', 'POST', $dados);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        return $request;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function criarUpdateRequest(array $dados): UpdatePapelRequest
    {
        $request = UpdatePapelRequest::create('/papeis/1', 'PUT', $dados);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        return $request;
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
