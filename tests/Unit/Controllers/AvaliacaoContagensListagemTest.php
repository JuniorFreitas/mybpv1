<?php

namespace Tests\Unit\Controllers;

use App\Http\Controllers\AvaliacaoController;
use App\Models\Avaliacao;
use App\Models\AvaliacaoFeedback;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class AvaliacaoContagensListagemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id')->nullable();
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_tipo_id')->nullable();
            $table->string('titulo')->nullable();
            $table->string('status');
            $table->boolean('ativo')->default(true);
            $table->boolean('auto_avaliacao')->default(true);
            $table->boolean('tipo_pj')->default(false);
            $table->boolean('mostrar_notas_avaliador_final')->default(false);
            $table->integer('ano_avaliacao')->nullable();
            $table->dateTime('data_inicio_prazo')->nullable();
            $table->dateTime('data_fim_prazo')->nullable();
            $table->json('fluxo')->nullable();
        });

        Schema::create('avaliacoes_feedbacks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_id');
            $table->unsignedInteger('funcionario_id')->nullable();
            $table->unsignedInteger('avaliador_id')->nullable();
            $table->string('origem_feedback');
            $table->string('status');
            $table->boolean('principal')->default(false);
            $table->boolean('tipo_pj')->default(false);
        });
    }

    #[Test]
    public function contagens_distinguem_associados_avaliadores_e_progresso(): void
    {
        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH',
            'login' => 'rh@contagens',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $avaliacaoId = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Campanha',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
        ]);

        // 2 associados (func 10 e 20); autoavaliacao do 10 não entra em avaliadores
        DB::table('avaliacoes_feedbacks')->insert([
            ['empresa_id' => 50, 'avaliacao_id' => $avaliacaoId, 'funcionario_id' => 10, 'avaliador_id' => 10, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_FUNCIONARIO, 'status' => AvaliacaoFeedback::STATUS_CONCLUIDA, 'principal' => 0, 'tipo_pj' => 0],
            ['empresa_id' => 50, 'avaliacao_id' => $avaliacaoId, 'funcionario_id' => 10, 'avaliador_id' => 30, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_CONCLUIDA, 'principal' => 1, 'tipo_pj' => 0],
            ['empresa_id' => 50, 'avaliacao_id' => $avaliacaoId, 'funcionario_id' => 10, 'avaliador_id' => 31, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO, 'principal' => 0, 'tipo_pj' => 0],
            ['empresa_id' => 50, 'avaliacao_id' => $avaliacaoId, 'funcionario_id' => 20, 'avaliador_id' => 30, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO, 'principal' => 1, 'tipo_pj' => 0],
        ]);

        Auth::login(User::query()->findOrFail($userId));

        $controller = app(AvaliacaoController::class);
        $method = new ReflectionMethod(AvaliacaoController::class, 'aplicarContagensListagem');
        $method->setAccessible(true);

        $row = $method->invoke($controller, Avaliacao::query()->where('id', $avaliacaoId))->first();

        $this->assertSame(2, (int) $row->associados_count);
        $this->assertSame(3, (int) $row->avaliadores_count);
        $this->assertSame(1, (int) $row->avaliados_count);
        $this->assertSame(2, (int) $row->pendentes_count);
    }
}
