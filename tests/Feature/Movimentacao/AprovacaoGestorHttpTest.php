<?php

namespace Tests\Feature\Movimentacao;

use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * E1-19 / D-020 (b): na etapa do gestor só aprova o gestor escolhido na solicitação (com
 * `privilegio_aprovar_por_gestor`) ou o RH — na aprovação individual e na em massa.
 */
class AprovacaoGestorHttpTest extends TestCase
{
    private const BASE = '/g/planejamento/movimentacao/';

    private const EMPRESA = 10;

    private int $usuarioId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'activitylog.enabled' => false]);
        $this->withoutMiddleware([CarregaHabilidades::class, CheckPasswordReset::class]);
        Queue::fake();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('tipo');
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (['ferias', 'admissoes_previstas', 'demissao_previstas', 'valor_extra_previstas', 'intermitente_fixo_previstas', 'mudanca_cargo'] as $nome) {
            $this->criarTabela($nome);
        }

        $this->usuarioId = DB::table('users')->insertGetId(['nome' => 'Gestor Teste', 'tipo' => User::FUNCIONARIO, 'empresa_id' => self::EMPRESA]);
        $this->actingAs(User::find($this->usuarioId));

        foreach (['privilegio_gestao_rh', 'privilegio_aprovar_por_rh', 'privilegio_aprovar_rh'] as $habilidade) {
            Gate::define($habilidade, fn () => false);
        }
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
    }

    public static function aprovacoesIndividuais(): array
    {
        return [
            'férias' => ['ferias', 'ferias-prevista/{id}/aprovargestor', 'status_aprovacao_gestor'],
            'admissão' => ['admissoes_previstas', 'admissoes-prevista/{id}/aprovar', 'status_aprovacao'],
            'demissão' => ['demissao_previstas', 'demissao-prevista/{id}/aprovar', 'status_aprovacao'],
            'valor extra' => ['valor_extra_previstas', 'valor-extra-prevista/{id}/aprovar', 'status_aprovacao'],
            'intermitente fixo' => ['intermitente_fixo_previstas', 'intermitente-fixo-prevista/{id}/aprovar', 'status_aprovacao'],
            'mudança de cargo' => ['mudanca_cargo', 'mudanca-cargo/{id}/aprovargestor', 'status_aprovacao_gestor'],
        ];
    }

    #[DataProvider('aprovacoesIndividuais')]
    public function test_quem_nao_e_o_gestor_escolhido_nao_aprova(string $tabela, string $rota, string $status): void
    {
        $id = $this->solicitacao($tabela, $this->usuarioId + 1);

        $this->putJson(self::BASE.str_replace('{id}', (string) $id, $rota), [
            'id' => $id, 'status_aprovacao' => 'aprovado', 'status_aprovacao_gestor' => 'aprovado',
            'obs_aprovacao' => null, 'obs_gestor' => null, 'obs_gestor_aprovacao' => null,
        ])->assertForbidden();

        $this->assertNull(DB::table($tabela)->where('id', $id)->value($status));
        Queue::assertNothingPushed();
    }

    public static function aprovacoesEmMassa(): array
    {
        return [
            'férias' => ['ferias', 'ferias-prevista', 'status_aprovacao_gestor'],
            'admissão' => ['admissoes_previstas', 'admissoes-prevista', 'status_aprovacao'],
            'demissão' => ['demissao_previstas', 'demissao-prevista', 'status_aprovacao'],
            'valor extra' => ['valor_extra_previstas', 'valor-extra-prevista', 'status_aprovacao'],
            'intermitente fixo' => ['intermitente_fixo_previstas', 'intermitente-fixo-prevista', 'status_aprovacao'],
        ];
    }

    #[DataProvider('aprovacoesEmMassa')]
    public function test_em_massa_uma_solicitacao_de_outro_gestor_barra_o_lote_inteiro(string $tabela, string $rota, string $status): void
    {
        $minha = $this->solicitacao($tabela, $this->usuarioId);
        $alheia = $this->solicitacao($tabela, $this->usuarioId + 1);

        $this->postJson(self::BASE.$rota.'/atualizacao-status', [
            'selecionados' => [[$minha, $alheia]], 'status_aprovacao' => 'aprovado', 'obs_aprovacao' => null,
        ])->assertForbidden();

        $this->assertSame(0, DB::table($tabela)->whereNotNull($status)->count());
    }

    public function test_ferias_em_massa_do_gestor_escolhido_grava_quem_aprovou(): void
    {
        $id = $this->solicitacao('ferias', $this->usuarioId);

        $this->postJson(self::BASE.'ferias-prevista/atualizacao-status', [
            'selecionados' => [[$id]], 'status_aprovacao' => 'aprovado', 'obs_aprovacao' => 'ok',
        ])->assertCreated();

        $linha = DB::table('ferias')->find($id);
        $this->assertSame(['aprovado', $this->usuarioId, 'ok'], [$linha->status_aprovacao_gestor, (int) $linha->gestor_aprovacao_id, $linha->obs_gestor]);
        $this->assertNotNull($linha->data_aprovacao_gestor);
    }

    private function criarTabela(string $nome): void
    {
        Schema::dropIfExists($nome);
        Schema::create($nome, function (Blueprint $table) {
            $table->id();
            foreach (['empresa_id', 'gestor_id', 'user_aprovacao_id', 'gestor_aprovacao_id'] as $coluna) {
                $table->unsignedBigInteger($coluna)->nullable();
            }
            foreach (['status_aprovacao', 'status_aprovacao_gestor', 'obs_aprovacao', 'obs_gestor', 'obs_gestor_aprovacao', 'data_aprovacao', 'data_aprovacao_gestor'] as $coluna) {
                $table->string($coluna)->nullable();
            }
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function solicitacao(string $tabela, int $gestorId): int
    {
        return DB::table($tabela)->insertGetId(['empresa_id' => self::EMPRESA, 'gestor_id' => $gestorId]);
    }
}
