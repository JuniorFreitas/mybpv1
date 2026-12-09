<?php

namespace Tests\Unit\Services;

use App\Models\Avaliacao;
use App\Models\AvaliacaoProrrogacao;
use App\Models\User;
use App\Services\Avaliacoes\AvaliacaoProrrogacaoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvaliacaoProrrogacaoServiceTest extends TestCase
{
    private AvaliacaoProrrogacaoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvaliacaoProrrogacaoService();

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

        Schema::create('activity_log', function (Blueprint $table) {
            $table->increments('id');
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->string('event')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function reabre_encerrada_prorroga_e_grava_historico(): void
    {
        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH Teste',
            'login' => 'rh@teste',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $avaliacaoId = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Experiencia X',
            'status' => Avaliacao::STATUS_ENCERRADA,
            'ativo' => 1,
            'data_fim_prazo' => now()->subDays(5)->format('Y-m-d') . ' 23:59:59',
        ]);

        $usuario = User::query()->findOrFail($userId);
        Auth::login($usuario);
        $avaliacao = Avaliacao::query()->findOrFail($avaliacaoId);

        $novaData = now()->addDays(10)->format('d/m/Y');
        $historico = $this->service->reabrirProrrogar($avaliacao, $usuario, [
            'motivo' => 'Gestoras não conseguiram responder no prazo original.',
            'data_fim_prazo' => $novaData,
        ]);

        $avaliacao->refresh();
        $this->assertSame(Avaliacao::STATUS_ABERTA, $avaliacao->status);
        $this->assertInstanceOf(AvaliacaoProrrogacao::class, $historico);
        $this->assertSame(Avaliacao::STATUS_ENCERRADA, $historico->status_anterior);
        $this->assertSame(Avaliacao::STATUS_ABERTA, $historico->status_novo);
        $this->assertSame($userId, $historico->user_id);
        $this->assertSame(1, AvaliacaoProrrogacao::query()->where('avaliacao_id', $avaliacaoId)->count());
    }

    #[Test]
    public function rejeita_reabrir_sem_motivo_valido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $userId = DB::table('users')->insertGetId([
            'nome' => 'RH Teste',
            'login' => 'rh2@teste',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $avaliacaoId = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 50,
            'titulo' => 'Experiencia Y',
            'status' => Avaliacao::STATUS_ENCERRADA,
            'ativo' => 1,
            'data_fim_prazo' => now()->subDay()->format('Y-m-d') . ' 23:59:59',
        ]);

        $usuario = User::query()->findOrFail($userId);
        Auth::login($usuario);
        $avaliacao = Avaliacao::query()->findOrFail($avaliacaoId);

        $this->service->reabrirProrrogar($avaliacao, $usuario, [
            'motivo' => 'curto',
            'data_fim_prazo' => now()->addDays(5)->format('d/m/Y'),
        ]);
    }
}
