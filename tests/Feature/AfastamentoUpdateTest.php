<?php

namespace Tests\Feature;

use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Models\Afastamento;
use App\Models\FeedbackCurriculo;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Edição de afastamentos já cadastrados no histórico de admissão.
 * O front (Afastamento.vue) faz PUT em /historico/afastamento-historico/{feedback}
 * quando o primeiro item já tem id; antes não existia AfastamentoController@update.
 */
class AfastamentoUpdateTest extends TestCase
{
    private const EMPRESA = 10;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        // Esses dois middlewares consultam papéis/habilidades no banco; o teste usa SQLite
        // só com as tabelas do histórico. A permissão continua validada pelo middleware
        // `can:` (Authorize), via Gate definido abaixo.
        $this->withoutMiddleware([
            CarregaHabilidades::class,
            CheckPasswordReset::class,
        ]);
        $this->criarTabelas();
        Gate::define('admissao_historico_aba_afastamento', fn () => true);
    }

    public function test_put_atualiza_afastamento_existente_do_mesmo_feedback(): void
    {
        $feedbackId = $this->criarFeedback(1, self::EMPRESA);
        $afastamentoId = $this->criarAfastamento($feedbackId, 'Férias', '2026-01-10', '2026-01-20');

        $resposta = $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackId}", [
                'afastamento' => [[
                    'id' => $afastamentoId,
                    'feedback_id' => $feedbackId,
                    'motivo' => 'Licença médica',
                    'observacao' => 'Atestado anexado',
                    'periodo' => '05/02/2026 até 15/02/2026',
                ]],
            ]);

        $resposta->assertStatus(201);

        $atualizado = Afastamento::findOrFail($afastamentoId);
        $this->assertSame('Licença médica', $atualizado->motivo);
        $this->assertSame('Atestado anexado', $atualizado->observacao);
        $this->assertSame('2026-02-05', substr((string) $atualizado->data_inicio, 0, 10));
        $this->assertSame('2026-02-15', substr((string) $atualizado->data_fim, 0, 10));
        $this->assertSame(1, Afastamento::count(), 'Não deve criar registro novo ao editar');
    }

    public function test_put_nao_altera_afastamento_de_outro_historico(): void
    {
        $feedbackDoUsuario = $this->criarFeedback(1, self::EMPRESA);
        $feedbackAlheio = $this->criarFeedback(2, self::EMPRESA);
        $afastamentoAlheio = $this->criarAfastamento($feedbackAlheio, 'Férias', '2026-01-10', '2026-01-20');

        $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackDoUsuario}", [
                'afastamento' => [[
                    'id' => $afastamentoAlheio,
                    'motivo' => 'Alterado indevidamente',
                    'periodo' => '05/02/2026 até 15/02/2026',
                ]],
            ])
            ->assertStatus(404);

        $this->assertSame('Férias', Afastamento::findOrFail($afastamentoAlheio)->motivo);
    }

    public function test_put_nao_altera_feedback_de_outra_empresa(): void
    {
        $feedbackOutraEmpresa = $this->criarFeedback(3, 20);
        $afastamentoOutraEmpresa = $this->criarAfastamento($feedbackOutraEmpresa, 'Férias', '2026-01-10', '2026-01-20');

        $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackOutraEmpresa}", [
                'afastamento' => [[
                    'id' => $afastamentoOutraEmpresa,
                    'motivo' => 'Alterado indevidamente',
                    'periodo' => '05/02/2026 até 15/02/2026',
                ]],
            ])
            ->assertStatus(404);

        $this->assertSame('Férias', Afastamento::findOrFail($afastamentoOutraEmpresa)->motivo);
    }

    public function test_put_cria_item_novo_enviado_junto_com_itens_existentes(): void
    {
        $feedbackId = $this->criarFeedback(1, self::EMPRESA);
        $afastamentoId = $this->criarAfastamento($feedbackId, 'Férias', '2026-01-10', '2026-01-20');

        $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackId}", [
                'afastamento' => [
                    [
                        'id' => $afastamentoId,
                        'motivo' => 'Férias ajustadas',
                        'periodo' => '10/01/2026 até 20/01/2026',
                    ],
                    [
                        'novo' => true,
                        'motivo' => 'Licença',
                        'periodo' => '01/03/2026 até 05/03/2026',
                    ],
                ],
            ])
            ->assertStatus(201);

        $this->assertSame(2, Afastamento::where('feedback_id', $feedbackId)->count());

        $novo = Afastamento::where('feedback_id', $feedbackId)->where('id', '!=', $afastamentoId)->firstOrFail();
        $this->assertSame('Licença', $novo->motivo);
        $this->assertSame('2026-03-01', substr((string) $novo->data_inicio, 0, 10));
        $this->assertSame('2026-03-05', substr((string) $novo->data_fim, 0, 10));
    }

    public function test_post_cria_afastamento_novo_com_o_periodo_informado(): void
    {
        $feedbackId = $this->criarFeedback(1, self::EMPRESA);

        $this->actingAs($this->usuario(self::EMPRESA))
            ->postJson("/g/historico/afastamento-historico/{$feedbackId}", [
                'afastamento' => [[
                    'novo' => true,
                    'feedback_id' => $feedbackId,
                    'motivo' => 'Licença',
                    'observacao' => 'Enviado pelo POST',
                    'periodo' => '01/03/2026 até 05/03/2026',
                    'anexos' => [],
                    'anexosDel' => [],
                ]],
            ])
            ->assertOk();

        $novo = Afastamento::where('feedback_id', $feedbackId)->firstOrFail();
        $this->assertSame('Licença', $novo->motivo);
        $this->assertSame('Enviado pelo POST', $novo->observacao);
        $this->assertSame('2026-03-01', substr((string) $novo->data_inicio, 0, 10));
        $this->assertSame('2026-03-05', substr((string) $novo->data_fim, 0, 10));
    }

    public function test_put_rejeita_periodo_sem_separador_ate(): void
    {
        $feedbackId = $this->criarFeedback(1, self::EMPRESA);
        $afastamentoId = $this->criarAfastamento($feedbackId, 'Férias', '2026-01-10', '2026-01-20');

        $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackId}", [
                'afastamento' => [[
                    'id' => $afastamentoId,
                    'motivo' => 'Férias',
                    'periodo' => '05/02/2026',
                ]],
            ])
            ->assertStatus(400)
            ->assertJsonPath('msg', 'Erro ao Salvar Afastamento');
    }

    public function test_put_exige_permissao_da_aba_afastamento(): void
    {
        Gate::define('admissao_historico_aba_afastamento', fn () => false);
        $feedbackId = $this->criarFeedback(1, self::EMPRESA);
        $afastamentoId = $this->criarAfastamento($feedbackId, 'Férias', '2026-01-10', '2026-01-20');

        $this->actingAs($this->usuario(self::EMPRESA))
            ->putJson("/g/historico/afastamento-historico/{$feedbackId}", [
                'afastamento' => [[
                    'id' => $afastamentoId,
                    'motivo' => 'Alterado',
                    'periodo' => '05/02/2026 até 15/02/2026',
                ]],
            ])
            ->assertForbidden();
    }

    private function usuario(int $empresaId): User
    {
        $user = new User([
            'nome' => 'Tester',
            'tipo' => 'ADMINISTRADOR',
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
        ]);
        $user->id = 1000 + $empresaId;

        return $user;
    }

    private function criarFeedback(int $id, int $empresaId): int
    {
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'curriculo_id' => $id,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $id;
    }

    private function criarAfastamento(int $feedbackId, string $motivo, string $inicio, string $fim): int
    {
        return DB::table('afastamentos')->insertGetId([
            'feedback_id' => $feedbackId,
            'cadastrado_id' => 1,
            'motivo' => $motivo,
            'data_inicio' => $inicio,
            'data_fim' => $fim,
            'observacao' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('afastamentos');
        Schema::dropIfExists('feedback_curriculos');
        Schema::dropIfExists('curriculos');
        Schema::dropIfExists('users');

        // O binding implícito de FeedbackCurriculo ordena por subconsulta em curriculos/users.
        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('afastamentos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id');
            $table->unsignedBigInteger('cadastrado_id')->nullable();
            $table->string('motivo')->nullable();
            $table->date('data_inicio')->nullable();
            $table->date('data_fim')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();
        });
    }
}
