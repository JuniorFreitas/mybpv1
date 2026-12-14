<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Http\Requests\Cadastros\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UsuarioIdorTenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
        Gate::define('usuario_usuarios_update', fn () => true);
        Gate::define('usuario_usuarios_delete', fn () => true);
    }

    public function testAssertUsuarioGerenciavelBloqueiaCrossTenant(): void
    {
        $ator = $this->criarUsuario(1, 10);
        $alvo = $this->criarUsuario(2, 20);
        $this->actingAs($ator);

        $method = new \ReflectionMethod(UserController::class, 'assertUsuarioGerenciavel');
        $method->setAccessible(true);

        try {
            $method->invoke(app(UserController::class), $alvo);
            $this->fail('Esperava 404 cross-tenant');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function testDadosSegurosAtualizacaoIgnoraPasswordApiTokenEEmpresaId(): void
    {
        $ator = $this->criarUsuario(1, 10);
        $alvo = $this->criarUsuario(2, 10, [
            'password' => bcrypt('senha-original'),
            'login' => 'alvo@example.com',
            'api_token' => 'token-original',
        ]);
        $this->actingAs($ator);

        // Evita email:dns (indisponível no container de teste).
        $request = new class extends UpdateUserRequest {
            public function validated($key = null, $default = null)
            {
                $dados = [
                    'nome' => 'Alvo Atualizado',
                    'login' => 'alvo@example.com',
                    'ativo' => true,
                    'tipo' => 'ADMINISTRADOR',
                ];

                return $key !== null ? ($dados[$key] ?? $default) : $dados;
            }

            public function safe(?array $keys = null)
            {
                return new class($this->validated()) {
                    public function __construct(private array $dados) {}
                    public function only(array $keys): array
                    {
                        return array_intersect_key($this->dados, array_flip($keys));
                    }
                };
            }
        };
        $request->replace([
            'nome' => 'Alvo Atualizado',
            'login' => 'alvo@example.com',
            'ativo' => true,
            'tipo' => 'ADMINISTRADOR',
            'empresa_id' => 100,
            'grupo_id' => 1,
            'password' => 'hash-atacante',
            'api_token' => 'token-vazado',
        ]);
        $request->setUserResolver(fn () => $ator);
        $request->setContainer(app());

        $method = new \ReflectionMethod(UserController::class, 'dadosSegurosAtualizacaoUsuario');
        $method->setAccessible(true);
        $dados = $method->invoke(app(UserController::class), $request, $alvo);

        $this->assertSame(10, (int) $dados['empresa_id']);
        $this->assertSame('Alvo Atualizado', $dados['nome']);
        $this->assertArrayNotHasKey('password', $dados);
        $this->assertArrayNotHasKey('api_token', $dados);
        $this->assertSame(1, (int) $dados['grupo_id']);
    }

    public function testAtivaDesativaBloqueiaCrossTenant(): void
    {
        $ator = $this->criarUsuario(1, 10);
        $this->criarUsuario(2, 20, ['ativo' => true]);
        $this->actingAs($ator);

        $request = Request::create('/g/usuarios/ativa-desativa', 'POST', ['id' => 2]);
        $request->setUserResolver(fn () => $ator);

        $controller = app(UserController::class);

        try {
            $controller->ativaDesativa($request);
            $this->fail('Esperava 404 cross-tenant');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function testMybpPodeGerenciarOutroTenant(): void
    {
        $ator = $this->criarUsuario(1, User::MYBP_EMPRESA_ID);
        $alvo = $this->criarUsuario(2, 20);
        $this->actingAs($ator);

        $method = new \ReflectionMethod(UserController::class, 'assertUsuarioGerenciavel');
        $method->setAccessible(true);
        $method->invoke(app(UserController::class), $alvo);

        $this->assertTrue(true);
    }

    private function criarUsuario(int $id, int $empresaId, array $extras = []): User
    {
        $dados = array_merge([
            'id' => $id,
            'nome' => "User {$id}",
            'login' => "user{$id}@example.com",
            'password' => bcrypt('secret'),
            'tipo' => 'ADMINISTRADOR',
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
            'grupo_id' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ], $extras);

        DB::table('users')->insert($dados);

        return User::withoutGlobalScopes()->findOrFail($id);
    }

    private function garantirTabelas(): void
    {
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('temp')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->unsignedBigInteger('grupo_cloud_id')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
