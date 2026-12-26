<?php

namespace Tests\Feature\Admissao;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Processo de admissão: tenant, payload enxuto, teto de página e permissão de rota.
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class AdmissaoProcessoListagemTest extends TestCase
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

    public function test_listagem_nao_devolve_processo_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 101, 1001, 'Ana Local');
        $this->prepararEmpresa(20, 2);
        $this->inserirProcesso(20, 201, 2001, 'Bruno Outra');

        $this->actingAs($this->usuario(1));

        $response = $this->postJson('/g/admissao/atualizar', ['pages' => 20]);

        $response->assertOk();
        $ids = collect($response->json('dados.itens'))->pluck('id')->all();
        $this->assertSame([101], $ids);
        $this->assertSame(1, $response->json('total'));
    }

    public function test_payload_da_listagem_traz_so_os_campos_da_tela(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 102, 1002, 'Carla Tela');

        $this->actingAs($this->usuario(1));

        $item = $this->postJson('/g/admissao/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.itens.0');

        $this->assertSame(102, $item['id']);
        $this->assertSame('CARLA TELA', $item['curriculo']['nome']);
        $this->assertArrayHasKey('cpf', $item['curriculo']);
        $this->assertArrayHasKey('foto_3x4_thumb', $item['curriculo']);
        $this->assertArrayHasKey('tel_principal', $item['curriculo']);
        $this->assertSame('ANALISTA', $item['admissao']['cargo']);
        $this->assertArrayHasKey('fc_token', $item);
        $this->assertArrayHasKey('vaga_aberta_municipio', $item);
        $this->assertArrayNotHasKey('vaga_aberta', $item);
        $this->assertArrayNotHasKey('empresa_id', $item);
        $this->assertArrayNotHasKey('idade', $item['curriculo']);
        $this->assertArrayNotHasKey('salario', $item['admissao']);
        $this->assertArrayNotHasKey('pis', $item['admissao']);
        $this->assertFalse(str_starts_with((string) ($item['curriculo']['foto_3x4_thumb'] ?? ''), 'data:image/jpeg;base64,AAAA'));
    }

    public function test_pages_acima_do_teto_nao_ultrapassa_cem(): void
    {
        $this->prepararEmpresa(10, 1);
        for ($i = 1; $i <= 101; $i++) {
            $this->inserirProcesso(10, 1000 + $i, 3000 + $i, 'Pessoa ' . $i);
        }

        $this->actingAs($this->usuario(1));

        $response = $this->postJson('/g/admissao/atualizar', ['pages' => 500])->assertOk();

        $this->assertCount(100, $response->json('dados.itens'));
        $this->assertSame(101, $response->json('total'));
    }

    public function test_editar_nao_abre_processo_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 103, 1003, 'Pode Editar');
        $this->prepararEmpresa(20, 2);
        $this->inserirProcesso(20, 203, 2003, 'Outra Empresa');

        $this->actingAs($this->usuario(1));

        $this->getJson('/g/admissao/admissao/103/editar')
            ->assertOk()
            ->assertJsonPath('feedback.id', 103);
        $this->getJson('/g/admissao/admissao/203/editar')->assertNotFound();
    }

    public function test_editar_traz_so_o_contrato_do_modal(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 104, 1004, 'Modal Contrato');
        DB::table('feedback_curriculos')->where('id', 104)->update([
            'envia_mail_proxima_etapa' => 1,
            'envia_whatsapp' => 1,
        ]);
        DB::table('curriculos')->where('id', 1004)->update([
            'email' => 'carla@teste.local',
            'rg' => '123',
            'nascimento' => '1990-01-15',
            'lido' => 1,
            'usuario_lido' => 1,
        ]);

        $this->actingAs($this->usuario(1));

        $feedback = $this->getJson('/g/admissao/admissao/104/editar')
            ->assertOk()
            ->json('feedback');

        $this->assertSame(104, $feedback['id']);
        $this->assertSame('MODAL CONTRATO', $feedback['curriculo']['nome']);
        $this->assertArrayHasKey('vagas_abertas_id', $feedback);
        $this->assertArrayHasKey('parecer_rh', $feedback);
        $this->assertArrayHasKey('resultado_integrado', $feedback);
        $this->assertArrayNotHasKey('empresa_id', $feedback);
        $this->assertArrayNotHasKey('envia_mail_proxima_etapa', $feedback);
        $this->assertArrayNotHasKey('envia_whatsapp', $feedback);
        $this->assertArrayNotHasKey('deleted_at', $feedback);
        $this->assertArrayNotHasKey('cliente', $feedback);
        $this->assertArrayNotHasKey('vaga_aberta', $feedback);
        $this->assertArrayNotHasKey('lido', $feedback['curriculo']);
        $this->assertArrayNotHasKey('usuario_lido', $feedback['curriculo']);
        $this->assertArrayNotHasKey('alternativas', $feedback['admissao'] ?? []);
    }

    public function test_pdf_com_token_invalido_responde_404(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->actingAs($this->usuario(1));

        $this->get('/g/admissao/token-invalido/pdf')->assertNotFound();
    }

    public function test_pdf_nao_abre_ficha_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 105, 1005, 'Pdf Local');
        $this->prepararEmpresa(20, 2);
        $this->inserirProcesso(20, 205, 2005, 'Pdf Outra');

        $this->actingAs($this->usuario(1));

        $this->get('/g/admissao/' . Crypt::encrypt(205) . '/pdf')->assertNotFound();
    }

    public function test_pdf_gera_ficha_formal_com_carga_enxuta(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 110, 1010, 'Pdf Formal');
        DB::table('curriculos')->where('id', 1010)->update([
            'sexo' => 'feminino',
            'estado_civil' => 'solteiro',
            'nascimento' => '1990-01-15',
            'email' => 'pdf@teste.local',
            'rg' => '123456',
            'logradouro' => 'Rua A',
            'end_numero' => '10',
            'bairro' => 'Centro',
            'municipio' => 'Belem',
            'uf' => 'PA',
            'cep' => '66000-000',
        ]);
        DB::table('curriculo_telefone')->insert([
            'id' => 10,
            'curriculo_id' => 1010,
            'numero' => '91988887777',
            'tipo' => 'whatsapp',
            'principal' => 1,
        ]);

        $this->actingAs($this->usuario(1));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get('/g/admissao/' . Crypt::encrypt(110) . '/pdf');
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertTrue(
            $queries->contains(fn (string $sql) => str_contains($sql, 'curriculos') && str_contains($sql, 'nome') && str_contains($sql, 'filiacao_pai')),
            'O PDF precisa selecionar as colunas impressas do curriculo.'
        );
        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'curriculos"."*') || str_contains($sql, 'curriculos.*') || str_contains($sql, 'select * from "curriculos"')),
            'O PDF ainda carrega o curriculo completo.'
        );
        $this->assertTrue(
            $queries->contains(fn (string $sql) => str_contains($sql, 'curriculo_telefone')),
            'O PDF precisa trazer o telefone principal na mesma carga.'
        );
        $this->assertTrue(
            $queries->contains(fn (string $sql) => str_contains($sql, 'qual_teste') && str_contains($sql, 'parecer_final_teste')),
            'O PDF precisa do teste aplicado e do resultado.'
        );
        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'select * from "parecer_rh"') || str_contains($sql, 'select * from "parecer_entrevista_tecnica"') || str_contains($sql, 'select * from "parecer_rotas"') || str_contains($sql, 'select * from "parecer_teste_pratico"')),
            'O PDF ainda recarrega pareceres completos.'
        );
    }

    public function test_anexo_de_outra_empresa_responde_404(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 106, 1006, 'Foto Local');
        $this->prepararEmpresa(20, 2);
        $this->inserirProcesso(20, 206, 2006, 'Foto Outra');
        DB::table('arquivos')->insert([
            'id' => 50,
            'quem_enviou' => 2,
            'nome' => 'foto',
            'imagem' => 1,
            'extensao' => '.jpg',
            'file' => 'outra-empresa.jpg',
            'thumb' => 'outra-empresa_p.jpg',
            'bytes' => 10,
            'temporario' => 0,
            'disco' => 'disco-fotocurriculo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('documentos_curriculos')->insert([
            'curriculo_id' => 2006,
            'arquivo_id' => 50,
            'tipo' => 'foto3x4',
        ]);

        $this->actingAs($this->usuario(1));

        $this->get('/g/admissao/anexo/outra-empresa.jpg')->assertNotFound();
    }

    public function test_rotas_do_processo_exigem_permissao(): void
    {
        foreach ([
            'g.admissao.admissao.excel',
            'g.admissao.admissao.cadastraMassa',
            'g.admissao.admissao.buscaCPF',
            'g.admissao.admissao.getFichapdf',
            'g.admissao.admissao.upload-anexos',
            'g.admissao.admissao.anexo-delete',
            'g.admissao.admissao.tiposDependentes',
            'g.admissao.admissao.colunas-tabela-processo',
            'g.admissao.admissao.atualizarColunasTabela',
            'g.admissao.admissao.atualizar',
        ] as $nome) {
            $rota = Route::getRoutes()->getByName($nome);
            $this->assertNotNull($rota, $nome);
            $this->assertContains('can:admissao_processo', $rota->gatherMiddleware(), $nome);
        }
    }

    public function test_quantidade_de_queries_nao_cresce_por_linha(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirProcesso(10, 107, 1007, 'Query Um');

        $this->actingAs($this->usuario(1));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->postJson('/g/admissao/atualizar', ['pages' => 20])->assertOk();
        $umaLinha = count(DB::getQueryLog());

        $this->inserirProcesso(10, 108, 1008, 'Query Dois');
        $this->inserirProcesso(10, 109, 1009, 'Query Tres');

        DB::flushQueryLog();
        $this->postJson('/g/admissao/atualizar', ['pages' => 20])->assertOk();
        $tresLinhas = count(DB::getQueryLog());

        $this->assertLessThanOrEqual($umaLinha + 2, $tresLinhas);
    }

    private function prepararEmpresa(int $empresaId, int $usuarioId): void
    {
        DB::table('users')->insert([
            'id' => $usuarioId,
            'nome' => 'RH ' . $empresaId,
            'login' => 'rh' . $empresaId . '@teste.local',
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
            'id' => $empresaId === 10 ? 16 : 26,
            'label' => 'Operacao',
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('municipios')->insertOrIgnore([
            'id' => 1,
            'nome' => 'Belem',
            'uf' => 'PA',
        ]);
        DB::table('vagas')->insert([
            'id' => $empresaId,
            'nome' => 'Analista',
            'empresa_id' => $empresaId,
            'ativo' => 1,
        ]);
        DB::table('vagas_abertas')->insert([
            'id' => $empresaId,
            'vaga_id' => $empresaId,
            'municipio_id' => 1,
            'empresa_id' => $empresaId,
            'titulo' => 'Analista',
            'descricao' => 'Descricao interna da vaga',
            'ativo' => 1,
        ]);
    }

    private function usuario(int $id): User
    {
        return User::query()->findOrFail($id);
    }

    private function inserirProcesso(int $empresaId, int $feedbackId, int $curriculoId, string $nome): void
    {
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
            'pcd' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('feedback_curriculos')->insert([
            'id' => $feedbackId,
            'empresa_id' => $empresaId,
            'curriculo_id' => $curriculoId,
            'vagas_abertas_id' => $empresaId,
            'vaga_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('resultado_integrados')->insert([
            'id' => $feedbackId,
            'feedback_id' => $feedbackId,
            'documentos_entregue' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('admissoes')->insert([
            'id' => $feedbackId + 5000,
            'feedback_id' => $feedbackId,
            'centro_custo_id' => $empresaId === 10 ? 16 : 26,
            'filial' => 0,
            'cargo' => 'Analista',
            'funcao' => 'RH',
            'salario' => 9999,
            'pis' => '123',
            'status' => 'ADMITIDO',
            'data_admissao' => '2024-01-10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('parecer_rh')->insert([
            'id' => $feedbackId,
            'feedback_id' => $feedbackId,
            'indicacao' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function garantirTabelas(): void
    {
        foreach ([
            'documentos_curriculos',
            'arquivos',
            'cliente_logotipo',
            'area_etiquetas',
            'curriculo_telefone',
            'usuario_dependentes',
            'usuario_contas',
            'dados_admissaos',
            'ferias_adquiridas',
            'escolaridades',
            'parecer_teste_pratico',
            'parecer_rotas',
            'parecer_entrevista_tecnica',
            'parecer_rh',
            'examesesmts',
            'resultado_integrados',
            'demissaos',
            'admissoes',
            'feedback_curriculos',
            'curriculos',
            'vagas_abertas',
            'vagas',
            'municipios',
            'padroes_treinamento',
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
        Schema::create('cliente_logotipo', function (Blueprint $table) {
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('arquivo_id')->nullable();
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
        Schema::create('padroes_treinamento', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('nome')->nullable();
            $table->string('slug')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('uf')->nullable();
        });
        Schema::create('vagas', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
        });
        Schema::create('vagas_abertas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->unsignedBigInteger('municipio_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('titulo')->nullable();
            $table->text('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->string('email')->nullable();
            $table->string('rg')->nullable();
            $table->string('orgao_expeditor')->nullable();
            $table->date('nascimento')->nullable();
            $table->string('sexo')->nullable();
            $table->string('estado_civil')->nullable();
            $table->string('naturalidade')->nullable();
            $table->string('filiacao_mae')->nullable();
            $table->string('filiacao_pai')->nullable();
            $table->string('cid')->nullable();
            $table->string('logradouro')->nullable();
            $table->string('complemento')->nullable();
            $table->string('end_numero')->nullable();
            $table->string('bairro')->nullable();
            $table->string('municipio')->nullable();
            $table->string('uf')->nullable();
            $table->string('cep')->nullable();
            $table->boolean('pcd')->default(false);
            $table->boolean('lido')->default(false);
            $table->unsignedBigInteger('usuario_lido')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->unsignedBigInteger('vagas_abertas_id')->nullable();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->unsignedBigInteger('vaga_projeto_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('selecionado')->nullable();
            $table->boolean('interesse')->nullable();
            $table->boolean('envia_mail_proxima_etapa')->default(false);
            $table->boolean('envia_whatsapp')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('resultado_integrados', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->boolean('documentos_entregue')->default(false);
            $table->string('documentos_entregue_data')->nullable();
            $table->boolean('encaminhado_exame')->default(false);
            $table->string('encaminhado_exame_data')->nullable();
            $table->boolean('encaminhado_treinamento')->default(false);
            $table->string('encaminhado_treinamento_data')->nullable();
            $table->string('responsavel_envio')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->timestamps();
        });
        Schema::create('admissoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->unsignedBigInteger('centro_custo_filial_id')->nullable();
            $table->boolean('filial')->default(false);
            $table->unsignedBigInteger('area_etiqueta_id')->nullable();
            $table->string('cargo')->nullable();
            $table->string('funcao')->nullable();
            $table->decimal('salario', 10, 2)->nullable();
            $table->string('pis')->nullable();
            $table->string('status')->nullable();
            $table->string('tipo_admissao')->nullable();
            $table->string('documento')->nullable();
            $table->string('documento_portaria')->nullable();
            $table->string('treinamento')->nullable();
            $table->string('tipo_treinamento')->nullable();
            $table->string('data_treinamento')->nullable();
            $table->date('data_admissao')->nullable();
            $table->string('numero_cracha')->nullable();
            $table->unsignedBigInteger('padrao_treinamento_id')->nullable();
            $table->text('alternativas')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('demissaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->date('data_desmobilizacao')->nullable();
            $table->timestamps();
        });
        Schema::create('examesesmts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->date('data_realizacao')->nullable();
            $table->date('data_vencimento')->nullable();
            $table->boolean('exame_realizado')->default(false);
            $table->json('resultado')->nullable();
            $table->boolean('atual')->default(true);
            $table->timestamps();
        });
        Schema::create('parecer_rh', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->boolean('indicacao')->default(false);
            $table->string('indicado_por')->nullable();
            $table->string('calca')->nullable();
            $table->string('bota')->nullable();
            $table->string('camisa_protecao')->nullable();
            $table->string('camisa_meia')->nullable();
            $table->boolean('cnh')->default(false);
            $table->string('cnh_tipo')->nullable();
            $table->boolean('ex_funcionario')->default(false);
            $table->boolean('turnos_seis_por_dois')->default(false);
            $table->timestamps();
        });
        Schema::create('parecer_entrevista_tecnica', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->string('indicado_area')->nullable();
            $table->boolean('experiencia_cargas_rigger')->default(false);
            $table->boolean('opera_plat_movel')->default(false);
            $table->boolean('opera_plat_ponte')->default(false);
            $table->timestamps();
        });
        Schema::create('parecer_rotas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->string('bairro_rota')->nullable();
            $table->string('ponto_referencia_rota')->nullable();
            $table->string('ponto_referencia_residencia')->nullable();
            $table->timestamps();
        });
        Schema::create('parecer_teste_pratico', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->string('qual_teste')->nullable();
            $table->string('parecer_final_teste')->nullable();
            $table->timestamps();
        });
        Schema::create('escolaridades', function (Blueprint $table) {
            $table->id();
            $table->string('tipo')->nullable();
        });
        Schema::create('ferias_adquiridas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admissao_id')->nullable();
            $table->timestamps();
        });
        Schema::create('dados_admissaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admissao_id')->nullable();
            $table->string('ctps_numero')->nullable();
            $table->string('ctps_serie')->nullable();
            $table->string('ctps_uf')->nullable();
            $table->string('titulo_eleitor_numero')->nullable();
            $table->string('titulo_eleitor_sessao')->nullable();
            $table->string('titulo_eleitor_zona')->nullable();
            $table->string('cert_reservista_num')->nullable();
            $table->string('cert_reservista_categoria')->nullable();
        });
        Schema::create('usuario_contas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('banco')->nullable();
            $table->string('agencia')->nullable();
            $table->string('conta')->nullable();
            $table->boolean('pix')->default(false);
            $table->string('tipochavepix')->nullable();
            $table->string('chavepix')->nullable();
        });
        Schema::create('usuario_dependentes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo')->nullable();
            $table->string('outro_tipo')->nullable();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->date('nascimento')->nullable();
        });
        Schema::create('area_etiquetas', function (Blueprint $table) {
            $table->id();
            $table->string('label')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
        });
        Schema::create('curriculo_telefone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('numero')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('principal')->default(false);
        });
        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->boolean('imagem')->default(false);
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->integer('bytes')->nullable();
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->string('disco')->nullable();
            $table->timestamps();
        });
        Schema::create('documentos_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->unsignedBigInteger('arquivo_id')->nullable();
            $table->string('tipo')->nullable();
        });
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->timestamps();
        });
    }
}
