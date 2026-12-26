<?php

namespace Tests\Feature\Recrutamento;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Listagem de Recrutamento: tenant, payload enxuto e queries estáveis.
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class RecrutamentoListagemTest extends TestCase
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

    public function test_listagem_nao_devolve_candidato_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1001, 'Ana Local');
        $this->prepararEmpresa(20, 2);
        $this->inserirCandidato(20, 2001, 'Bruno Outra');

        $this->actingAs($this->usuario(1));

        $response = $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20]);

        $response->assertOk();
        $ids = collect($response->json('dados.items'))->pluck('id')->all();
        $this->assertSame([1001], $ids);
        $this->assertSame(1, $response->json('total'));
    }

    public function test_listagem_nao_devolve_candidato_da_empresa_em_vaga_de_outra(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->prepararEmpresa(20, 2);
        $this->inserirCandidato(10, 1005, 'Local Na Vaga Local');
        $this->inserirCandidato(10, 1006, 'Local Na Vaga Alheia', vagaAbertaId: 20);

        $this->actingAs($this->usuario(1));

        $ids = collect($this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items'))->pluck('id')->all();

        $this->assertSame([1005], $ids);
    }

    public function test_listagem_nao_devolve_candidato_de_outra_empresa_na_nossa_vaga(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->prepararEmpresa(20, 2);
        $this->inserirCandidato(10, 1007, 'Dono Da Vaga');
        $this->inserirCandidato(20, 2007, 'Outro User Na Nossa Vaga', vagaAbertaId: 10);

        $this->actingAs($this->usuario(1));

        $ids = collect($this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items'))->pluck('id')->all();

        $this->assertSame([1007], $ids);
    }

    public function test_editar_nao_abre_curriculo_fora_do_recorte_da_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->prepararEmpresa(20, 2);
        $this->inserirCandidato(10, 1008, 'Pode Editar');
        $this->inserirCandidato(10, 1009, 'Vaga Alheia', vagaAbertaId: 20);
        $this->inserirCandidato(20, 2008, 'Outra Empresa');

        $this->actingAs($this->usuario(1));

        $this->getJson('/g/curriculos/recrutamentos/1008/editar')
            ->assertOk()
            ->assertJsonPath('id', 1008);
        $this->getJson('/g/curriculos/recrutamentos/1009/editar')->assertNotFound();
        $this->getJson('/g/curriculos/recrutamentos/2008/editar')->assertNotFound();
    }

    public function test_editar_traz_so_o_contrato_do_modal(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1017, 'Modal Contrato', comFeedback: true, experiencias: 1, qualificacoes: 1, usuarioLidoId: 1);
        DB::table('curriculo_telefone')->insert([
            'id' => 3017,
            'curriculo_id' => 1017,
            'tipo' => 'whatsapp',
            'pais' => '55',
            'numero' => '91999999999',
            'ramal' => null,
            'detalhe' => 'principal',
            'principal' => 1,
        ]);
        DB::table('escolaridades')->insert([
            'id' => 7,
            'tipo' => ' - Ensino Medio',
        ]);
        DB::table('curriculos')->where('id', 1017)->update([
            'cnh' => 'B',
            'end_numero' => '100',
            'complemento' => 'Casa',
            'bairro' => 'Centro',
            'municipio' => 'Belem',
            'uf' => 'PA',
            'cep' => '66000-000',
            'municipio_id' => 1,
            'formacao' => 7,
            'formacao_curso' => 'ADM',
            'formacao_status' => 'Completo',
            'formacao_instituicao' => 'UFPA',
            'filiacao_pai' => 'Pai',
            'filiacao_mae' => 'Mae',
            'cid' => 'Z00',
            'viajar' => 0,
            'datalido' => '2026-01-01 10:00:00',
            'lido' => 1,
        ]);
        DB::table('feedback_curriculos')->where('curriculo_id', 1017)->update([
            'vaga_id' => 10,
            'vagas_abertas_id' => 10,
            'cliente_id' => 10,
            'telefone_id' => 3017,
            'obs' => 'ok',
            'envia_mail_proxima_etapa' => 1,
            'envia_whatsapp' => 0,
        ]);
        DB::table('simulado_vagas')->insert([
            'id' => 55,
            'vaga_id' => 10,
            'empresa_id' => 10,
        ]);

        $this->actingAs($this->usuario(1));

        $payload = $this->getJson('/g/curriculos/recrutamentos/1017/editar')
            ->assertOk()
            ->json();

        $this->assertSame(1017, $payload['id']);
        $this->assertSame('MODAL CONTRATO', $payload['nome']);
        $this->assertSame('B', $payload['cnh']);
        $this->assertSame('RH Teste', $payload['usuario']['nome']);
        $this->assertSame('Ensino Medio', $payload['formacao']['tipo']);
        $this->assertSame('Analista', $payload['vaga_aberta']['vaga_selecionada']['nome']);
        $this->assertSame('whatsapp', $payload['telefones'][0]['tipo']);
        $this->assertSame('55', $payload['telefones'][0]['pais']);
        $this->assertNull($payload['telefones'][0]['ramal']);
        $this->assertSame('principal', $payload['telefones'][0]['detalhe']);
        $this->assertSame('sim', $payload['feed_back']['selecionado']);
        $this->assertSame(10, $payload['feed_back']['vaga_id']);
        $this->assertSame(10, $payload['feed_back']['vagas_abertas_id']);
        $this->assertSame(3017, $payload['feed_back']['telefone_id']);
        $this->assertTrue($payload['feed_back']['envia_mail_proxima_etapa']);
        $this->assertFalse($payload['feed_back']['envia_whatsapp']);
        $this->assertSame('Analista', $payload['feed_back']['vaga_aberta']['vaga_selecionada']['nome']);
        $this->assertSame('Belem', $payload['feed_back']['vaga_aberta']['municipio']['nome']);
        $this->assertSame(55, $payload['feed_back']['vaga_aberta']['vaga_selecionada']['simulado_vaga'][0]['id']);
        $this->assertSame(10, $payload['feed_back']['cliente_id']);
        $this->assertSame('Empresa', $payload['experiencias'][0]['empresa']);
        $this->assertSame('Curso 0', $payload['qualificacoes'][0]['nome']);

        foreach ([
            'idade', 'endereco_completo', 'rg_format', 'deleted_at', 'naturalidade',
            'nacionalidade', 'carteira_trabalho', 'cnh_vencimento', 'rg_data_emissao',
            'disponibilidade_sabado', 'usuario_lido', 'vaga_pretendida', 'updated_at',
        ] as $campo) {
            $this->assertArrayNotHasKey($campo, $payload);
        }

        $this->assertArrayNotHasKey('login', $payload['usuario']);
        $this->assertArrayNotHasKey('device_token', $payload['usuario']);
        $this->assertArrayNotHasKey('descricao', $payload['vaga_aberta']);
        $this->assertArrayNotHasKey('titulo', $payload['vaga_aberta']);
        $this->assertArrayNotHasKey('empresa_id', $payload['vaga_aberta']);
        $this->assertArrayNotHasKey('fc_token', $payload['feed_back']);
        $this->assertArrayNotHasKey('vaga_aberta_municipio', $payload['feed_back']);
        $this->assertArrayNotHasKey('quem_marcou', $payload['feed_back']);
        $this->assertArrayNotHasKey('tel_principal', $payload['feed_back']);
        $this->assertArrayNotHasKey('cliente', $payload['feed_back']);
        $this->assertArrayNotHasKey('tipo_text', $payload['telefones'][0]);
        $this->assertArrayNotHasKey('sonumero', $payload['telefones'][0]);
        $this->assertArrayNotHasKey('duracao_segundos', $payload['feed_back']['vaga_aberta']['vaga_selecionada']['simulado_vaga'][0]);
        $this->assertArrayNotHasKey('curriculo_id', $payload['experiencias'][0]);
        $this->assertEqualsCanonicalizing([
            'id', 'nome', 'cpf', 'rg', 'orgao_expeditor', 'cnh', 'nascimento', 'sexo', 'estado_civil',
            'email', 'filiacao_pai', 'filiacao_mae', 'cep', 'logradouro', 'end_numero', 'complemento',
            'bairro', 'municipio', 'uf', 'municipio_id', 'formacao_curso', 'formacao_status',
            'formacao_instituicao', 'pcd', 'cid', 'viajar', 'lido', 'datalido', 'atualizacao',
            'qualificacoes', 'experiencias', 'vaga_aberta', 'formacao', 'telefones', 'usuario', 'feed_back',
        ], array_keys($payload));
    }

    public function test_editar_nao_traz_feedback_de_outra_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1018, 'Feedback Alheio');
        DB::table('feedback_curriculos')->insert([
            'id' => 9018,
            'empresa_id' => 20,
            'curriculo_id' => 1018,
            'selecionado' => 'sim',
            'contato_realizado' => 1,
            'interesse' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->usuario(1));

        $this->getJson('/g/curriculos/recrutamentos/1018/editar')
            ->assertOk()
            ->assertJsonPath('id', 1018)
            ->assertJsonPath('feed_back', null);
    }

    public function test_feedback_de_outra_empresa_nao_entra_no_payload(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1016, 'Sem Feedback Local');
        DB::table('feedback_curriculos')->insert([
            'id' => 9016,
            'empresa_id' => 20,
            'curriculo_id' => 1016,
            'selecionado' => 'sim',
            'contato_realizado' => 1,
            'interesse' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->usuario(1));

        $item = $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items.0');

        $this->assertSame(1016, $item['id']);
        $this->assertNull($item['feed_back']);
    }

    public function test_payload_da_listagem_traz_so_os_campos_da_tela(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1002, 'Carla Tela', comFeedback: true, experiencias: 1, qualificacoes: 2);

        $this->actingAs($this->usuario(1));

        $item = $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items.0');

        $this->assertSame(1002, $item['id']);
        $this->assertSame('CARLA TELA', $item['nome']);
        $this->assertSame('000.000.000-00', $item['cpf']);
        $this->assertSame('PA', $item['uf_vaga']);
        $this->assertFalse($item['pcd']);
        $this->assertFalse($item['lido']);
        $this->assertNotEmpty($item['created_at']);
        $this->assertNotEmpty($item['ctoken']);
        $this->assertSame(1, $item['experiencias_count']);
        $this->assertSame(2, $item['qualificacoes_count']);
        $this->assertSame('Analista', $item['vaga_aberta']['vaga_selecionada']['nome']);
        $this->assertSame('Belem', $item['vaga_aberta']['municipio']['nome']);
        $this->assertSame('PA', $item['vaga_aberta']['municipio']['uf']);
        $this->assertSame('sim', $item['feed_back']['selecionado']);
        $this->assertTrue($item['feed_back']['contato_realizado']);
        $this->assertTrue($item['feed_back']['interesse']);

        $this->assertArrayNotHasKey('email', $item);
        $this->assertArrayNotHasKey('rg', $item);
        $this->assertArrayNotHasKey('nascimento', $item);
        $this->assertArrayNotHasKey('idade', $item);
        $this->assertArrayNotHasKey('endereco_completo', $item);
        $this->assertArrayNotHasKey('rg_format', $item);
        $this->assertArrayNotHasKey('logradouro', $item);
        $this->assertArrayNotHasKey('vaga_pretendida', $item);
        $this->assertArrayNotHasKey('descricao', $item['vaga_aberta']);
        $this->assertArrayNotHasKey('titulo', $item['vaga_aberta']);
        $this->assertArrayNotHasKey('empresa_id', $item['vaga_aberta']);
        $this->assertArrayNotHasKey('categoria_id', $item['vaga_aberta']['vaga_selecionada']);
        $this->assertArrayNotHasKey('id', $item['feed_back']);
        $this->assertArrayNotHasKey('curriculo_id', $item['feed_back']);
        $this->assertArrayNotHasKey('vaga_aberta_municipio', $item['feed_back']);
        $this->assertArrayNotHasKey('fc_token', $item['feed_back']);
    }

    public function test_listagem_omite_candidato_com_parecer_rh(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1003, 'Diego Rh', comFeedback: true, comParecerRh: true);
        $this->inserirCandidato(10, 1004, 'Elena Livre');

        $this->actingAs($this->usuario(1));

        $ids = $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])
            ->assertOk()
            ->json('dados.items');

        $this->assertSame([1004], collect($ids)->pluck('id')->all());
    }

    public function test_quantidade_de_queries_nao_cresce_por_linha(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1010, 'Linha Um', comFeedback: true);
        $this->inserirCandidato(10, 1011, 'Linha Dois', comFeedback: true);

        $this->actingAs($this->usuario(1));
        $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])->assertOk();

        $queriesDuasLinhas = $this->contarQueriesListagem();

        $this->inserirCandidato(10, 1012, 'Linha Tres', comFeedback: true);
        $this->inserirCandidato(10, 1013, 'Linha Quatro', comFeedback: true);
        $this->inserirCandidato(10, 1014, 'Linha Cinco', comFeedback: true);
        $this->inserirCandidato(10, 1015, 'Linha Seis', comFeedback: true);

        $queriesSeisLinhas = $this->contarQueriesListagem();

        $this->assertSame(
            $queriesDuasLinhas,
            $queriesSeisLinhas,
            'A listagem ainda dispara query extra por candidato.'
        );
        $this->assertLessThan(20, $queriesSeisLinhas);
    }

    public function test_pages_acima_do_teto_fica_limitado(): void
    {
        $this->prepararEmpresa(10, 1);
        $senha = bcrypt('secret');
        for ($i = 0; $i < 101; $i++) {
            $this->inserirCandidato(10, 1100 + $i, 'Teto ' . $i, senha: $senha);
        }

        $this->actingAs($this->usuario(1));

        $response = $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 500]);
        $response->assertOk();
        $this->assertCount(100, $response->json('dados.items'));
        $this->assertSame(101, $response->json('total'));
        $this->assertSame(2, $response->json('ultima'));
    }

    public function test_pdf_nao_abre_curriculo_fora_do_recorte_da_empresa(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->prepararEmpresa(20, 2);
        $this->inserirCandidato(10, 1020, 'Pdf Local');
        $this->inserirCandidato(10, 1021, 'Pdf Vaga Alheia', vagaAbertaId: 20);
        $this->inserirCandidato(20, 2020, 'Pdf Outra Empresa');

        $this->actingAs($this->usuario(1));

        $this->get($this->urlPdf(1020))->assertOk();
        $this->get($this->urlPdf(1021))->assertNotFound();
        $this->get($this->urlPdf(2020))->assertNotFound();
        $this->get('/g/curriculos/recrutamentos/token-invalido')->assertNotFound();
        $this->get('/g/curriculos/recrutamentos/1020')->assertNotFound();
        $this->get('/g/entrevistas/entrevista-rh/curriculo/2020')->assertNotFound();
        $this->get('/g/entrevistas/entrevista-gestor/curriculo/2020')->assertNotFound();
    }

    public function test_pdf_gera_com_carga_enxuta_e_id_numerico(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1022, 'Pdf Contrato', experiencias: 1, qualificacoes: 1);
        DB::table('curriculo_telefone')->insert([
            'id' => 3022,
            'curriculo_id' => 1022,
            'tipo' => 'whatsapp',
            'pais' => '55',
            'numero' => '91988887777',
            'principal' => 1,
        ]);
        DB::table('escolaridades')->insert([
            'id' => 8,
            'tipo' => ' - Ensino Medio',
        ]);
        DB::table('curriculos')->where('id', 1022)->update([
            'sexo' => 'feminino',
            'estado_civil' => 'solteiro',
            'cnh' => 'B',
            'end_numero' => '10',
            'bairro' => 'Centro',
            'municipio' => 'Belem',
            'uf' => 'PA',
            'cep' => '66000-000',
            'municipio_id' => 1,
            'formacao' => 8,
            'formacao_curso' => 'ADM',
            'formacao_status' => 'Completo',
            'formacao_instituicao' => 'UFPA',
            'viajar' => 1,
        ]);

        $this->actingAs($this->usuario(1));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get($this->urlPdf(1022));
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertTrue(
            $queries->contains(fn (string $sql) => str_contains($sql, 'curriculos') && str_contains($sql, 'nome')),
            'O PDF precisa selecionar as colunas impressas do curriculo.'
        );
        $this->assertFalse(
            $queries->contains(fn (string $sql) => str_contains($sql, 'filiacao_pai') || str_contains($sql, 'curriculos"."*') || str_contains($sql, 'curriculos.*')),
            'O PDF ainda carrega o curriculo completo.'
        );

        $this->get('/g/entrevistas/entrevista-rh/curriculo/1022')
            ->assertOk();
        $this->get('/g/entrevistas/entrevista-gestor/curriculo/1022')
            ->assertOk();
    }

    public function test_pdf_queries_nao_crescem_com_experiencias(): void
    {
        $this->prepararEmpresa(10, 1);
        $this->inserirCandidato(10, 1023, 'Pdf Uma Exp', experiencias: 1);
        $this->inserirCandidato(10, 1024, 'Pdf Tres Exp', experiencias: 3);

        $this->actingAs($this->usuario(1));
        $this->get($this->urlPdf(1023))->assertOk();

        $queriesUma = $this->contarQueriesPdf(1023);
        $queriesTres = $this->contarQueriesPdf(1024);

        $this->assertSame($queriesUma, $queriesTres, 'O PDF ainda dispara query extra por experiencia.');
    }

    private function urlPdf(int $id): string
    {
        return '/g/curriculos/recrutamentos/' . rawurlencode(Crypt::encrypt($id));
    }

    private function contarQueriesPdf(int $id): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($this->urlPdf($id))->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();
        DB::flushQueryLog();

        return $total;
    }

    private function contarQueriesListagem(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->postJson('/g/curriculos/recrutamentos/atualizar', ['pages' => 20])->assertOk();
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
        DB::table('clientes')->insert([
            'id' => $empresaId,
            'cnpj' => '11.222.333/0001-81',
            'nome' => 'Empresa Teste',
            'tipo' => 'Pessoa Jurídica',
            'nome_fantasia' => 'Empresa Teste',
            'razao_social' => 'Empresa Teste LTDA',
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('cliente_configs')->insert([
            'cliente_id' => $empresaId,
            'envia_whatsapp' => 0,
        ]);
        DB::table('municipios')->insertOrIgnore([
            'id' => 1,
            'nome' => 'Belem',
            'uf' => 'PA',
        ]);
        DB::table('vagas')->insert([
            'id' => $empresaId,
            'nome' => 'Analista',
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'categoria_id' => 9,
            'cbo_id' => 8,
        ]);
        DB::table('vagas_abertas')->insert([
            'id' => $empresaId,
            'vaga_id' => $empresaId,
            'titulo' => 'Vaga Teste',
            'descricao' => str_repeat('Descricao longa da vaga. ', 40),
            'municipio_id' => 1,
            'ativo' => 1,
            'ativo_sistema' => 1,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function usuario(int $id): User
    {
        return User::query()->findOrFail($id);
    }

    private function inserirCandidato(
        int $empresaId,
        int $curriculoId,
        string $nome,
        bool $comFeedback = false,
        bool $comParecerRh = false,
        int $experiencias = 0,
        int $qualificacoes = 0,
        ?string $senha = null,
        ?int $vagaAbertaId = null,
        ?int $usuarioLidoId = null
    ): void {
        DB::table('users')->insert([
            'id' => $curriculoId,
            'nome' => $nome,
            'login' => 'cand' . $curriculoId . '@teste.local',
            'password' => $senha ?? bcrypt('secret'),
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
            'rg' => '123456',
            'orgao_expeditor' => 'SSP',
            'nascimento' => '1990-01-01',
            'logradouro' => 'Rua Teste',
            'email' => 'cand' . $curriculoId . '@teste.local',
            'vaga_pretendida' => $vagaAbertaId ?? $empresaId,
            'pcd' => 0,
            'uf_vaga' => 'PA',
            'lido' => 0,
            'usuario_lido' => $usuarioLidoId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($comFeedback) {
            $feedbackId = $curriculoId + 5000;
            DB::table('feedback_curriculos')->insert([
                'id' => $feedbackId,
                'empresa_id' => $empresaId,
                'curriculo_id' => $curriculoId,
                'selecionado' => 'sim',
                'contato_realizado' => 1,
                'interesse' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($comParecerRh) {
                DB::table('parecer_rh')->insert([
                    'id' => $curriculoId + 8000,
                    'feedback_id' => $feedbackId,
                ]);
            }
        }

        for ($i = 0; $i < $experiencias; $i++) {
            DB::table('curriculo_experiencias')->insert([
                'curriculo_id' => $curriculoId,
                'empresa' => 'Empresa',
                'cargo' => 'Cargo',
            ]);
        }

        for ($i = 0; $i < $qualificacoes; $i++) {
            DB::table('curriculo_qualificacoes')->insert([
                'curriculo_id' => $curriculoId,
                'nome' => 'Curso ' . $i,
                'instituicao' => 'Instituicao',
            ]);
        }
    }

    private function garantirTabelas(): void
    {
        foreach ([
            'curriculo_qualificacoes',
            'curriculo_experiencias',
            'curriculo_atualizacaos',
            'curriculo_telefone',
            'escolaridades',
            'simulado_vagas',
            'parecer_rh',
            'feedback_curriculos',
            'curriculos',
            'vagas_abertas',
            'vagas',
            'municipios',
            'cliente_logotipo',
            'arquivos',
            'cliente_configs',
            'clientes',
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
            $table->string('nome')->nullable();
            $table->string('tipo')->nullable();
            $table->string('nome_fantasia')->nullable();
            $table->string('razao_social')->nullable();
            $table->string('cep')->nullable();
            $table->string('logradouro')->nullable();
            $table->string('numero')->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('municipio')->nullable();
            $table->string('uf')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->string('disco')->nullable();
            $table->timestamps();
        });

        Schema::create('cliente_logotipo', function (Blueprint $table) {
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });

        Schema::create('cliente_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->boolean('envia_whatsapp')->default(false);
        });

        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('uf')->nullable();
        });

        Schema::create('vagas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('categoria_id')->nullable();
            $table->string('nome')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('cbo_id')->nullable();
        });

        Schema::create('vagas_abertas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->string('titulo')->nullable();
            $table->text('descricao')->nullable();
            $table->unsignedBigInteger('municipio_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('ativo_sistema')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->string('rg')->nullable();
            $table->string('orgao_expeditor')->nullable();
            $table->string('cnh')->nullable();
            $table->string('nascimento')->nullable();
            $table->string('logradouro')->nullable();
            $table->string('end_numero')->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('municipio')->nullable();
            $table->string('uf')->nullable();
            $table->string('cep')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('vaga_pretendida')->nullable();
            $table->unsignedBigInteger('municipio_id')->nullable();
            $table->boolean('pcd')->default(false);
            $table->string('cid')->nullable();
            $table->boolean('viajar')->nullable();
            $table->string('uf_vaga')->nullable();
            $table->boolean('lido')->default(false);
            $table->unsignedBigInteger('formacao')->nullable();
            $table->string('formacao_instituicao')->nullable();
            $table->string('formacao_curso')->nullable();
            $table->string('formacao_status')->nullable();
            $table->unsignedBigInteger('usuario_lido')->nullable();
            $table->string('datalido')->nullable();
            $table->string('filiacao_pai')->nullable();
            $table->string('filiacao_mae')->nullable();
            $table->string('sexo')->nullable();
            $table->string('estado_civil')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculo_atualizacaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->timestamps();
        });

        Schema::create('curriculo_telefone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('tipo')->nullable();
            $table->string('pais')->nullable();
            $table->string('numero')->nullable();
            $table->string('ramal')->nullable();
            $table->string('detalhe')->nullable();
            $table->boolean('principal')->default(false);
        });

        Schema::create('escolaridades', function (Blueprint $table) {
            $table->id();
            $table->string('tipo')->nullable();
            $table->string('nome')->nullable();
        });

        Schema::create('simulado_vagas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('selecionado')->nullable();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->unsignedBigInteger('vagas_abertas_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('telefone_id')->nullable();
            $table->boolean('contato_realizado')->default(false);
            $table->boolean('interesse')->nullable();
            $table->string('data_entrevista')->nullable();
            $table->string('local_entrevista')->nullable();
            $table->text('obs')->nullable();
            $table->boolean('envia_mail_desclassificacao')->nullable();
            $table->boolean('envia_mail_provas')->nullable();
            $table->boolean('envia_mail_proxima_etapa')->nullable();
            $table->boolean('envia_whatsapp')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('parecer_rh', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id')->nullable();
        });

        Schema::create('curriculo_experiencias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('empresa')->nullable();
            $table->string('cargo')->nullable();
            $table->text('principais_atv')->nullable();
            $table->string('data_inicio')->nullable();
            $table->string('data_fim')->nullable();
            $table->string('referencia_nome')->nullable();
            $table->string('referencia_telefone')->nullable();
        });

        Schema::create('curriculo_qualificacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('nome')->nullable();
            $table->string('instituicao')->nullable();
            $table->string('mes_conclusao')->nullable();
            $table->integer('ano_conclusao')->nullable();
        });
    }
}
