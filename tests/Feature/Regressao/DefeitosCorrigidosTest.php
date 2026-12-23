<?php

namespace Tests\Feature\Regressao;

use App\Http\Middleware\CheckPasswordReset;
use App\Jobs\JobExportaExcel;
use App\Models\FeedbackCurriculo;
use App\Models\PontoEletronico;
use App\Support\EmBlocos;
use App\Support\LimiteDeMemoria;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PDF;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Um teste por defeito real já corrigido, para ele não voltar.
 * Ao corrigir um bug, acrescente aqui (ou no teste do módulo) o caso que o reproduz.
 */
class DefeitosCorrigidosTest extends TestCase
{
    use BancoCompleto;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->criarBancoCompleto();
    }

    /** A rota que grava a senha estava sem nome e a tela do link do e-mail dava erro 500. */
    public function test_link_de_redefinicao_de_senha_abre(): void
    {
        $this->get(route('password.reset', ['token' => 'qualquer']))
            ->assertOk()
            ->assertSee(route('password.update'), false);
    }

    /** Link com identificador cifrado adulterado dava erro 500. */
    public function test_identificador_adulterado_responde_nao_encontrado(): void
    {
        Route::get('_regressao/adulterado', fn () => throw new DecryptException('payload inválido'));

        $this->getJson('_regressao/adulterado')->assertNotFound()->assertJson(['msg' => 'Registro não encontrado.']);
    }

    /** O download chamava um método que não existe no model Arquivo. */
    public function test_download_de_anexo_inexistente_responde_nao_encontrado(): void
    {
        [, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        foreach (array_keys(config('filesystems.disks')) as $disco) {
            Storage::fake($disco);
        }
        $this->withoutMiddleware(CheckPasswordReset::class);

        $this->actingAs($usuario)->get(route('g.administracao.clientes.anexo-download', ['arquivo' => 'nao-existe.pdf']))
            ->assertNotFound();
    }

    /** A edição do resultado de exame abria duas transações e fechava uma: respondia "Editou" e não gravava. */
    public function test_edicao_de_resultado_de_exame_grava(): void
    {
        [, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);
        $id = $this->inserir('exame_funcionarios', ['respostas' => '{}']);
        $nivel = DB::transactionLevel();

        $this->actingAs($usuario)
            ->postJson('g/controle-exames/salvaUpdate', ['tipo' => 'update', 'id' => $id, 'respostas' => ['campo' => 'novo valor']])
            ->assertStatus(201);

        $this->assertSame($nivel, DB::transactionLevel(), 'Ficou transação aberta: o banco desfaz tudo no fim da requisição.');
        $this->assertStringContainsString('novo valor', (string) DB::table('exame_funcionarios')->where('id', $id)->value('respostas'));
    }

    /** A edição de ocorrência carregava um relacionamento que não existe e nunca abria. */
    public function test_edicao_de_ocorrencia_abre_com_as_respostas(): void
    {
        [$empresa, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);
        $id = DB::table('ocorrencias')->insertGetId([
            'assunto' => 'Regressão', 'quem_criou' => $usuario->id, 'status' => 'aberto', 'tipo' => 'interna',
            'empresa_id' => $empresa->id, 'cliente_id' => $empresa->id,
        ]);
        $rota = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => str_ends_with($r->getActionName(), 'OcorrenciaController@edit'));

        $this->actingAs($usuario)->getJson(str_replace('{ocorrencia}', (string) $id, $rota->uri()))
            ->assertOk()
            ->assertJson(['id' => $id])
            ->assertJsonStructure(['respostas']);
    }

    /** Colaborador sem vaga aberta derrubava a busca de colaborador com erro 500. */
    public function test_busca_de_colaborador_funciona_sem_vaga_aberta(): void
    {
        [$empresa, $usuario] = $this->entrarComTudoLiberado();
        $this->criarColaboradorSemVaga($empresa->id, 'Maria Sem Vaga');

        foreach (['colaboradorIntermitente', 'colaboradorCih', 'colaboradores'] as $metodo) {
            $resposta = $this->actingAs($usuario)->getJson($this->uriDaAcao("AutoCompletesController@{$metodo}").'?busca=Maria&rows=10');

            $resposta->assertOk();
            $this->assertStringStartsWith('MARIA SEM VAGA', mb_strtoupper((string) $resposta->json('0.label')), $metodo);
        }
    }

    /** Entrevista de quem não tem vaga nem formação dava erro 500 ao abrir e ao exportar. */
    public function test_parecer_rh_abre_e_exporta_sem_vaga_e_sem_formacao(): void
    {
        [$empresa, $usuario] = $this->entrarComTudoLiberado();
        $feedback = $this->criarColaboradorSemVaga($empresa->id, 'Jose Sem Vaga');
        Queue::fake();

        $this->actingAs($usuario)->getJson("g/entrevistas/parecer_rh/{$feedback}/editar")->assertOk();
        $this->actingAs($usuario)->postJson($this->uriDaAcao('ParecerRhController@export'), ['selecionados' => [$feedback]])->assertOk();

        Queue::assertPushed(JobExportaExcel::class);
    }

    /** A ficha em PDF filtrava por uma coluna que parecer_rh não tem: sempre erro 500. */
    public function test_ficha_do_parecer_rh_so_sai_para_a_propria_empresa(): void
    {
        [$empresa, $usuario] = $this->entrarComTudoLiberado();
        [$outra, $deFora] = $this->criarEmpresaEUsuario();
        $parecer = $this->inserir('parecer_rh', ['feedback_id' => $this->criarColaboradorSemVaga($empresa->id, 'Ana Ficha')]);
        PDF::shouldReceive('loadView')->once()->andReturnSelf();
        PDF::shouldReceive('setPaper')->once();
        PDF::shouldReceive('stream')->once()->andReturn(response('pdf'));
        $uri = $this->uriDaAcao('ParecerRhController@getFichaPdf');

        $this->actingAs($usuario)->post($uri, ['id' => $parecer])->assertOk();
        $this->actingAs($deFora)->post($uri, ['id' => $parecer])->assertNotFound();
    }

    /** A soma do banco chega como texto e o relatório sintético de ponto dava erro 500. */
    public function test_tempo_do_ponto_aceita_a_soma_vinda_do_banco(): void
    {
        $this->assertSame('1h:30m', PontoEletronico::formataTempo('90'));
    }

    /** A exportação em blocos não pode perder nem repetir registro quando a ordenação empata. */
    public function test_exportacao_em_blocos_percorre_todos_os_registros(): void
    {
        [$empresa] = $this->entrarComTudoLiberado();
        $ids = array_map(fn () => $this->criarColaboradorSemVaga($empresa->id, 'Mesmo Nome'), range(1, 5));

        $lidos = EmBlocos::de(FeedbackCurriculo::query()->withoutGlobalScopes()->with('Curriculo'), 2)->pluck('id')->all();

        $this->assertSame($ids, $lidos);
    }

    /** Exportações grandes estouravam a memória; o piso nunca pode reduzir o que o servidor já dá. */
    public function test_limite_de_memoria_so_aumenta(): void
    {
        $original = ini_get('memory_limit');

        try {
            ini_set('memory_limit', '700M');
            LimiteDeMemoria::garantir('256M');
            $this->assertSame('700M', ini_get('memory_limit'));

            LimiteDeMemoria::garantir('800M');
            $this->assertSame('800M', ini_get('memory_limit'));
        } finally {
            ini_set('memory_limit', $original);
        }
    }

    private function entrarComTudoLiberado(): array
    {
        [$empresa, $usuario] = $this->criarEmpresaEUsuario();
        Gate::before(fn () => true);
        $this->withoutMiddleware(CheckPasswordReset::class);

        return [$empresa, $usuario];
    }

    private function criarColaboradorSemVaga(int $empresaId, string $nome): int
    {
        $curriculo = $this->inserir('curriculos', ['nome' => $nome, 'email' => 'colaborador@exemplo.test', 'nascimento' => '1990-01-01']);
        $feedback = $this->inserir('feedback_curriculos', ['empresa_id' => $empresaId, 'curriculo_id' => $curriculo, 'vagas_abertas_id' => null]);
        $this->inserir('admissoes', ['feedback_id' => $feedback, 'status' => 'ADMITIDO', 'tipo_admissao' => 'INTERMITENTE', 'data_admissao' => '2025-01-01']);

        return $feedback;
    }

    private function uriDaAcao(string $acao): string
    {
        return collect(Route::getRoutes()->getRoutes())->first(fn ($r) => str_ends_with($r->getActionName(), $acao))->uri();
    }
}
