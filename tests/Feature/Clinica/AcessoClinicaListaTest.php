<?php

namespace Tests\Feature\Clinica;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E2-18 — a lista do Acesso da Clínica (usuário `ClinicaExame`) dava erro 500 desde 2023-03: o
 * `return` de `ControleExamesController::filtro()` foi comentado por engano. Junto: o `atualizar()`
 * fazia 3 consultas por item e quebrava sem a pergunta "Tipo de ordem" ou sem a resposta.
 */
class AcessoClinicaListaTest extends TestCase
{
    private const EMPRESA_ID = 10;

    private const TIPO_ORDEM_ID = 7;

    private int $clinicaId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        Gate::define('acesso_clinica', fn () => true);
        $this->withoutMiddleware();
        $this->criarTabelas();

        $usuario = $this->criarUsuario('Clínica Teste', 'ClinicaExame');
        $this->clinicaId = DB::table('empresa_exames')->insertGetId(['user_id' => $usuario->id, 'empresa_id' => self::EMPRESA_ID, 'nome' => 'Clínica Teste', 'ativo' => true]);
        $this->actingAs($usuario);
    }

    public function test_lista_os_exames_da_clinica_com_tipo_e_resultado(): void
    {
        DB::table('alternativa_formularios')->insert(['id' => self::TIPO_ORDEM_ID, 'nome' => 'Tipo de ordem', 'empresa_id' => self::EMPRESA_ID]);
        DB::table('resposta_alternativas')->insert([
            ['id' => 31, 'alternativa_id' => self::TIPO_ORDEM_ID, 'label' => 'Admissional'],
            ['id' => 32, 'alternativa_id' => self::TIPO_ORDEM_ID, 'label' => 'Periódico'],
        ]);
        $admissional = $this->criarExame(31);
        $periodico = $this->criarExame(32);
        $semResposta = $this->criarExame(null);
        $this->criarExame(31, $this->clinicaId + 1); // de outra clínica
        $sesmt = DB::table('examesesmts')->insertGetId(['exame_funcionario_id' => $admissional, 'empresa_id' => self::EMPRESA_ID]);

        $resposta = $this->postJson('/g/acesso-clinica/atualizar')->assertOk();

        $itens = collect($resposta->json('dados.itens'))->keyBy('id');
        $this->assertSame(3, $resposta->json('total'));
        $this->assertEqualsCanonicalizing([$admissional, $periodico, $semResposta], $itens->keys()->all());
        $this->assertSame('Admissional', $itens[$admissional]['tipo_exame']);
        $this->assertSame('Periódico', $itens[$periodico]['tipo_exame']);
        $this->assertNull($itens[$semResposta]['tipo_exame']);
        $this->assertSame($sesmt, $itens[$admissional]['resultado']['id']);
        $this->assertSame([], $itens[$admissional]['resultado']['anexos']);
        $this->assertNull($itens[$periodico]['resultado']);
        $this->assertArrayNotHasKey('sesmt', $itens[$admissional]);
    }

    public function test_sem_a_pergunta_tipo_de_ordem_lista_sem_o_tipo(): void
    {
        $exame = $this->criarExame(31);

        $resposta = $this->postJson('/g/acesso-clinica/atualizar')->assertOk();

        $this->assertSame($exame, $resposta->json('dados.itens.0.id'));
        $this->assertNull($resposta->json('dados.itens.0.tipo_exame'));
    }

    public function test_numero_de_consultas_nao_cresce_com_os_itens(): void
    {
        DB::table('alternativa_formularios')->insert(['id' => self::TIPO_ORDEM_ID, 'nome' => 'Tipo de ordem', 'empresa_id' => self::EMPRESA_ID]);
        DB::table('resposta_alternativas')->insert(['id' => 31, 'alternativa_id' => self::TIPO_ORDEM_ID, 'label' => 'Admissional']);
        $contar = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->postJson('/g/acesso-clinica/atualizar')->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->criarExame(31);
        $contar(); // a 1ª requisição também carrega a clínica do usuário logado (fica no objeto)
        $comUm = $contar();
        foreach (range(1, 5) as $_) {
            $this->criarExame(31);
        }

        $this->assertSame($comUm, $contar());
    }

    public function test_usuario_que_nao_e_de_clinica_nao_ve_exames(): void
    {
        $this->criarExame(31);
        $this->actingAs($this->criarUsuario('RH Teste', User::FUNCIONARIO));

        $this->postJson('/g/acesso-clinica/atualizar')->assertForbidden();
    }

    private function criarExame(?int $respostaTipo, ?int $clinicaId = null): int
    {
        $respostas = $respostaTipo === null ? [] : ['alternativa_id_'.self::TIPO_ORDEM_ID => ['valor' => $respostaTipo]];

        return DB::table('exame_funcionarios')->insertGetId([
            'empresa_id' => self::EMPRESA_ID,
            'empresa_exame_id' => $clinicaId ?? $this->clinicaId,
            'respostas' => json_encode($respostas),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarUsuario(string $nome, string $tipo): User
    {
        $id = DB::table('users')->insertGetId(['nome' => $nome, 'tipo' => $tipo, 'empresa_id' => self::EMPRESA_ID]);

        return User::find($id);
    }

    private function criarTabelas(): void
    {
        foreach (['controle_exame_sesmt_anexos', 'arquivos', 'examesesmts', 'resposta_alternativas', 'alternativa_formularios',
            'exame_funcionarios', 'empresa_exames', 'feedback_curriculos', 'curriculos', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('tipo');
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('empresa_exames', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('nome');
            $table->json('dados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('exame_funcionarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('empresa_exame_id')->nullable();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->unsignedBigInteger('user_encaminhou_id')->nullable();
            $table->json('respostas')->nullable();
            $table->timestamps();
        });
        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->softDeletes();
        });
        Schema::create('alternativa_formularios', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->unsignedBigInteger('empresa_id')->nullable();
        });
        Schema::create('resposta_alternativas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('alternativa_id');
            $table->string('label');
        });
        Schema::create('examesesmts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exame_funcionario_id');
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
        });
        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->timestamps();
        });
        Schema::create('controle_exame_sesmt_anexos', function (Blueprint $table) {
            $table->unsignedBigInteger('examesesmt_id');
            $table->unsignedBigInteger('arquivo_id');
        });
    }
}
