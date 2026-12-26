<?php

namespace Tests\Feature\PosAdmissao;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Listagem de Pós-admissão: tenant, payload enxuto e queries estáveis.
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class PosAdmissaoListagemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'activitylog.enabled' => false,
            'cache.default' => 'array',
        ]);
        $this->garantirTabelas();
        $this->withoutMiddleware();
        Gate::before(fn () => true);
    }

    public function test_listagem_nao_devolve_colaborador_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirColaborador(10, 101, 1001, 'Ana Local', 'ADMITIDO');
        $this->inserirColaborador(20, 201, 2001, 'Bruno Outra', 'ADMITIDO');

        $this->actingAs($this->usuario(1));

        $response = $this->postJson('/g/posadmissao/atualizar', ['pages' => 20]);

        $response->assertOk();
        $ids = collect($response->json('dados.items'))->pluck('id')->all();
        $this->assertSame([101], $ids);
        $this->assertSame(1, $response->json('total'));
    }

    public function test_payload_da_listagem_traz_so_os_campos_da_tela(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirColaborador(10, 102, 1002, 'Carla Tela', 'DEMITIDO', demitido: true);

        $this->actingAs($this->usuario(1));

        $item = $this->postJson('/g/posadmissao/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items.0');

        $this->assertSame(102, $item['id']);
        $this->assertSame('CARLA TELA', $item['curriculo']['nome']);
        $this->assertArrayHasKey('cpf', $item['curriculo']);
        $this->assertSame('ANALISTA', $item['admissao']['cargo']);
        $this->assertSame('Operacao', $item['admissao']['emp_centro_custo']);
        $this->assertSame('Empresa Teste', $item['admissao']['emp_nome_fantasia']);
        $this->assertSame('Matriz', $item['admissao']['emp_tipo']);
        $this->assertSame(16, $item['admissao']['centro_custo_id']);
        $this->assertSame('01/02/2025', $item['demissao']['data_desmobilizacao']);
        $this->assertSame('pedido_colaborador_imediato', $item['demissao']['motivo_rescisao']['nome_pdf']);
        $this->assertNotEmpty($item['demissao']['public_id'] ?? null);
        $this->assertArrayNotHasKey('salario', $item['admissao']);
        $this->assertArrayNotHasKey('pis', $item['admissao']);
        $this->assertArrayNotHasKey('alternativas', $item['admissao']);
        $this->assertArrayNotHasKey('vaga_aberta_municipio', $item);
        $this->assertArrayNotHasKey('fc_token', $item);
        $this->assertArrayNotHasKey('empresa', $item);
        $this->assertArrayNotHasKey('vaga_aberta', $item);
        $this->assertArrayNotHasKey('idade', $item['curriculo']);
    }

    public function test_quantidade_de_queries_nao_cresce_por_linha(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirColaborador(10, 110, 1010, 'Linha Um', 'ADMITIDO');
        $this->inserirColaborador(10, 111, 1011, 'Linha Dois', 'ADMITIDO');

        $this->actingAs($this->usuario(1));
        $this->postJson('/g/posadmissao/atualizar', ['pages' => 20])->assertOk();

        $queriesDuasLinhas = $this->contarQueriesListagem();

        $this->inserirColaborador(10, 112, 1012, 'Linha Tres', 'ADMITIDO');
        $this->inserirColaborador(10, 113, 1013, 'Linha Quatro', 'ADMITIDO');
        $this->inserirColaborador(10, 114, 1014, 'Linha Cinco', 'ADMITIDO');
        $this->inserirColaborador(10, 115, 1015, 'Linha Seis', 'ADMITIDO');

        $queriesSeisLinhas = $this->contarQueriesListagem();

        $this->assertSame(
            $queriesDuasLinhas,
            $queriesSeisLinhas,
            'A listagem ainda dispara query extra por colaborador.'
        );
        $this->assertLessThan(40, $queriesSeisLinhas);
    }

    private function contarQueriesListagem(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->postJson('/g/posadmissao/atualizar', ['pages' => 20])->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();
        DB::flushQueryLog();

        return $total;
    }

    private function prepararEmpresa(int $empresaId, int $userId): void
    {
        DB::table('users')->insert([
            'id' => $userId,
            'nome' => 'RH Teste',
            'login' => 'rh' . $userId . '@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'temp' => 0,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->insert([
            'id' => $empresaId,
            'nome' => 'Cliente Teste',
            'login' => 'cliente' . $empresaId . '@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'temp' => 0,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('clientes')->insert([
            'id' => $empresaId,
            'cnpj' => '11.222.333/0001-81',
            'nome_fantasia' => 'Empresa Teste',
            'razao_social' => 'Empresa Teste LTDA',
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('empresa_clientes')->insert([
            'empresa_id' => $empresaId,
            'cliente_id' => $empresaId,
        ]);
        DB::table('centro_custos')->insert([
            'id' => 16,
            'label' => 'Operacao',
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('motivo_rescisao')->insert([
            'id' => 1,
            'descricao' => 'Pedido',
            'nome_pdf' => 'pedido_colaborador_imediato',
            'ativo' => 1,
        ]);
        DB::table('tipo_aviso')->insert([
            'id' => 1,
            'descricao' => 'Trabalhado',
            'ativo' => 1,
        ]);
        DB::table('classificacao_rescisao')->insert([
            'id' => 1,
            'classe' => 'A',
            'descricao' => 'Padrao',
            'periodo' => '0',
            'ativo' => 1,
        ]);
        DB::table('formularios')->insert([
            'id' => 1,
            'empresa_id' => $empresaId,
            'titulo' => 'Formulario CheckList Pos Admissão',
        ]);
    }

    private function usuario(int $id): User
    {
        return User::query()->findOrFail($id);
    }

    private function inserirColaborador(
        int $empresaId,
        int $feedbackId,
        int $curriculoId,
        string $nome,
        string $status,
        bool $demitido = false
    ): void {
        DB::table('users')->insert([
            'id' => $curriculoId,
            'nome' => $nome,
            'login' => 'colab' . $curriculoId . '@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'temp' => 0,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('curriculos')->insert([
            'id' => $curriculoId,
            'nome' => $nome,
            'cpf' => '000.000.000-00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('feedback_curriculos')->insert([
            'id' => $feedbackId,
            'empresa_id' => $empresaId,
            'curriculo_id' => $curriculoId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('admissoes')->insert([
            'id' => $feedbackId + 5000,
            'feedback_id' => $feedbackId,
            'centro_custo_id' => 16,
            'filial' => 0,
            'cargo' => 'Analista',
            'salario' => 9999,
            'pis' => '123',
            'status' => $status,
            'data_admissao' => '2024-01-10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($demitido) {
            DB::table('demissaos')->insert([
                'id' => $feedbackId + 8000,
                'feedback_id' => $feedbackId,
                'data_desmobilizacao' => '2025-02-01',
                'motivo_rescisao_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function garantirTabelas(): void
    {
        foreach ([
            'setor_alternativas',
            'formulario_setores',
            'alternativa_formularios',
            'setores_formularios',
            'formularios',
            'classificacao_rescisao',
            'tipo_aviso',
            'motivo_rescisao',
            'demissaos',
            'admissoes',
            'feedback_curriculos',
            'curriculos',
            'centro_custo_filials',
            'centro_custos',
            'cliente_filials',
            'empresa_clientes',
            'clientes',
            'activity_log',
            'users',
        ] as $tabela) {
            Schema::dropIfExists($tabela);
        }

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

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj')->nullable();
            $table->string('nome_fantasia')->nullable();
            $table->string('razao_social')->nullable();
            $table->boolean('ativo')->default(true);
            $table->string('logradouro')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cep')->nullable();
            $table->string('numero')->nullable();
            $table->string('complemento')->nullable();
            $table->string('municipio')->nullable();
            $table->string('uf')->nullable();
            $table->timestamps();
        });

        Schema::create('empresa_clientes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->timestamps();
        });

        Schema::create('cliente_filials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->json('dados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('centro_custos', function (Blueprint $table) {
            $table->id();
            $table->string('label')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
        });

        Schema::create('centro_custo_filials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->unsignedBigInteger('cliente_filial_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('admissoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->boolean('filial')->default(false);
            $table->string('cargo')->nullable();
            $table->decimal('salario', 10, 2)->nullable();
            $table->string('pis')->nullable();
            $table->string('status')->nullable();
            $table->date('data_admissao')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('demissaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->date('data_desmobilizacao')->nullable();
            $table->unsignedBigInteger('motivo_rescisao_id')->nullable();
            $table->timestamps();
        });

        Schema::create('motivo_rescisao', function (Blueprint $table) {
            $table->id();
            $table->string('descricao')->nullable();
            $table->string('nome_pdf')->nullable();
            $table->boolean('ativo')->default(true);
        });

        Schema::create('tipo_aviso', function (Blueprint $table) {
            $table->id();
            $table->string('descricao')->nullable();
            $table->boolean('ativo')->default(true);
        });

        Schema::create('classificacao_rescisao', function (Blueprint $table) {
            $table->id();
            $table->string('classe')->nullable();
            $table->string('descricao')->nullable();
            $table->string('periodo')->nullable();
            $table->boolean('ativo')->default(true);
        });

        Schema::create('formularios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('titulo')->nullable();
            $table->string('descricao')->nullable();
        });

        Schema::create('setores_formularios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
        });

        Schema::create('formulario_setores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('formulario_id')->nullable();
            $table->unsignedBigInteger('setores_id')->nullable();
            $table->integer('ordem')->default(0);
        });

        Schema::create('alternativa_formularios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
        });

        Schema::create('setor_alternativas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('setor_id')->nullable();
            $table->unsignedBigInteger('alternativa_id')->nullable();
            $table->boolean('obrigatorio')->default(false);
            $table->integer('ordem')->default(0);
        });
    }
}
