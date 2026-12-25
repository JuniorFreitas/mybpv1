<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\PapeisController;
use App\Http\Controllers\UserController;
use App\Http\Requests\Cadastros\StoreUserRequest;
use App\Models\Papel;
use App\Models\User;
use App\Tenant\Observers\EmpresaObserver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UsuarioPapelTenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->garantirTabelas();
    }

    public function test_cliente_nao_gerencia_usuario_de_outra_empresa(): void
    {
        $this->actingAs($this->usuario(10));

        $this->assertStatusGerenciavel(404, $this->alvo(20, User::ADMINISTRADOR));
    }

    public function test_cliente_nao_gerencia_usuario_suporte_da_propria_empresa(): void
    {
        $this->actingAs($this->usuario(10));

        $this->assertStatusGerenciavel(404, $this->alvo(10, User::SUPORTE));
    }

    public function test_cliente_gerencia_usuario_comum_da_propria_empresa(): void
    {
        $this->actingAs($this->usuario(10));

        $this->assertStatusGerenciavel(null, $this->alvo(10, User::FUNCIONARIO));
    }

    public function test_mybp_gerencia_usuario_de_qualquer_empresa_exceto_candidato(): void
    {
        $this->actingAs($this->usuario(User::MYBP_EMPRESA_ID));

        $this->assertStatusGerenciavel(null, $this->alvo(20, User::SUPORTE));
        $this->assertStatusGerenciavel(404, $this->alvo(20, User::CANDIDATO));
    }

    public function test_cadastro_de_cliente_ignora_empresa_do_payload(): void
    {
        $this->criarPapel(1, 10, false);
        $this->criarPapel(2, 20, false);
        $request = $this->storeRequest($this->usuario(10), [
            'empresa_id' => 20,
            'grupo_id' => 2,
            'tipo' => User::ADMINISTRADOR,
        ]);

        $this->assertSame(10, (int) $request->input('empresa_id'));
        $this->assertTrue($this->validar($request)->errors()->has('grupo_id'));
    }

    public function test_cliente_nao_atribui_grupo_master_nem_tipo_gerencial(): void
    {
        $this->criarPapel(3, 10, true);
        $request = $this->storeRequest($this->usuario(10), [
            'grupo_id' => 3,
            'tipo' => User::SUPORTE,
        ]);

        $erros = $this->validar($request)->errors();
        $this->assertTrue($erros->has('grupo_id'));
        $this->assertTrue($erros->has('tipo'));
    }

    public function test_cliente_cadastra_com_grupo_da_propria_empresa(): void
    {
        $this->criarPapel(4, 10, false);
        $request = $this->storeRequest($this->usuario(10), [
            'grupo_id' => 4,
            'tipo' => User::GESTOR,
        ]);

        $validator = $this->validar($request);
        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }

    public function test_papel_de_outra_empresa_ou_master_retorna_404(): void
    {
        $this->actingAs($this->usuario(10));

        $this->assertStatusPapel(404, $this->papel(20, false));
        $this->assertStatusPapel(404, $this->papel(10, true));
        $this->assertStatusPapel(null, $this->papel(10, false));
    }

    public function test_observer_nao_muda_empresa_em_atualizacao(): void
    {
        $this->actingAs($this->usuario(User::MYBP_EMPRESA_ID));
        $papel = $this->papel(20, false);
        $papel->syncOriginal();
        $papel->empresa_id = 99;

        (new EmpresaObserver())->updating($papel);

        $this->assertSame(20, (int) $papel->empresa_id);
    }

    public function test_fila_esquece_usuario_autenticado_apos_job(): void
    {
        $this->actingAs($this->usuario(10));
        $this->assertTrue(auth()->check());

        event(new \Illuminate\Queue\Events\JobProcessed('sync', $this->createMock(\Illuminate\Contracts\Queue\Job::class)));

        $this->assertFalse(auth()->check());
    }

    private function assertStatusGerenciavel(?int $esperado, User $alvo): void
    {
        $this->assertStatus($esperado, app(UserController::class), 'garantirUsuarioGerenciavel', $alvo);
    }

    private function assertStatusPapel(?int $esperado, Papel $papel): void
    {
        $this->assertStatus($esperado, app(PapeisController::class), 'garantirPapelDaEmpresa', $papel);
    }

    private function assertStatus(?int $esperado, object $controller, string $metodo, $argumento): void
    {
        $method = new \ReflectionMethod($controller, $metodo);
        $method->setAccessible(true);

        try {
            $method->invoke($controller, $argumento);
            $this->assertNull($esperado, "Esperava {$esperado}");
        } catch (HttpException $e) {
            $this->assertSame($esperado, $e->getStatusCode());
        }
    }

    private function storeRequest(User $ator, array $dados): StoreUserRequest
    {
        $request = StoreUserRequest::create('/usuarios', 'POST', array_merge([
            'nome' => 'Fulano',
            'login' => 'fulano@example.com',
            'ativo' => 1,
        ], $dados));
        $request->setContainer($this->app);
        $request->setUserResolver(fn () => $ator);

        $prepare = new \ReflectionMethod($request, 'prepareForValidation');
        $prepare->setAccessible(true);
        $prepare->invoke($request);

        return $request;
    }

    private function validar(StoreUserRequest $request): \Illuminate\Validation\Validator
    {
        return Validator::make($request->all(), Arr::except($request->rules(), ['login']));
    }

    private function usuario(int $empresaId): User
    {
        $user = new User([
            'nome' => 'Ator',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => true,
            'empresa_id' => $empresaId,
        ]);
        $user->id = 5000 + $empresaId;

        return $user;
    }

    private function alvo(int $empresaId, string $tipo): User
    {
        $user = new User(['nome' => 'Alvo', 'tipo' => $tipo, 'empresa_id' => $empresaId]);
        $user->id = 6000 + $empresaId;

        return $user;
    }

    private function papel(int $empresaId, bool $master): Papel
    {
        $papel = new Papel(['nome' => 'Grupo', 'empresa_id' => $empresaId, 'master' => $master]);
        $papel->id = 7000 + $empresaId;

        return $papel;
    }

    private function criarPapel(int $id, int $empresaId, bool $master): void
    {
        DB::table('papeis')->updateOrInsert(
            ['id' => $id],
            ['nome' => 'Grupo ' . $id, 'empresa_id' => $empresaId, 'master' => $master]
        );
    }

    private function garantirTabelas(): void
    {
        if (!Schema::hasTable('papeis')) {
            Schema::create('papeis', function (Blueprint $table) {
                $table->id();
                $table->string('nome')->nullable();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->boolean('master')->default(false);
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('grupo_clouds')) {
            Schema::create('grupo_clouds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->nullable();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->softDeletes();
            });
        }
    }
}
