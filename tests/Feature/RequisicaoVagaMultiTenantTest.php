<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\RequisicaoVagaController;
use App\Http\Requests\Movimentacao\StoreRequisicaoVagaRequest;
use App\Http\Requests\Movimentacao\UpdateRequisicaoVagaRequest;
use App\Jobs\RequisicaoVaga\JobNotificacaoRecursiva;
use App\Models\RequisicaoVagaMovimentacao;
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

class RequisicaoVagaMultiTenantTest extends TestCase
{
    private RequisicaoVagaController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();
        $this->criarTabelas();

        $this->controller = app(RequisicaoVagaController::class);
    }

    #[Test]
    public function fluxo_completo_store_update_e_tres_etapas_de_aprovacao_isolado_por_tenant(): void
    {
        $gestor10 = $this->criarUsuario(101, 10, 'Gestor 10');
        $extra10 = $this->criarUsuario(102, 10, 'Extra 10');
        $rh10 = $this->criarUsuario(103, 10, 'RH 10');
        $user20 = $this->criarUsuario(201, 20, 'User 20');

        DB::table('requisicao_vaga_custom_campos')->insert([
            'id' => 7,
            'empresa_id' => 10,
            'label' => 'Projeto',
            'obrigatorio' => true,
            'ordem' => 1,
        ]);
        DB::table('aprovacao_extra_configs')->insert([
            'empresa_id' => 10,
            'tipo_processo' => 'requisicao_vaga',
            'usuarios_autorizados' => json_encode([102]),
            'ativo' => true,
        ]);

        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        Gate::define('privilegio_aprovar_por_rh', fn () => true);

        $this->actingAs($gestor10);

        // 1. Campo custom obrigatório ausente -> 400 com estrutura exata
        $respErroCustom = $this->controller->store($this->criarStoreRequest([
            'quantidade' => 2,
            'custom_values' => [],
        ]));
        $this->assertSame(400, $respErroCustom->getStatusCode());
        $this->assertSame('Erro ao Solicitar Vaga', $respErroCustom->getData(true)['msg']);
        $this->assertArrayHasKey('custom_values.7', $respErroCustom->getData(true)['erros']);

        // 2. Store válido -> 201 + Job disparado (ignora empresa_id forjado)
        $respStore = $this->controller->store($this->criarStoreRequest([
            'empresa_id' => 20,
            'quantidade' => 2,
            'status_aprovacao' => 'aprovado',
            'custom_values' => ['7' => 'Alpha'],
        ]));
        $this->assertSame(201, $respStore->getStatusCode());
        $req10 = RequisicaoVagaMovimentacao::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(10, (int) $req10->empresa_id);
        $this->assertNull($req10->status_aprovacao);
        Queue::assertPushed(JobNotificacaoRecursiva::class, 1);

        // 3. RH antes do gestor -> 400
        $this->actingAs($rh10);
        $respRhCedo = $this->controller->aprovarRh(
            Request::create('/aprovar-rh', 'POST', ['status_aprovacao_rh' => 'aprovado']),
            $req10,
        );
        $this->assertSame(400, $respRhCedo->getStatusCode());

        // 4. Gestor aprova -> 201
        $this->actingAs($gestor10);
        $respGestor = $this->controller->aprovar(
            Request::create('/aprovar', 'POST', ['status_aprovacao' => 'aprovado', 'obs_aprovacao' => 'OK']),
            $req10,
        );
        $this->assertSame(201, $respGestor->getStatusCode());

        // 5. Usuário sem permissão na extra -> 403
        $respExtraNegada = $this->controller->aprovarExtra(
            Request::create('/aprovar-extra', 'POST', ['status_aprovacao_extra' => 'aprovado']),
            $req10,
        );
        $this->assertSame(403, $respExtraNegada->getStatusCode());

        // 6. Aprovador extra autorizado aprova -> 201
        $this->actingAs($extra10);
        $respExtraOk = $this->controller->aprovarExtra(
            Request::create('/aprovar-extra', 'POST', ['status_aprovacao_extra' => 'aprovado', 'obs_aprovacao_extra' => 'OK extra']),
            $req10,
        );
        $this->assertSame(201, $respExtraOk->getStatusCode());

        // 7. RH aprova -> 201
        $this->actingAs($rh10);
        $respRhOk = $this->controller->aprovarRh(
            Request::create('/aprovar-rh', 'POST', ['status_aprovacao_rh' => 'aprovado', 'obs_rh' => 'Final']),
            $req10,
        );
        $this->assertSame(201, $respRhOk->getStatusCode());

        // 8. Cross-tenant (empresa 20) bloqueado com 404 em update e aprovar
        $this->actingAs($user20);
        $respCrossUpdate = $this->controller->update(
            $this->criarUpdateRequest(['quantidade' => 99]),
            $req10,
        );
        $this->assertSame(404, $respCrossUpdate->getStatusCode());
        $this->assertSame(2, (int) DB::table('requisicao_vagas_movimentacao')->where('id', $req10->id)->value('quantidade'));

        $respCrossAprovar = $this->controller->aprovar(
            Request::create('/aprovar', 'POST', ['status_aprovacao' => 'reprovado']),
            $req10,
        );
        $this->assertSame(404, $respCrossAprovar->getStatusCode());
        $this->assertSame('aprovado', DB::table('requisicao_vagas_movimentacao')->where('id', $req10->id)->value('status_aprovacao'));

        // 9. Sem autenticação -> 403
        Auth::logout();
        $respAnon = $this->controller->store($this->criarStoreRequest(['quantidade' => 1]));
        $this->assertSame(403, $respAnon->getStatusCode());
    }

    private function criarStoreRequest(array $payload): StoreRequisicaoVagaRequest
    {
        $req = new class extends StoreRequisicaoVagaRequest
        {
            public function authorize(): bool
            {
                return true;
            }
        };
        $req->replace($payload);

        return $req;
    }

    private function criarUpdateRequest(array $payload): UpdateRequisicaoVagaRequest
    {
        $req = new class extends UpdateRequisicaoVagaRequest
        {
            public function authorize(): bool
            {
                return true;
            }
        };
        $req->replace($payload);

        return $req;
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
        Schema::dropIfExists('requisicao_vagas_movimentacao');
        Schema::dropIfExists('requisicao_vaga_custom_campos');
        Schema::dropIfExists('aprovacao_extra_configs');
        Schema::dropIfExists('papeis_habilidades');
        Schema::dropIfExists('habilidades');
        Schema::dropIfExists('papeis');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->string('tipo')->default('FUNCIONARIO');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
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
            $table->string('previsao_inicio')->nullable();
            $table->decimal('salario_valor', 12, 2)->nullable();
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
    }
}
