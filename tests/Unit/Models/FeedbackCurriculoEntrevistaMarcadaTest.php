<?php

namespace Tests\Unit\Models;

use App\Models\FeedbackCurriculo;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E1-11: os hooks de FeedbackCurriculo sobrescreviam "quem marcou a entrevista"
 * em qualquer gravação e gravavam null quando não havia usuário logado.
 */
class FeedbackCurriculoEntrevistaMarcadaTest extends TestCase
{
    private const EMPRESA_ID = 10;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        foreach (['feedback_curriculos', 'curriculos'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id');
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('usuario_entrevista_marcado')->nullable();
            $table->string('status')->nullable();
            $table->string('data_entrevista')->nullable();
            $table->string('local_entrevista')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('curriculos')->insert(['id' => 1, 'nome' => 'Candidato']);
    }

    private function logarComo(int $id): void
    {
        $user = new User;
        $user->id = $id;
        $user->empresa_id = self::EMPRESA_ID;
        $this->actingAs($user);
    }

    private function criarFeedback(?int $marcadoPor): FeedbackCurriculo
    {
        DB::table('feedback_curriculos')->insert([
            'id' => 1,
            'curriculo_id' => 1,
            'empresa_id' => self::EMPRESA_ID,
            'usuario_entrevista_marcado' => $marcadoPor,
            'status' => 'EM ANDAMENTO',
        ]);

        return FeedbackCurriculo::withoutGlobalScopes()->findOrFail(1);
    }

    public function test_atualizacao_sem_mexer_na_entrevista_preserva_quem_marcou(): void
    {
        $this->logarComo(99);
        $feedback = $this->criarFeedback(7);

        $feedback->update(['status' => 'APROVADO']);

        $this->assertSame(7, (int) DB::table('feedback_curriculos')->value('usuario_entrevista_marcado'));
    }

    public function test_remarcar_entrevista_registra_usuario_logado(): void
    {
        $this->logarComo(99);
        $feedback = $this->criarFeedback(7);

        $feedback->update(['data_entrevista' => '01/12/2026 às 10:00']);

        $this->assertSame(99, (int) DB::table('feedback_curriculos')->value('usuario_entrevista_marcado'));
    }

    public function test_sem_usuario_logado_nao_apaga_quem_marcou(): void
    {
        $feedback = $this->criarFeedback(7);

        $feedback->update(['data_entrevista' => '01/12/2026 às 10:00']);

        $this->assertSame(7, (int) DB::table('feedback_curriculos')->value('usuario_entrevista_marcado'));
    }

    public function test_criacao_respeita_valor_informado(): void
    {
        $this->logarComo(99);

        FeedbackCurriculo::create([
            'curriculo_id' => 1,
            'empresa_id' => self::EMPRESA_ID,
            'usuario_entrevista_marcado' => 5,
        ]);

        $this->assertSame(5, (int) DB::table('feedback_curriculos')->value('usuario_entrevista_marcado'));
    }

    public function test_criacao_sem_valor_usa_usuario_logado(): void
    {
        $this->logarComo(99);

        FeedbackCurriculo::create([
            'curriculo_id' => 1,
            'empresa_id' => self::EMPRESA_ID,
        ]);

        $this->assertSame(99, (int) DB::table('feedback_curriculos')->value('usuario_entrevista_marcado'));
    }
}
