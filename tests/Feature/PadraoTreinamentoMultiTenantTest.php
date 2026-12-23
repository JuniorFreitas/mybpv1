<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PadraoTreinamentoController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PadraoTreinamentoMultiTenantTest extends TestCase
{
    private PadraoTreinamentoController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id')->nullable();
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('cnpj')->nullable();
            $table->string('nome_fantasia')->nullable();
            $table->string('razao_social')->nullable();
            $table->string('apelido')->nullable();
        });

        Schema::create('empresa_clientes', function (Blueprint $table) {
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('cliente_id');
        });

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

        $this->controller = app(PadraoTreinamentoController::class);
    }

    #[Test]
    public function fluxos_de_padrao_treinamento_isolam_tenants_e_bloqueiam_referencias_cruzadas(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'RH 10');
        $user20 = $this->criarUsuario(201, 20, 'RH 20');
        // Conta da própria empresa: é por ela que o escopo de Cliente enxerga a matriz.
        $this->criarUsuario(10, 10, 'Empresa 10');

        DB::table('clientes')->insert(['id' => 10, 'nome_fantasia' => 'Empresa 10', 'cnpj' => '11.111.111/0001-11']);
        DB::table('empresa_clientes')->insert(['empresa_id' => 10, 'cliente_id' => 10]);
        DB::table('carteiras_treinamento')->insert(['id' => 2, 'empresa_id' => 20, 'nome' => 'Carteira 20', 'slug' => 'c20']);
        DB::table('cliente_filials')->insert(['id' => 11, 'empresa_id' => 10, 'dados' => json_encode(['nome_fantasia' => 'Filial 10', 'cnpj' => '22.222.222/0001-22']), 'ativo' => true]);
        DB::table('vencimentos')->insert(['id' => 31, 'empresa_id' => 10, 'label' => 'NR10']);

        $this->actingAs($user10);

        // 1. opcoesFormulario formata labels e isola tenant
        $opcoes = $this->controller->opcoesFormulario()->getData(true);
        $this->assertSame('Empresa 10 - 11.111.111/0001-11', $opcoes['lotacoes'][0]['label']);
        $this->assertSame('Filial 10 - 22.222.222/0001-22', $opcoes['lotacoes'][1]['label']);
        $this->assertCount(1, $opcoes['vencimentos']);

        // 2. Store bloqueia carteira do Tenant 20 -> ValidationException
        try {
            $this->controller->store(Request::create('/p', 'POST', [
                'nome' => 'Padrão Teste',
                'ativo' => true,
                'tem_carteira' => true,
                'carteira_treinamento_id' => 2,
                'lotacoes' => [['is_matriz' => true]],
            ]));
            $this->fail('Deveria bloquear carteira de outro tenant.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('carteira_treinamento_id', $e->errors());
        }

        // 3. Store válido no Tenant 10 -> 201
        $resp = $this->controller->store(Request::create('/p', 'POST', [
            'nome' => 'Padrão NR10',
            'ativo' => true,
            'lotacoes' => [['is_matriz' => true], ['is_matriz' => false, 'cliente_filial_id' => 11]],
            'vencimento_ids' => [31],
        ]));
        $this->assertSame(201, $resp->getStatusCode());
        $padraoId = (int) DB::table('padroes_treinamento')->where('empresa_id', 10)->value('id');

        // 4. Tenant 20 não lista nem atualiza padrão do Tenant 10
        $this->actingAs($user20);
        $this->assertSame([], $this->controller->listar(Request::create('/l', 'GET'))->getData(true));
        $this->assertSame([], $this->controller->habilitadosEmpresa(Request::create('/h', 'GET', ['is_matriz' => 1]))->getData(true));

        try {
            $this->controller->update(Request::create('/p/'.$padraoId, 'PUT', [
                'nome' => 'Hijack',
                'lotacoes' => [['is_matriz' => true]],
            ]), $padraoId);
            $this->fail('Esperava HttpException 404 cross-tenant.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        // 5. Tenant 10 lista, consulta atualizar e edita com sucesso
        $this->actingAs($user10);
        $this->assertCount(1, $this->controller->listar(Request::create('/l', 'GET'))->getData(true));
        $this->assertCount(1, $this->controller->habilitadosEmpresa(Request::create('/h', 'GET', ['cliente_filial_id' => 11]))->getData(true));
        $this->assertSame(1, $this->controller->atualizar(Request::create('/a', 'POST', ['campoBusca' => 'NR10']))->getData(true)['total']);
        $this->assertSame(201, $this->controller->update(Request::create('/p/'.$padraoId, 'PUT', [
            'nome' => 'Padrão NR10 Atualizado',
            'ativo' => true,
            'lotacoes' => [['is_matriz' => true]],
            'vencimento_ids' => [31],
        ]), $padraoId)->getStatusCode());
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
