<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\ControleExameController;
use App\Http\Requests\Treinamentos\SalvaResultadoExameRequest;
use App\Http\Requests\Treinamentos\UpdateResultadoExameRequest;
use App\Models\Examesesmt;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ControleExameResultadoMultiTenantTest extends TestCase
{
    private ControleExameController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        $this->criarTabelas();
        $this->controller = app(ControleExameController::class);
    }

    #[Test]
    public function salva_consulta_e_atualiza_resultado_preservando_contrato_e_isolamento_multi_tenant(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'Medicina 10');
        $user20 = $this->criarUsuario(201, 20, 'Medicina 20');

        DB::table('exame_tipos')->insert([
            'id' => 1,
            'label' => 'Periódico',
            'ativo' => true,
        ]);
        DB::table('exame_tipos')->insert([
            'id' => 2,
            'label' => 'Demissional',
            'ativo' => true,
        ]);
        DB::table('empresas_exame_tipos_periodicidades')->insert([
            'empresa_id' => 10,
            'exame_tipo_id' => 1,
            'unidade' => 'anos',
            'valor' => 2,
        ]);

        DB::table('exame_funcionarios')->insert([
            'id' => 10,
            'empresa_id' => 10,
            'feedback_id' => 500,
            'exame_tipo_id' => 1,
        ]);
        DB::table('exame_funcionarios')->insert([
            'id' => 11,
            'empresa_id' => 10,
            'feedback_id' => 500,
            'exame_tipo_id' => 2,
        ]);
        DB::table('exame_funcionarios')->insert([
            'id' => 20,
            'empresa_id' => 20,
            'feedback_id' => 500,
            'exame_tipo_id' => 1,
        ]);

        $this->actingAs($user10);

        // 1. Tentativa de mass assignment (empresa_id => 20, feedback_id => 999) ignorada + periodicidade 2 anos menos 1 dia
        $respStore = $this->controller->salvaResultado($this->criarSalvaRequest([
            'exame_funcionario_id' => 10,
            'empresa_id' => 20,
            'feedback_id' => 999,
            'exame_realizado' => true,
            'data_realizacao' => '15/03/2026',
            'resultado' => ['aprovado' => 'Sim', 'result' => 'Apto'],
        ]));
        $this->assertSame(200, $respStore->getStatusCode());

        $gravado10 = DB::table('examesesmts')->where('exame_funcionario_id', 10)->first();
        $this->assertNotNull($gravado10);
        $this->assertSame(10, (int) $gravado10->empresa_id);
        $this->assertSame(500, (int) $gravado10->feedback_id);
        $this->assertSame('2028-03-14', $gravado10->data_vencimento);
        $this->assertTrue((bool) $gravado10->atual);

        // 2. Exame Demissional não possui vencimento
        $respDemissional = $this->controller->salvaResultado($this->criarSalvaRequest([
            'exame_funcionario_id' => 11,
            'exame_realizado' => true,
            'data_realizacao' => '20/03/2026',
            'resultado' => ['aprovado' => 'Sim', 'result' => 'Apto'],
        ]));
        $this->assertSame(200, $respDemissional->getStatusCode());
        $this->assertNull(DB::table('examesesmts')->where('exame_funcionario_id', 11)->value('data_vencimento'));

        // 3. Consulta no mesmo tenant retorna o registro com cadastrando=false
        $consulta10 = $this->controller->getResultado(Request::create('/get-resultado/10', 'GET'), 10);
        $this->assertInstanceOf(Examesesmt::class, $consulta10);
        $this->assertFalse($consulta10->cadastrando);

        // 4. Tenant 20 NÃO vê resultado do tenant 10 nem consegue salvar/atualizar IDOR do tenant 10
        $this->actingAs($user20);
        $this->assertSame('', $this->controller->getResultado(Request::create('/get-resultado/10', 'GET'), 10));

        $respCrossSalva = $this->controller->salvaResultado($this->criarSalvaRequest([
            'exame_funcionario_id' => 10,
            'exame_realizado' => true,
            'data_realizacao' => '15/03/2026',
            'resultado' => ['aprovado' => 'Sim'],
        ]));
        $this->assertSame(404, $respCrossSalva->getStatusCode());

        $modelo10 = Examesesmt::withoutGlobalScopes()->findOrFail($gravado10->id);
        $respCrossUpdate = $this->controller->updateResultado(
            $this->criarUpdateRequest([
                'exame_realizado' => false,
                'resultado' => ['aprovado' => 'Não'],
            ]),
            $modelo10,
        );
        $this->assertSame(404, $respCrossUpdate->getStatusCode());
        $this->assertTrue((bool) DB::table('examesesmts')->where('id', $gravado10->id)->value('exame_realizado'));

        // 5. Tenant dono atualiza para 201 com recálculo de vencimento
        $this->actingAs($user10);
        $respUpdateOk = $this->controller->updateResultado(
            $this->criarUpdateRequest([
                'exame_realizado' => true,
                'data_realizacao' => '01/05/2026',
                'resultado' => ['aprovado' => 'Sim', 'result' => 'Apto'],
            ]),
            $modelo10,
        );
        $this->assertSame(201, $respUpdateOk->getStatusCode());
        $this->assertSame('2028-04-30', DB::table('examesesmts')->where('id', $gravado10->id)->value('data_vencimento'));
    }

    #[Test]
    public function bloqueia_sem_autenticacao_com_403(): void
    {
        Auth::logout();

        $respGet = $this->controller->getResultado(Request::create('/get-resultado/10', 'GET'), 10);
        $this->assertInstanceOf(JsonResponse::class, $respGet);
        $this->assertSame(403, $respGet->getStatusCode());

        $respSalva = $this->controller->salvaResultado($this->criarSalvaRequest([
            'exame_funcionario_id' => 10,
            'exame_realizado' => false,
        ]));
        $this->assertSame(403, $respSalva->getStatusCode());
    }

    private function criarSalvaRequest(array $payload): SalvaResultadoExameRequest
    {
        $request = new SalvaResultadoExameRequest;
        $request->replace($payload);

        return $request;
    }

    private function criarUpdateRequest(array $payload): UpdateResultadoExameRequest
    {
        $request = new UpdateResultadoExameRequest;
        $request->replace($payload);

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
        Schema::dropIfExists('controle_exame_sesmt_anexos');
        Schema::dropIfExists('examesesmts');
        Schema::dropIfExists('exame_funcionarios');
        Schema::dropIfExists('empresas_exame_tipos_periodicidades');
        Schema::dropIfExists('exame_tipos');
        Schema::dropIfExists('cliente_logotipo');
        Schema::dropIfExists('arquivos');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cliente_logotipo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->string('disco')->nullable();
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->boolean('imagem')->default(false);
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('exame_tipos', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('empresas_exame_tipos_periodicidades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('exame_tipo_id');
            $table->string('unidade');
            $table->unsignedInteger('valor');
            $table->timestamps();
        });

        Schema::create('exame_funcionarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('feedback_id');
            $table->unsignedBigInteger('exame_tipo_id')->nullable();
            $table->timestamps();
        });

        Schema::create('examesesmts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('exame_funcionario_id');
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->boolean('exame_realizado')->default(false);
            $table->json('resultado')->nullable();
            $table->string('data_realizacao')->nullable();
            $table->string('data_vencimento')->nullable();
            $table->boolean('vencido')->default(false);
            $table->boolean('atual')->default(false);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('controle_exame_sesmt_anexos', function (Blueprint $table) {
            $table->unsignedBigInteger('examesesmt_id');
            $table->unsignedBigInteger('arquivo_id');
        });
    }
}
