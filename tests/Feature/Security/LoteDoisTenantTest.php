<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\FeriasPrevistaController;
use App\Http\Controllers\FilialController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\ParecerEntrevistaTecnicaController;
use App\Http\Controllers\PortariaController;
use App\Http\Controllers\PosAdmissaoController;
use App\Http\Requests\Entrevista\UpdateParecerEntrevistaTecnicaRequest;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Admissao;
use App\Models\Arquivo;
use App\Models\ClienteFilial;
use App\Models\DemissaoPrevista;
use App\Models\DocumentoParaAssinatura;
use App\Models\ParecerEntrevistaTecnica;
use App\Models\ResultadoIntegrado;
use App\Models\TreinamentoEvento;
use App\Models\User;
use App\Services\AssinaturaDigital\AssinaturaDigitalService;
use App\Services\Historico\MedidaAdministrativaService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Isolamento por empresa do lote 2 (T5–T15 do levantamento de queries de tenant).
 *
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class LoteDoisTenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
    }

    // ------------------------------------------------------------------
    // T15 — prova pública amarrada à sessão do candidato
    // ------------------------------------------------------------------

    public function test_prova_sem_sessao_do_candidato_retorna_403(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $this->postJson('/prova/grava-tempo', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'tempo' => 10])
            ->assertStatus(403);
        $this->postJson('/prova/responder', ['feedback_id' => 9, 'simulado_vaga_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/finalizar', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/get-simulado', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/salvar-vinculo', ['parente' => 'Irmão', 'nome' => 'Fulano'])
            ->assertStatus(403);
    }

    public function test_prova_com_feedback_de_outro_candidato_retorna_403(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $sessao = ['prova_candidato' => ['feedback_id' => 5, 'curriculo_id' => 50, 'empresa_id' => 10, 'vagas_abertas_id' => 3]];

        $this->withSession($sessao)
            ->postJson('/prova/responder', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_pergunta_id' => 1, 'simulado_resposta_id' => 1])
            ->assertStatus(403);

        $this->withSession($sessao)
            ->postJson('/prova/get-simulado', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // T14 — filial só é tratada pela empresa autenticada
    // ------------------------------------------------------------------

    public function test_filial_de_outra_empresa_retorna_404(): void
    {
        $this->actingAs($this->usuario(10));

        $this->expectException(HttpException::class);
        $this->chamarPrivado(app(FilialController::class), 'filialDaEmpresa', new ClienteFilial(['empresa_id' => 20]));
    }

    public function test_filial_da_propria_empresa_e_liberada(): void
    {
        $this->actingAs($this->usuario(10));

        $filial = new ClienteFilial(['empresa_id' => 10]);
        $this->assertSame($filial, $this->chamarPrivado(app(FilialController::class), 'filialDaEmpresa', $filial));
    }

    // ------------------------------------------------------------------
    // T10 — férias prevista só usa admissão da empresa autenticada
    // ------------------------------------------------------------------

    public function test_admissao_de_outra_empresa_nao_e_encontrada_nas_ferias_previstas(): void
    {
        $this->criarFeedback(30, 20);
        $this->criarAdmissao(300, 30);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        $this->chamarPrivado(app(FeriasPrevistaController::class), 'admissaoDaEmpresa', 300);
    }

    public function test_admissao_da_propria_empresa_e_encontrada_nas_ferias_previstas(): void
    {
        $this->criarFeedback(31, 10);
        $this->criarAdmissao(301, 31);
        $this->actingAs($this->usuario(10));

        $admissao = $this->chamarPrivado(app(FeriasPrevistaController::class), 'admissaoDaEmpresa', 301);

        $this->assertInstanceOf(Admissao::class, $admissao);
        $this->assertSame(301, (int) $admissao->id);
    }

    // ------------------------------------------------------------------
    // Assinatura com arquivo existente — registro e arquivo da mesma empresa
    // ------------------------------------------------------------------

    public function test_envio_assinatura_de_registro_de_outra_empresa_e_recusado(): void
    {
        $this->criarRegistroAssinavel(70, 20);

        $this->expectException(ValidationException::class);
        $this->chamarPrivado(app(AssinaturaDigitalService::class), 'garantirArquivoDaEmpresa', 10, 900, DemissaoPrevista::class, 70);
    }

    public function test_envio_assinatura_com_arquivo_sem_vinculo_com_a_empresa_e_recusado(): void
    {
        $this->criarRegistroAssinavel(71, 10);

        $this->expectException(ValidationException::class);
        $this->chamarPrivado(app(AssinaturaDigitalService::class), 'garantirArquivoDaEmpresa', 10, 900, DemissaoPrevista::class, 71);
    }

    public function test_envio_assinatura_com_anexo_do_proprio_registro_e_aceito(): void
    {
        $this->criarRegistroAssinavel(72, 10);
        DB::table('arquivos')->insert(['id' => 900]);
        DB::table('demissao_previstas_anexos')->insert(['demissao_prevista_id' => 72, 'arquivo_id' => 900]);

        $this->chamarPrivado(app(AssinaturaDigitalService::class), 'garantirArquivoDaEmpresa', 10, 900, DemissaoPrevista::class, 72);
        $this->assertTrue(true);
    }

    public function test_envio_assinatura_com_arquivo_de_documento_da_empresa_e_aceito(): void
    {
        $this->criarRegistroAssinavel(73, 10);
        $this->criarDocumentoAssinatura(901, 10, 900);

        $this->chamarPrivado(app(AssinaturaDigitalService::class), 'garantirArquivoDaEmpresa', 10, 900, DemissaoPrevista::class, 73);
        $this->assertTrue(true);
    }

    public function test_medida_administrativa_de_outra_empresa_nao_e_encontrada(): void
    {
        $this->criarFeedback(40, 20);
        $this->criarMedida(400, 40);
        $this->actingAs($this->usuario(10));

        $this->expectException(\Exception::class);
        $this->chamarPrivado(app(MedidaAdministrativaService::class), 'medidaDaEmpresa', 400);
    }

    public function test_medida_administrativa_da_propria_empresa_e_encontrada(): void
    {
        $this->criarFeedback(41, 10);
        $this->criarMedida(401, 41);
        $this->actingAs($this->usuario(10));

        $medida = $this->chamarPrivado(app(MedidaAdministrativaService::class), 'medidaDaEmpresa', 401);

        $this->assertSame(401, (int) $medida->id);
    }

    public function test_pdf_de_medida_de_outra_empresa_retorna_nulo(): void
    {
        $this->criarFeedback(42, 20);
        $this->criarMedida(402, 42);
        $this->actingAs($this->usuario(10));

        $this->assertNull(app(MedidaAdministrativaService::class)->buscarParaPDF(402));
    }

    public function test_historico_recusa_feedback_de_outra_empresa(): void
    {
        $this->criarFeedback(43, 20);
        $this->actingAs($this->usuario(10));

        $this->expectException(HttpException::class);
        $this->chamarPrivado(app(HistoricoController::class), 'garantirFeedbackDaEmpresa', 43);
    }

    public function test_busca_data_admissao_nao_usa_colaborador_de_outra_empresa(): void
    {
        $this->criarFeedback(44, 20);
        $this->criarAdmissao(440, 44);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        app(FeriasPrevistaController::class)->buscaDataAdmissao(Request::create('/', 'POST', [
            'colaborador_id' => 44,
        ]));
    }

    public function test_pdf_demissao_de_outra_empresa_retorna_404(): void
    {
        $this->criarFeedback(45, 20);
        $this->criarDemissao(450, 45);
        $this->actingAs($this->usuario(10));

        $publicId = \App\Support\RuntimePublicId::encode(450);

        $this->expectException(ModelNotFoundException::class);
        app(PosAdmissaoController::class)->demissaoPdf($publicId);
    }

    public function test_certificado_nao_lista_resultado_de_outra_empresa(): void
    {
        $this->criarFeedback(46, 20);
        $this->criarResultadoIntegrado(460, 46);
        $this->actingAs($this->usuario(10));

        $ids = ResultadoIntegrado::query()
            ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', 10))
            ->pluck('id');

        $this->assertFalse($ids->contains(460));
    }

    public function test_evento_de_treinamento_de_outra_empresa_nao_resolve_rota(): void
    {
        $this->criarEvento(470, 20);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        (new TreinamentoEvento())->resolveRouteBinding(470);
    }

    public function test_evento_de_treinamento_da_propria_empresa_resolve_rota(): void
    {
        $this->criarEvento(471, 10);
        $this->actingAs($this->usuario(10));

        $evento = (new TreinamentoEvento())->resolveRouteBinding(471);

        $this->assertSame(471, (int) $evento->id);
    }

    public function test_portaria_nao_abre_resultado_de_outra_empresa(): void
    {
        $this->criarFeedback(47, 20);
        $this->criarResultadoIntegrado(471, 47);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        app(PortariaController::class)->edit(47);
    }

    public function test_resultado_integrado_de_outra_empresa_nao_resolve_rota(): void
    {
        $this->criarFeedback(49, 20);
        $this->criarResultadoIntegrado(490, 49);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        (new ResultadoIntegrado())->resolveRouteBinding(490);
    }

    public function test_admissao_de_outra_empresa_nao_resolve_rota(): void
    {
        $this->criarFeedback(50, 20);
        $this->criarAdmissao(500, 50);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        (new Admissao())->resolveRouteBinding(500);
    }

    public function test_pos_admissao_nao_abre_admissao_de_outra_empresa(): void
    {
        $this->criarFeedback(51, 20);
        $this->criarAdmissao(510, 51);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        app(PosAdmissaoController::class)->edit(51);
    }

    public function test_parecer_tecnico_de_outra_empresa_nao_atualiza(): void
    {
        $this->criarFeedback(48, 20);
        $this->criarParecerTecnico(480, 48);
        $this->actingAs($this->usuario(10));

        $parecer = ParecerEntrevistaTecnica::query()->findOrFail(480);
        $request = UpdateParecerEntrevistaTecnicaRequest::create('/', 'PUT', []);

        $this->expectException(HttpException::class);
        app(ParecerEntrevistaTecnicaController::class)->update($request, $parecer);
    }

    public function test_treinamento_evento_expoe_anexos_pela_pivot_propria(): void
    {
        $relacao = (new TreinamentoEvento())->Anexos();

        $this->assertInstanceOf(BelongsToMany::class, $relacao);
        $this->assertInstanceOf(Arquivo::class, $relacao->getRelated());
        $this->assertSame('treinamento_evento_id', $relacao->getForeignPivotKeyName());
        $this->assertSame('arquivo_id', $relacao->getRelatedPivotKeyName());
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function chamarPrivado(object $controller, string $metodo, ...$argumentos): mixed
    {
        $method = new \ReflectionMethod($controller, $metodo);
        $method->setAccessible(true);

        return $method->invokeArgs($controller, $argumentos);
    }

    private function usuario(int $empresaId): User
    {
        $user = new User([
            'nome' => 'Ator',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => true,
            'empresa_id' => $empresaId,
        ]);
        $user->id = 5000 + $empresaId;

        return $user;
    }

    private function criarFeedback(int $id, int $empresaId): void
    {
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarRegistroAssinavel(int $id, int $empresaId): void
    {
        $tabela = (new DemissaoPrevista())->getTable();
        if (!Schema::hasTable($tabela)) {
            Schema::create($tabela, function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
        $tabelaDocumento = (new DocumentoParaAssinatura())->getTable();
        if (!Schema::hasTable($tabelaDocumento)) {
            Schema::create($tabelaDocumento, function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->unsignedBigInteger('arquivo_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('arquivos')) {
            Schema::create('arquivos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->softDeletes();
            });
        }
        if (!Schema::hasTable('demissao_previstas_anexos')) {
            Schema::create('demissao_previstas_anexos', function (Blueprint $table) {
                $table->unsignedBigInteger('demissao_prevista_id');
                $table->unsignedBigInteger('arquivo_id');
            });
        }

        DB::table($tabela)->insert(['id' => $id, 'empresa_id' => $empresaId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function criarDocumentoAssinatura(int $id, int $empresaId, int $arquivoId): void
    {
        DB::table((new DocumentoParaAssinatura())->getTable())->insert(['id' => $id, 'empresa_id' => $empresaId, 'arquivo_id' => $arquivoId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function criarAdmissao(int $id, int $feedbackId): void
    {
        DB::table('admissoes')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'status' => 'ADMITIDO',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarMedida(int $id, int $feedbackId): void
    {
        DB::table('medida_administrativas')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarDemissao(int $id, int $feedbackId): void
    {
        DB::table('demissaos')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarResultadoIntegrado(int $id, int $feedbackId): void
    {
        DB::table('resultado_integrados')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarParecerTecnico(int $id, int $feedbackId): void
    {
        DB::table('parecer_entrevista_tecnica')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarEvento(int $id, int $clienteId): void
    {
        DB::table('treinamento_eventos')->insert([
            'id' => $id,
            'cliente_id' => $clienteId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function garantirTabelas(): void
    {
        if (!Schema::hasTable('feedback_curriculos')) {
            Schema::create('feedback_curriculos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->unsignedBigInteger('curriculo_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        // ScopeOrderFeedback ordena por curriculos.nome dentro do whereHas.
        if (!Schema::hasTable('curriculos')) {
            Schema::create('curriculos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->string('nome')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('admissoes')) {
            Schema::create('admissoes', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->string('status')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('medida_administrativas')) {
            Schema::create('medida_administrativas', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('demissaos')) {
            Schema::create('demissaos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('resultado_integrados')) {
            Schema::create('resultado_integrados', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('parecer_entrevista_tecnica')) {
            Schema::create('parecer_entrevista_tecnica', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('treinamento_eventos')) {
            Schema::create('treinamento_eventos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('cliente_id')->nullable();
                $table->timestamps();
            });
        }
    }
}
