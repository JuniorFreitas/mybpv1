<?php

namespace Tests\Unit\Controllers;

use App\Http\Controllers\AvaliacaoController;
use App\Models\Avaliacao;
use App\Models\AvaliacaoFeedback;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvaliacaoFiltroAndamentoTest extends TestCase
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

        Schema::create('avaliacoes_prorrogacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_id');
            $table->unsignedInteger('user_id');
            $table->string('status_anterior', 40);
            $table->string('status_novo', 40);
            $table->dateTime('data_fim_prazo_anterior')->nullable();
            $table->dateTime('data_fim_prazo_nova');
            $table->text('motivo');
            $table->timestamps();
        });
    }

    #[Test]
    public function filtra_ja_teve_e_falta_avaliar(): void
    {
        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH',
            'login' => 'rh@andamento',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $comAvaliacao = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Com avaliacao',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
        ]);
        $soPendente = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'So pendente',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
        ]);
        $semFeedback = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Sem feedback',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
        ]);

        DB::table('avaliacoes_feedbacks')->insert([
            ['empresa_id' => 50, 'avaliacao_id' => $comAvaliacao, 'funcionario_id' => 1, 'avaliador_id' => 2, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_CONCLUIDA, 'principal' => 1, 'tipo_pj' => 0],
            ['empresa_id' => 50, 'avaliacao_id' => $comAvaliacao, 'funcionario_id' => 1, 'avaliador_id' => 3, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO, 'principal' => 0, 'tipo_pj' => 0],
            ['empresa_id' => 50, 'avaliacao_id' => $soPendente, 'funcionario_id' => 4, 'avaliador_id' => 5, 'origem_feedback' => AvaliacaoFeedback::ORIGEM_AVALIADOR, 'status' => AvaliacaoFeedback::STATUS_AGUARDANDO, 'principal' => 1, 'tipo_pj' => 0],
        ]);

        Auth::login(User::query()->findOrFail($userId));
        $controller = app(AvaliacaoController::class);

        $jaTeve = $controller->filtro(new Request(['andamento' => Avaliacao::FILTRO_JA_TEVE_AVALIACAO]))->pluck('id')->all();
        $falta = $controller->filtro(new Request(['andamento' => Avaliacao::FILTRO_FALTA_AVALIAR]))->pluck('id')->all();

        $this->assertSame([$comAvaliacao], $jaTeve);
        $this->assertEqualsCanonicalizing([$comAvaliacao, $soPendente], $falta);
        $this->assertNotContains($semFeedback, $jaTeve);
        $this->assertNotContains($semFeedback, $falta);
    }
}
