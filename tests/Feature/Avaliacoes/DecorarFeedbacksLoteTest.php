<?php

namespace Tests\Feature\Avaliacoes;

use App\Http\Controllers\AvaliacaoController;
use App\Models\Avaliacao;
use App\Models\AvaliacaoFeedback;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * P1 — decorarFeedbacks em lote.
 *
 * O algoritmo antigo (uma consulta por item) fica aqui como referência: o resultado novo
 * precisa ser igual campo a campo, e o número de consultas não pode crescer com os itens.
 *
 * Banco: SQLite em memória (phpunit.xml).
 */
class DecorarFeedbacksLoteTest extends TestCase
{
    private const EMPRESA = 10;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
        $this->cenario();
        $this->actingAs($this->usuario());
    }

    public function test_resultado_em_lote_e_igual_ao_algoritmo_anterior(): void
    {
        $novo = $this->decorarNovo($this->itens());
        $antigo = $this->decorarReferencia($this->itens());

        $this->assertCount(6, $novo);
        foreach ($antigo as $i => $itemAntigo) {
            $this->assertSame(
                $this->assinatura($itemAntigo),
                $this->assinatura($novo[$i]),
                "Divergência no feedback {$itemAntigo->id}"
            );
        }
    }

    public function test_numero_de_consultas_nao_cresce_com_o_numero_de_itens(): void
    {
        // Mesma avaliação e mesmo colaborador: 1 item ou 4 itens, o custo deve ser o mesmo.
        $umItem = $this->itens()->where('avaliacao_id', 1)->take(1);
        $quatroItens = $this->itens()->where('avaliacao_id', 1);

        $consultasUm = $this->contarConsultas(fn () => $this->decorarNovo($umItem));
        $consultasQuatro = $this->contarConsultas(fn () => $this->decorarNovo($quatroItens));

        $this->assertCount(4, $quatroItens);
        $this->assertSame($consultasUm, $consultasQuatro);
        $this->assertLessThanOrEqual(4, $consultasQuatro);
    }

    private function decorarNovo($itens): Collection
    {
        $method = new \ReflectionMethod(AvaliacaoController::class, 'decorarFeedbacks');
        $method->setAccessible(true);

        return $method->invoke(app(AvaliacaoController::class), $itens);
    }

    /**
     * Cópia do algoritmo anterior (linha a linha), usada como referência.
     */
    private function decorarReferencia($feedbacks): Collection
    {
        return collect($feedbacks)->transform(function ($item) {
            $avaliacaoFeedbackFunc = AvaliacaoFeedback::whereAvaliacaoId($item->avaliacao_id)->whereFuncionarioId($item->funcionario_id);
            $avaliacaoPar = clone $avaliacaoFeedbackFunc;
            $avaliacaoPar = $avaliacaoPar->where('origem_feedback', AvaliacaoFeedback::ORIGEM_AVALIADOR)->where('principal', false);
            $totalAvaliacaoPar = $avaliacaoPar->count();
            $totalAvaliacaoParConcluida = $avaliacaoPar->where('status', AvaliacaoFeedback::STATUS_CONCLUIDA)->count();

            $item->total_avaliacoes = $avaliacaoFeedbackFunc->count();
            $totalAvaliacoesFuncConcluidas = $avaliacaoFeedbackFunc->whereIn('status', [AvaliacaoFeedback::STATUS_CONCLUIDA]);
            $item->total_avaliacoes_concluidas = $totalAvaliacoesFuncConcluidas->count();
            $item->fez_auto_avaliacao = is_null($item->avaliacao_tipo_id) && $item->status == AvaliacaoFeedback::STATUS_CONCLUIDA || $item->status == AvaliacaoFeedback::STATUS_FINAL || $totalAvaliacoesFuncConcluidas->count() > 0;
            $item->fazer_avaliacao_final = $item->principal && $item->total_avaliacoes_concluidas === $item->total_avaliacoes;

            $item->pendente_autoavaliacao = $item->avaliador_id == $item->funcionario_id && !$item->fez_auto_avaliacao;
            $item->pendente_autoavaliacao_colaborador = $item->avaliador_id != $item->funcionario_id && $item->status == 'Pendente' && !$item->fez_auto_avaliacao;
            $item->pendente_avaliacao_par = $totalAvaliacaoPar != $totalAvaliacaoParConcluida;
            $item->pendente_avaliacao_gestor = $item->total_avaliacoes - $item->total_avaliacoes_concluidas;
            $item->titulo_avaliacao = $item->Avaliacao?->titulo ?? 'Não informado';
            $item->tipo_avaliacao = $item->Avaliacao?->AvaliacaoTipo?->nome ?? 'Não informado';

            $item->fluxo = Avaliacao::fluxoAvaliacao($item->avaliacao_id);

            if ($item->Avaliacao && !$item->Avaliacao->auto_avaliacao) {
                $item->total_avaliacoes = $avaliacaoFeedbackFunc->count();
                $item->pendente_avaliacao_gestor = $item->total_avaliacoes - $item->total_avaliacoes_concluidas;
                $item->fazer_avaliacao_final = $item->principal && $item->total_avaliacoes_concluidas === $item->total_avaliacoes && $item->status != 'Finalizada';
            }

            $avaliacaoFeedbackPrincipal = AvaliacaoFeedback::whereAvaliacaoId($item->avaliacao_id)
                ->whereFuncionarioId($item->funcionario_id)
                ->wherePrincipal(true)
                ->first();

            $item->pdi_cadastrado = false;

            if ($avaliacaoFeedbackPrincipal) {
                $item->pdi_cadastrado = DB::table('avaliacoes_resultados')
                    ->where('avaliacao_feedback_id', $avaliacaoFeedbackPrincipal->id)
                    ->where('gestor_id', $avaliacaoFeedbackPrincipal->avaliador_id)
                    ->exists();
            }

            return $item;
        });
    }

    /** Campos decorados comparáveis (o token é cifrado com IV aleatório, então fica de fora). */
    private function assinatura($item): array
    {
        return [
            'total_avaliacoes' => $item->total_avaliacoes,
            'total_avaliacoes_concluidas' => $item->total_avaliacoes_concluidas,
            'fez_auto_avaliacao' => (bool) $item->fez_auto_avaliacao,
            'fazer_avaliacao_final' => (bool) $item->fazer_avaliacao_final,
            'pendente_autoavaliacao' => (bool) $item->pendente_autoavaliacao,
            'pendente_autoavaliacao_colaborador' => (bool) $item->pendente_autoavaliacao_colaborador,
            'pendente_avaliacao_par' => (bool) $item->pendente_avaliacao_par,
            'pendente_avaliacao_gestor' => $item->pendente_avaliacao_gestor,
            'titulo_avaliacao' => $item->titulo_avaliacao,
            'tipo_avaliacao' => $item->tipo_avaliacao,
            'fluxo' => json_encode($item->fluxo),
            'pdi_cadastrado' => (bool) $item->pdi_cadastrado,
        ];
    }

    private function contarConsultas(callable $acao): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $acao();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    /** Feedbacks frescos (com Avaliacao carregada, como nos callers reais). */
    private function itens(): Collection
    {
        return AvaliacaoFeedback::with('Avaliacao.AvaliacaoTipo')->orderBy('id')->get();
    }

    private function usuario(): User
    {
        $user = new User(['nome' => 'Ator', 'tipo' => User::ADMINISTRADOR, 'ativo' => true, 'empresa_id' => self::EMPRESA]);
        $user->id = 5010;

        return $user;
    }

    private function cenario(): void
    {
        DB::table('avaliacoes_tipos')->insert([
            ['id' => 1, 'empresa_id' => self::EMPRESA, 'nome' => 'Desempenho'],
        ]);

        DB::table('avaliacoes')->insert([
            ['id' => 1, 'empresa_id' => self::EMPRESA, 'titulo' => 'Ciclo A', 'auto_avaliacao' => 1, 'fluxo' => '[{"id":20,"label":"Gestor","principal":true}]', 'avaliacao_tipo_id' => 1],
            ['id' => 2, 'empresa_id' => self::EMPRESA, 'titulo' => 'Ciclo B', 'auto_avaliacao' => 0, 'fluxo' => '[]', 'avaliacao_tipo_id' => 1],
        ]);

        $base = ['empresa_id' => self::EMPRESA, 'created_at' => now(), 'updated_at' => now()];
        DB::table('avaliacoes_feedbacks')->insert([
            $base + ['id' => 1, 'avaliacao_id' => 1, 'funcionario_id' => 10, 'avaliador_id' => 10, 'avaliacao_tipo_id' => null, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_FUNCIONARIO, 'principal' => 0, 'status' => AvaliacaoFeedback::STATUS_CONCLUIDA],
            $base + ['id' => 2, 'avaliacao_id' => 1, 'funcionario_id' => 10, 'avaliador_id' => 20, 'avaliacao_tipo_id' => 1, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'principal' => 1, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO],
            $base + ['id' => 3, 'avaliacao_id' => 1, 'funcionario_id' => 10, 'avaliador_id' => 30, 'avaliacao_tipo_id' => 2, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'principal' => 0, 'status' => AvaliacaoFeedback::STATUS_CONCLUIDA],
            $base + ['id' => 4, 'avaliacao_id' => 1, 'funcionario_id' => 10, 'avaliador_id' => 40, 'avaliacao_tipo_id' => 3, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'principal' => 0, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO],
            $base + ['id' => 5, 'avaliacao_id' => 2, 'funcionario_id' => 11, 'avaliador_id' => 11, 'avaliacao_tipo_id' => null, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_FUNCIONARIO, 'principal' => 0, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO],
            $base + ['id' => 6, 'avaliacao_id' => 2, 'funcionario_id' => 11, 'avaliador_id' => 21, 'avaliacao_tipo_id' => 1, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'principal' => 1, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO],
        ]);

        // PDI cadastrado pelo gestor do feedback principal 2.
        DB::table('avaliacoes_resultados')->insert([
            $base + ['id' => 1, 'avaliacao_feedback_id' => 2, 'gestor_id' => 20],
        ]);
    }

    private function garantirTabelas(): void
    {
        if (!Schema::hasTable('avaliacoes_tipos')) {
            Schema::create('avaliacoes_tipos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->string('nome')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('avaliacoes')) {
            Schema::create('avaliacoes', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->string('titulo')->nullable();
                $table->boolean('auto_avaliacao')->default(false);
                $table->json('fluxo')->nullable();
                $table->unsignedBigInteger('avaliacao_tipo_id')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('avaliacoes_feedbacks')) {
            Schema::create('avaliacoes_feedbacks', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->unsignedBigInteger('avaliacao_id');
                $table->unsignedBigInteger('funcionario_id');
                $table->unsignedBigInteger('avaliador_id')->nullable();
                $table->unsignedBigInteger('avaliacao_tipo_id')->nullable();
                $table->string('origem_feedback')->nullable();
                $table->boolean('principal')->default(false);
                $table->string('status')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('avaliacoes_resultados')) {
            Schema::create('avaliacoes_resultados', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->unsignedBigInteger('avaliacao_feedback_id');
                $table->unsignedBigInteger('gestor_id');
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }
}
