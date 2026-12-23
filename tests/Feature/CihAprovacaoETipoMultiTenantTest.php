<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\CihController;
use App\Http\Requests\Cih\AprovarCihRequest;
use App\Http\Requests\Cih\StoreTipoCihRequest;
use App\Http\Requests\Cih\UpdateTipoCihRequest;
use App\Jobs\Admissao\Apontamento\Cih\JobCihAprovarReprovar;
use App\Models\Cih;
use App\Models\CihTag;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CihAprovacaoETipoMultiTenantTest extends TestCase
{
    private CihController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();
        $this->criarTabelas();
        $this->controller = app(CihController::class);
    }

    #[Test]
    public function aprovar_cih_como_gestor_e_rh_preserva_contrato_e_nao_vaza_transacao_em_erro(): void
    {
        $gestor10 = $this->criarUsuario(101, 10, 'Gestor 10');
        $outroGestor10 = $this->criarUsuario(102, 10, 'Outro Gestor');
        $rh10 = $this->criarUsuario(103, 10, 'RH 10');

        DB::table('cliente_configs')->insert([
            ['cliente_id' => 10, 'modelo_cih' => Cih::CONFIG_CENTRO_DE_CUSTO],
        ]);
        DB::table('clientes')->insert([
            ['id' => 10, 'razao_social' => 'Empresa 10', 'apelido' => 'emp10'],
        ]);
        DB::table('centro_custos')->insert([
            ['id' => 7, 'empresa_id' => 10, 'label' => 'CC Administrativo'],
        ]);
        DB::table('cihs')->insert([
            'id' => 10,
            'empresa_id' => 10,
            'gestor_id' => 101,
            'user_lancamento_id' => 101,
            'tag_id' => 0,
            'outra_tag' => 'Hora Extra',
            'centro_custo_id' => 7,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aberto',
        ]);
        DB::table('cihs')->insert([
            'id' => 20,
            'empresa_id' => 20,
            'gestor_id' => 201,
            'user_lancamento_id' => 201,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aberto',
        ]);

        Gate::define('admissao_cih_aprovar', fn () => true);
        Gate::define('admissao_cih_privilegio_adm', fn () => false);
        Gate::define('privilegio_aprovar_por_rh', fn (User $u) => (int) $u->id === 103);
        Gate::define('privilegio_gestao_rh', fn () => false);

        // 1. Outro gestor sem permissão recebe 403 e NÃO deixa transação aberta
        $this->actingAs($outroGestor10);
        $nivelAntes = DB::transactionLevel();
        $respNegado = $this->controller->aprovar(
            $this->criarAprovarRequest(['status' => 'aprovado', 'obs_aprovacao' => 'tentativa']),
            Cih::withoutGlobalScopes()->findOrFail(10)
        );
        $this->assertSame(403, $respNegado->getStatusCode());
        $this->assertSame($nivelAntes, DB::transactionLevel());

        // 2. Cross-tenant (CIH da empresa 20 com usuário da empresa 10) retorna 404 (admin do tenant 10 não acessa tenant 20)
        Gate::define('admissao_cih_privilegio_adm', fn () => true);
        $this->actingAs($gestor10);
        $respCrossTenant = $this->controller->aprovar(
            $this->criarAprovarRequest(['status' => 'aprovado', 'obs_aprovacao' => 'cross']),
            Cih::withoutGlobalScopes()->findOrFail(20)
        );
        $this->assertSame(404, $respCrossTenant->getStatusCode());
        $this->assertSame('aberto', DB::table('cihs')->where('id', 20)->value('status'));

        // 3. Gestor responsável aprova CIH da própria empresa -> 201 + Job disparado
        $respGestor = $this->controller->aprovar(
            $this->criarAprovarRequest(['status' => 'aprovado', 'obs_aprovacao' => 'Autorizado']),
            Cih::withoutGlobalScopes()->findOrFail(10)
        );
        $this->assertSame(201, $respGestor->getStatusCode());
        $this->assertSame('aprovado', DB::table('cihs')->where('id', 10)->value('status'));
        Queue::assertPushed(JobCihAprovarReprovar::class, 1);

        // 4. RH aprova etapa RH -> 201 + Job disparado
        $this->actingAs($rh10);
        $respRh = $this->controller->aprovar(
            $this->criarAprovarRequest(['resposta_rh' => 'aprovado', 'obs_rh' => 'Validado RH']),
            Cih::withoutGlobalScopes()->findOrFail(10)
        );
        $this->assertSame(201, $respRh->getStatusCode());
        $this->assertSame('aprovado', DB::table('cihs')->where('id', 10)->value('resposta_rh'));
        Queue::assertPushed(JobCihAprovarReprovar::class, 2);
    }

    #[Test]
    public function tipo_cih_store_update_e_ativa_desativa_respeitam_isolamento_e_retornam_404_cross_tenant(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'User 10');
        $user20 = $this->criarUsuario(201, 20, 'User 20');

        $this->actingAs($user10);

        $respStore = $this->controller->tipoCihStore(
            $this->criarStoreTipoRequest(['label' => 'Adicional Noturno'])
        );
        $this->assertSame(201, $respStore->getStatusCode());
        $tag10 = CihTag::withoutGlobalScopes()->where('empresa_id', 10)->firstOrFail();

        // Duplicidade no mesmo tenant -> 400
        $respDup = $this->controller->tipoCihStore(
            $this->criarStoreTipoRequest(['label' => 'Adicional Noturno'])
        );
        $this->assertSame(400, $respDup->getStatusCode());

        // Outro tenant pode cadastrar mesmo rótulo normalmente
        $this->actingAs($user20);
        $respStore20 = $this->controller->tipoCihStore(
            $this->criarStoreTipoRequest(['label' => 'Adicional Noturno'])
        );
        $this->assertSame(201, $respStore20->getStatusCode());

        // Update cross-tenant bloqueado com 404
        $respUpdateCross = $this->controller->tipoCihUpdate(
            $this->criarUpdateTipoRequest(['label' => 'Hackeado']),
            $tag10
        );
        $this->assertSame(404, $respUpdateCross->getStatusCode());
        $this->assertSame('Adicional Noturno', DB::table('cih_tags')->where('id', $tag10->id)->value('label'));

        // Ativa/desativa cross-tenant bloqueado com 404 (inclusive id inexistente não gera 500)
        $respAtivaCross = $this->controller->ativaDesativa(
            Request::create('/g/cadastros/tipocih/'.$tag10->id.'/ativa-desativa', 'PUT', ['id' => $tag10->id])
        );
        $this->assertSame(404, $respAtivaCross->getStatusCode());

        $respInexistente = $this->controller->ativaDesativa(
            Request::create('/g/cadastros/tipocih/999999/ativa-desativa', 'PUT', ['id' => 999999])
        );
        $this->assertSame(404, $respInexistente->getStatusCode());

        // Usuário dono alterna e atualiza com sucesso
        $this->actingAs($user10);
        $respUpdateOk = $this->controller->tipoCihUpdate(
            $this->criarUpdateTipoRequest(['label' => 'Adicional Atualizado']),
            $tag10
        );
        $this->assertSame(201, $respUpdateOk->getStatusCode());
        $this->assertSame('Adicional Atualizado', DB::table('cih_tags')->where('id', $tag10->id)->value('label'));

        $respToggle = $this->controller->ativaDesativa(
            Request::create('/g/cadastros/tipocih/'.$tag10->id.'/ativa-desativa', 'PUT', ['id' => $tag10->id])
        );
        $this->assertSame(201, $respToggle->getStatusCode());
        $this->assertSame(['ativo' => false], $respToggle->getData(true));
    }

    #[Test]
    public function bloqueia_sem_autenticacao_com_403(): void
    {
        Auth::logout();

        $respToggle = $this->controller->ativaDesativa(
            Request::create('/g/cadastros/tipocih/1/ativa-desativa', 'PUT', ['id' => 1])
        );
        $this->assertSame(403, $respToggle->getStatusCode());
    }

    private function criarAprovarRequest(array $payload): AprovarCihRequest
    {
        $request = new class extends AprovarCihRequest
        {
            public function authorize(): bool
            {
                return true;
            }
        };
        $request->replace($payload);

        return $request;
    }

    private function criarStoreTipoRequest(array $payload): StoreTipoCihRequest
    {
        $request = new class($payload) extends StoreTipoCihRequest
        {
            public function __construct(private array $payloadFake)
            {
                parent::__construct();
            }

            public function authorize(): bool
            {
                return true;
            }

            public function validated($key = null, $default = null): array
            {
                return $this->payloadFake;
            }
        };

        return $request;
    }

    private function criarUpdateTipoRequest(array $payload): UpdateTipoCihRequest
    {
        $request = new class($payload) extends UpdateTipoCihRequest
        {
            public function __construct(private array $payloadFake)
            {
                parent::__construct();
            }

            public function authorize(): bool
            {
                return true;
            }

            public function validated($key = null, $default = null): array
            {
                return $this->payloadFake;
            }
        };

        return $request;
    }

    private function criarUsuario(int $id, int $empresaId, string $nome): User
    {
        DB::table('users')->insert([
            'id' => $id,
            'nome' => $nome,
            'login' => strtolower(str_replace(' ', '.', $nome)).'@tenant.test',
            'empresa_id' => $empresaId,
            'ativo' => true,
        ]);

        return User::withoutGlobalScopes()->findOrFail($id);
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('cihs');
        Schema::dropIfExists('area_etiquetas');
        Schema::dropIfExists('centro_custos');
        Schema::dropIfExists('cih_tags');
        Schema::dropIfExists('cliente_configs');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('razao_social')->nullable();
            $table->string('apelido')->nullable();
            $table->timestamps();
        });

        Schema::create('cliente_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->string('modelo_cih')->nullable();
        });

        Schema::create('cih_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->boolean('anexo_obrigatorio')->default(false);
            $table->timestamps();
        });

        Schema::create('centro_custos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
        });

        Schema::create('area_etiquetas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->boolean('ativo')->default(true);
        });

        Schema::create('cihs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('tag_id')->nullable();
            $table->unsignedBigInteger('gestor_id')->nullable();
            $table->string('outra_tag')->nullable();
            $table->unsignedBigInteger('user_lancamento_id')->nullable();
            $table->unsignedBigInteger('area_id')->nullable();
            $table->string('outra_area')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->string('data_lancamento')->nullable();
            $table->string('acao')->nullable();
            $table->unsignedBigInteger('user_aprovacao_id')->nullable();
            $table->string('obs_aprovacao')->nullable();
            $table->string('data_aprovacao')->nullable();
            $table->string('status')->nullable();
            $table->unsignedBigInteger('user_rh_id')->nullable();
            $table->string('resposta_rh')->nullable();
            $table->string('obs_rh')->nullable();
            $table->string('data_aprovacao_rh')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
