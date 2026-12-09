<?php

namespace Tests\Unit\Controllers;

use App\Http\Controllers\AvaliacaoController;
use App\Models\Avaliacao;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvaliacaoFiltroProrrogadaTest extends TestCase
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
    public function filtro_prorrogada_retorna_somente_com_historico(): void
    {
        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH',
            'login' => 'rh@filtro',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $comProrrogacao = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Com prorrogacao',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
            'data_fim_prazo' => '2026-12-31 23:59:59',
        ]);

        DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Sem prorrogacao',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
            'data_fim_prazo' => '2026-11-30 23:59:59',
        ]);

        DB::table('avaliacoes_prorrogacoes')->insert([
            'empresa_id' => 50,
            'avaliacao_id' => $comProrrogacao,
            'user_id' => $userId,
            'status_anterior' => Avaliacao::STATUS_ENCERRADA,
            'status_novo' => Avaliacao::STATUS_ABERTA,
            'data_fim_prazo_anterior' => '2024-10-28 23:59:59',
            'data_fim_prazo_nova' => '2026-12-31 23:59:59',
            'motivo' => 'Motivo de teste com mais de dez caracteres.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Auth::login(User::query()->findOrFail($userId));

        $controller = app(AvaliacaoController::class);
        $ids = $controller->filtro(new Request(['status' => Avaliacao::FILTRO_PRORROGADA]))
            ->pluck('id')
            ->all();

        $this->assertSame([$comProrrogacao], $ids);
    }

    #[Test]
    public function data_fim_exibida_prioriza_ultima_prorrogacao(): void
    {
        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH',
            'login' => 'rh@datafim',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $avaliacaoId = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Data fim',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
            'data_fim_prazo' => '2026-12-31 23:59:59',
        ]);

        DB::table('avaliacoes_prorrogacoes')->insert([
            'empresa_id' => 50,
            'avaliacao_id' => $avaliacaoId,
            'user_id' => $userId,
            'status_anterior' => Avaliacao::STATUS_ENCERRADA,
            'status_novo' => Avaliacao::STATUS_ABERTA,
            'data_fim_prazo_anterior' => '2024-10-28 23:59:59',
            'data_fim_prazo_nova' => '2026-12-31 23:59:59',
            'motivo' => 'Motivo de teste com mais de dez caracteres.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Auth::login(User::query()->findOrFail($userId));

        $avaliacao = Avaliacao::query()->with('UltimaProrrogacao')->findOrFail($avaliacaoId);

        $this->assertSame('31/12/2026', $avaliacao->dataFimExibida());
        $this->assertContains(Avaliacao::FILTRO_PRORROGADA, Avaliacao::LISTA_STATUS_FILTRO);
        $this->assertNotContains(Avaliacao::FILTRO_PRORROGADA, Avaliacao::LISTA_STATUS);
    }
}
