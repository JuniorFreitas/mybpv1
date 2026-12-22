<?php

namespace Tests\Feature;

use App\Http\Controllers\PublicoController;
use App\Http\Controllers\UserController;
use App\Models\Arquivo;
use App\Models\User;
use App\Models\Vaga;
use App\Scopes\ScopeEmpresa;
use App\Services\Preadmissao\AnexoPreAdmissaoAcessoService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Suíte regressiva dos controles IDOR/BOLA entregues na auditoria 2026-12-14.
 * Cobre: mesma empresa, cross-tenant, master MyBP, catálogo público, anexo pré-admissão,
 * e cenários com/sem filial no catálogo de centros de custo.
 */
class SegurancaIdorRegressaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
        Gate::define('usuario_usuarios_update', fn () => true);
        Gate::define('usuario_usuarios_delete', fn () => true);
    }

    public function testMesmaEmpresaPodeGerenciarColega(): void
    {
        $ator = $this->criarUsuario(1, 10);
        $colega = $this->criarUsuario(2, 10);
        $this->actingAs($ator);

        $this->assertUsuarioGerenciavel($colega);
        $this->assertTrue(true);
    }

    public function testCrossTenantBloqueiaEditDestroyEAtivaDesativa(): void
    {
        $ator = $this->criarUsuario(1, 10);
        $outro = $this->criarUsuario(2, 20);
        $this->actingAs($ator);

        $this->assertAbortStatus(404, fn () => $this->assertUsuarioGerenciavel($outro));

        $controller = app(UserController::class);
        $this->assertAbortStatus(404, fn () => $controller->destroy($outro));

        $request = Request::create('/g/usuarios/ativa-desativa', 'POST', ['id' => 2]);
        $request->setUserResolver(fn () => $ator);
        $this->assertAbortStatus(404, fn () => $controller->ativaDesativa($request));
    }

    public function testMybpMasterPodeGerenciarQualquerTenant(): void
    {
        $master = $this->criarUsuario(1, User::MYBP_EMPRESA_ID);
        $alvo = $this->criarUsuario(2, 20);
        $this->actingAs($master);

        $this->assertUsuarioGerenciavel($alvo);
        $this->assertTrue(true);
    }

    public function testPublicoListaVagasExigeAuthEIsolaTenant(): void
    {
        $this->seedCliente(10, true);
        $this->seedCliente(20, true);
        Vaga::withoutGlobalScopes()->create(['nome' => 'Vaga A', 'ativo' => true, 'empresa_id' => 10]);
        Vaga::withoutGlobalScopes()->create(['nome' => 'Vaga B', 'ativo' => true, 'empresa_id' => 20]);

        $this->getJson('/publico/lista-vagas')->assertStatus(401);

        $this->actingAs($this->criarUsuario(1, 10));
        $nomes = collect($this->getJson('/publico/lista-vagas')->assertOk()->json('vagas'))->pluck('nome');
        $this->assertTrue($nomes->contains('Vaga A'));
        $this->assertFalse($nomes->contains('Vaga B'));

        // Tentativa de forçar outro tenant via query
        $nomes2 = collect($this->getJson('/publico/lista-vagas?empresa_id=20')->assertOk()->json('vagas'))->pluck('nome');
        $this->assertFalse($nomes2->contains('Vaga B'));
        $this->assertTrue($nomes2->contains('Vaga A'));
    }

    public function testPublicoCentroCustoSemFilial(): void
    {
        $this->seedCliente(10, true);
        $this->seedCentroCusto(100, 10, 'CC Matriz', true);
        // Sem linhas em centro_custo_filials / cliente_filials

        $this->actingAs($this->criarUsuario(1, 10));
        $request = Request::create('/publico/centro-custos', 'POST');
        $request->setUserResolver(fn () => auth()->user());

        $payload = app(PublicoController::class)->listaCentroCusto($request);
        $centros = collect($payload['centro_custos'] ?? $payload);
        $this->assertNotEmpty($centros);
        $primeiro = $centros->first();
        $this->assertSame(100, (int) $primeiro->id);
        $this->assertTrue($primeiro->Filiais->isEmpty());
    }

    public function testPublicoCentroCustoComFilial(): void
    {
        $this->seedCliente(10, true);
        $this->seedFilial(501, 10, 'Filial Norte');
        $this->seedCentroCusto(101, 10, 'CC Filial', true);
        DB::table('centro_custo_filials')->insert([
            'id' => 1,
            'centro_custo_id' => 101,
            'cliente_filial_id' => 501,
            'empresa_id' => 10,
            'ativo' => true,
        ]);

        $this->actingAs($this->criarUsuario(1, 10));
        $request = Request::create('/publico/centro-custos', 'POST');
        $request->setUserResolver(fn () => auth()->user());

        $payload = app(PublicoController::class)->listaCentroCusto($request);
        $centros = collect($payload['centro_custos'] ?? $payload);
        $cc = $centros->firstWhere('id', 101);
        $this->assertNotNull($cc);
        $this->assertFalse($cc->Filiais->isEmpty());
        $this->assertSame(501, (int) $cc->Filiais->first()->cliente_filial_id);
    }

    public function testPublicoCentroCustoNaoVazaFilialDeOutroTenant(): void
    {
        $this->seedCliente(10, true);
        $this->seedCliente(20, true);
        $this->seedFilial(601, 20, 'Filial Outra Empresa');
        $this->seedCentroCusto(201, 20, 'CC Outro', true);
        DB::table('centro_custo_filials')->insert([
            'id' => 2,
            'centro_custo_id' => 201,
            'cliente_filial_id' => 601,
            'empresa_id' => 20,
            'ativo' => true,
        ]);
        $this->seedCentroCusto(110, 10, 'CC Próprio', true);

        $this->actingAs($this->criarUsuario(1, 10));
        $request = Request::create('/publico/centro-custos', 'POST', ['empresa_id' => 20]);
        $request->setUserResolver(fn () => auth()->user());

        $payload = app(PublicoController::class)->listaCentroCusto($request);
        $ids = collect($payload['centro_custos'] ?? $payload)->pluck('id')->map(fn ($id) => (int) $id);
        $this->assertTrue($ids->contains(110));
        $this->assertFalse($ids->contains(201));
    }

    public function testAnexoPreAdmissaoRejeitaChaveVaziaEArquivoDeOutraSessao(): void
    {
        $service = app(AnexoPreAdmissaoAcessoService::class);
        $request = Request::create('/documentos/1', 'PUT');
        $session = app('session')->driver();
        $session->put('acesso_publico_anexos', [
            'curriculos' => [10],
            'arquivos' => [99],
        ]);
        $request->setLaravelSession($session);

        $arquivoId = DB::table('arquivos')->insertGetId([
            'nome' => 'doc',
            'file' => 'x.pdf',
            'disco' => Arquivo::DISCO_DOCUMENTOS_PRE_ADMISSAO,
            'extensao' => '.pdf',
            'temporario' => true,
            'chave' => '',
            'quem_enviou' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertFalse($service->podeVincular($request, $arquivoId, '', 10));
        $this->assertFalse($service->podeVincular($request, $arquivoId, 'chave-secreta', 10));

        DB::table('arquivos')->where('id', $arquivoId)->update(['chave' => 'abc123']);
        $this->assertFalse($service->podeVincular($request, $arquivoId, 'abc123', 10), 'arquivo 99 na sessão, não este id');

        $session->put('acesso_publico_anexos', [
            'curriculos' => [10],
            'arquivos' => [$arquivoId],
        ]);
        $request->setLaravelSession($session);
        $this->assertTrue($service->podeVincular($request, $arquivoId, 'abc123', 10));
    }

    public function testScopeEmpresaLegadoFailClosedParaGuestHttp(): void
    {
        // PHPUnit roda em CLI; força o ramo HTTP do scope (como em request real).
        $ref = new \ReflectionProperty($this->app, 'isRunningInConsole');
        $ref->setAccessible(true);
        $ref->setValue($this->app, false);

        auth()->logout();

        $model = new class extends Model
        {
            protected $table = 'vagas';

            protected $casts = ['empresa_id' => 'int'];
        };

        $builder = $model->newQuery();
        (new ScopeEmpresa)->apply($builder, $model);

        $sql = strtolower($builder->toSql());
        $this->assertStringContainsString('0 = 1', $sql);

        $ref->setValue($this->app, true);
    }

    public function testScopeEmpresaLegadoFiltraPorEmpresaDoUsuario(): void
    {
        $this->actingAs($this->criarUsuario(1, 10));

        $model = new class extends Model
        {
            protected $table = 'vagas';

            protected $casts = ['empresa_id' => 'int'];
        };

        $builder = $model->newQuery();
        (new ScopeEmpresa)->apply($builder, $model);

        $sql = strtolower($builder->toSql());
        $this->assertStringContainsString('empresa_id', $sql);
        $this->assertStringNotContainsString('0 = 1', $sql);
    }

    private function assertUsuarioGerenciavel(User $usuario): void
    {
        $method = new \ReflectionMethod(UserController::class, 'assertUsuarioGerenciavel');
        $method->setAccessible(true);
        $method->invoke(app(UserController::class), $usuario);
    }

    private function assertAbortStatus(int $status, callable $fn): void
    {
        try {
            $fn();
            $this->fail("Esperava HTTP {$status}");
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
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

        if (! DB::table('users')->where('id', $id)->exists()) {
            DB::table('users')->insert($dados);
        }

        return User::withoutGlobalScopes()->findOrFail($id);
    }

    private function seedCliente(int $id, bool $ativo): void
    {
        if (DB::table('clientes')->where('id', $id)->exists()) {
            return;
        }
        DB::table('clientes')->insert([
            'id' => $id,
            'ativo' => $ativo,
            'razao_social' => "Empresa {$id}",
            'nome_fantasia' => "Empresa {$id}",
        ]);
    }

    private function seedFilial(int $id, int $empresaId, string $nome): void
    {
        DB::table('cliente_filials')->insert([
            'id' => $id,
            'empresa_id' => $empresaId,
            'ativo' => true,
            'dados' => json_encode([
                'razao_social' => $nome,
                'nome_fantasia' => $nome,
                'cnpj' => '00.000.000/0001-00',
            ]),
        ]);
    }

    private function seedCentroCusto(int $id, int $empresaId, string $label, bool $ativo): void
    {
        DB::table('centro_custos')->insert([
            'id' => $id,
            'empresa_id' => $empresaId,
            'label' => $label,
            'ativo' => $ativo,
        ]);
    }

    private function garantirTabelas(): void
    {
        foreach ([
            'centro_custo_filials', 'centro_custos', 'cliente_filials', 'vagas', 'arquivos', 'users', 'clientes',
        ] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(true);
            $table->string('razao_social')->nullable();
            $table->string('nome_fantasia')->nullable();
        });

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
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vagas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->string('nome');
            $table->boolean('ativo');
            $table->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('centro_custos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->softDeletes();
        });

        Schema::create('cliente_filials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->json('dados')->nullable();
            $table->softDeletes();
        });

        Schema::create('centro_custo_filials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('centro_custo_id');
            $table->unsignedBigInteger('cliente_filial_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->softDeletes();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('file')->nullable();
            $table->string('disco')->nullable();
            $table->string('extensao')->nullable();
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->timestamps();
        });

        $this->seedCliente(User::MYBP_EMPRESA_ID, true);
    }
}
