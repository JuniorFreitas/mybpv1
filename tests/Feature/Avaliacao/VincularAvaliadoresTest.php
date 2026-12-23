<?php

namespace Tests\Feature\Avaliacao;

use App\Models\AvaliacaoFeedback;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E2-19 — vincular avaliadores a vários colaboradores ("selecionar todos") processava só o primeiro:
 * o `DB::commit()` e o `return` estavam dentro do `foreach`, e a tela dizia "associados com sucesso".
 */
class VincularAvaliadoresTest extends TestCase
{
    private const EMPRESA_ID = 10;

    private const AVALIACAO_ID = 1;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        Gate::define('cadastro_avaliacao_vincular_avaliadores', fn () => true);
        $this->withoutMiddleware();

        foreach (['avaliacoes_feedbacks', 'avaliacoes', 'users'] as $tabela) {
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
        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('tipo_pj')->default(false);
        });
        Schema::create('avaliacoes_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('avaliacao_id');
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('funcionario_id');
            $table->unsignedBigInteger('avaliador_id')->nullable();
            $table->unsignedBigInteger('avaliacao_tipo_id')->nullable();
            $table->string('origem_feedback');
            $table->boolean('principal')->default(false);
            $table->string('status')->nullable();
            $table->boolean('tipo_pj')->default(false);
        });

        $id = DB::table('users')->insertGetId(['nome' => 'RH Teste', 'tipo' => User::FUNCIONARIO, 'empresa_id' => self::EMPRESA_ID]);
        $this->actingAs(User::find($id));
        DB::table('avaliacoes')->insert(['id' => self::AVALIACAO_ID, 'empresa_id' => self::EMPRESA_ID]);
    }

    public function test_varios_colaboradores_recebem_os_avaliadores(): void
    {
        $this->postJson('/g/cadastro/avaliacoes/avaliadores/associar', [
            'avaliacao_id' => self::AVALIACAO_ID,
            'funcionarios' => [101, 102, 103],
            'avaliadores' => [$this->avaliador(900, 2)],
        ])->assertOk();

        foreach ([101, 102, 103] as $funcionario) {
            $this->assertSame(1, $this->contar($funcionario, AvaliacaoFeedback::ORIGEM_FUNCIONARIO), "autoavaliação de {$funcionario}");
            $this->assertSame([900], $this->avaliadores($funcionario), "avaliadores de {$funcionario}");
        }
    }

    public function test_colaborador_com_autoavaliacao_troca_os_avaliadores(): void
    {
        foreach ([101, 102] as $funcionario) {
            DB::table('avaliacoes_feedbacks')->insert([
                ['avaliacao_id' => self::AVALIACAO_ID, 'empresa_id' => self::EMPRESA_ID, 'funcionario_id' => $funcionario, 'avaliador_id' => $funcionario, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_FUNCIONARIO],
                ['avaliacao_id' => self::AVALIACAO_ID, 'empresa_id' => self::EMPRESA_ID, 'funcionario_id' => $funcionario, 'avaliador_id' => 800, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR],
            ]);
        }

        $this->postJson('/g/cadastro/avaliacoes/avaliadores/associar', [
            'avaliacao_id' => self::AVALIACAO_ID,
            'funcionarios' => [101, 102],
            'avaliadores' => [$this->avaliador(900, 2), $this->avaliador(901, 3)],
        ])->assertOk();

        foreach ([101, 102] as $funcionario) {
            $this->assertSame(1, $this->contar($funcionario, AvaliacaoFeedback::ORIGEM_FUNCIONARIO));
            $this->assertSame([900, 901], $this->avaliadores($funcionario), "avaliadores de {$funcionario}");
        }
    }

    public function test_lista_vazia_e_recusada(): void
    {
        $this->postJson('/g/cadastro/avaliacoes/avaliadores/associar', [
            'avaliacao_id' => self::AVALIACAO_ID,
            'funcionarios' => [],
            'avaliadores' => [],
        ])->assertStatus(422)->assertJsonValidationErrors('funcionarios');

        $this->assertSame(0, DB::transactionLevel());
    }

    /** @return array<string, mixed> */
    private function avaliador(int $id, int $tipo): array
    {
        return ['avaliador' => ['id' => $id, 'tipo_avaliador_id' => $tipo, 'tipo_avaliador_principal' => false]];
    }

    private function contar(int $funcionario, string $origem): int
    {
        return DB::table('avaliacoes_feedbacks')->where('funcionario_id', $funcionario)->where('origem_feedback', $origem)->count();
    }

    /** @return list<int> */
    private function avaliadores(int $funcionario): array
    {
        return DB::table('avaliacoes_feedbacks')->where('funcionario_id', $funcionario)
            ->where('origem_feedback', AvaliacaoFeedback::ORIGEM_AVALIADOR)
            ->orderBy('avaliador_id')->pluck('avaliador_id')->map(fn ($id) => (int) $id)->all();
    }
}
