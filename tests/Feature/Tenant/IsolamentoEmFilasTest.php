<?php

namespace Tests\Feature\Tenant;

use App\Domain\Shared\Contracts\TenantContext;
use App\Infrastructure\Shared\Queue\ComoQuemPediu;
use App\Infrastructure\Shared\Queue\NaEmpresa;
use App\Models\DocumentoAssinaturaSignatario;
use App\Models\Ferias;
use App\Models\User;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E2-07 / D-021: cada tarefa em fila roda só com os dados da própria empresa.
 */
class IsolamentoEmFilasTest extends TestCase
{
    private const EMPRESA_A = 10;

    private const EMPRESA_B = 20;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        foreach (['users', 'ferias', 'documento_para_assinatura', 'documento_assinatura_signatarios'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nome')->nullable();
            $t->string('tipo')->nullable();
            $t->boolean('ativo')->default(true);
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->string('remember_token')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('ferias', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->string('obs_gestor')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('documento_para_assinatura', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->string('token')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('documento_assinatura_signatarios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('documento_para_assinatura_id');
            $t->string('token')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        $this->simularHttp(false);
        parent::tearDown();
    }

    public function test_pagina_publica_de_assinatura_acha_o_documento_sem_login(): void
    {
        $documento = DB::table('documento_para_assinatura')->insertGetId(['empresa_id' => self::EMPRESA_A]);
        DB::table('documento_assinatura_signatarios')->insert(['documento_para_assinatura_id' => $documento, 'token' => 't']);
        $this->simularHttp(true);

        $signatario = DocumentoAssinaturaSignatario::where('token', 't')->firstOrFail();

        $this->assertSame($documento, $signatario->documentoParaAssinatura?->id);
    }

    public function test_salvar_um_registro_nao_o_move_para_a_empresa_de_quem_salvou(): void
    {
        $id = DB::table('ferias')->insertGetId(['empresa_id' => self::EMPRESA_A]);
        $this->actingAs($this->usuario(self::EMPRESA_B));

        Ferias::withoutGlobalScopes()->findOrFail($id)->update(['obs_gestor' => 'x']);

        $this->assertSame(self::EMPRESA_A, (int) DB::table('ferias')->where('id', $id)->value('empresa_id'));
    }

    public function test_o_worker_nao_leva_o_usuario_de_um_job_para_o_seguinte(): void
    {
        Auth::login($this->usuario(self::EMPRESA_A));

        event(new JobProcessing('redis', $this->createStub(Job::class)));

        $this->assertNull(Auth::user());
    }

    public function test_job_na_empresa_ve_e_grava_so_nela(): void
    {
        DB::table('ferias')->insert([['empresa_id' => self::EMPRESA_A], ['empresa_id' => self::EMPRESA_B]]);

        [$vistas, $criada] = (new NaEmpresa(self::EMPRESA_A))->handle(new \stdClass, fn () => [
            Ferias::pluck('empresa_id')->all(),
            Ferias::create(['obs_gestor' => 'nova'])->empresa_id,
        ]);

        $this->assertEquals([[self::EMPRESA_A], self::EMPRESA_A], [$vistas, $criada]);
        $this->assertNull(app(TenantContext::class)->empresaExplicita());
    }

    public function test_job_roda_como_quem_pediu_e_depois_volta_a_ninguem(): void
    {
        DB::table('ferias')->insert([['empresa_id' => self::EMPRESA_A], ['empresa_id' => self::EMPRESA_B]]);
        $quemPediu = $this->usuario(self::EMPRESA_B);
        DB::table('users')->where('id', $quemPediu->id)->update(['remember_token' => 'do-navegador']);

        [$logado, $vistas] = (new ComoQuemPediu($quemPediu->id))->handle(new \stdClass, fn () => [
            auth()->id(),
            Ferias::pluck('empresa_id')->all(),
        ]);

        $this->assertEquals([$quemPediu->id, [self::EMPRESA_B]], [$logado, $vistas]);
        $this->assertTrue(auth()->guest());
        $this->assertSame('do-navegador', DB::table('users')->where('id', $quemPediu->id)->value('remember_token'));
    }

    public function test_job_sync_nao_troca_o_usuario_da_tela(): void
    {
        $daTela = $this->usuario(self::EMPRESA_A);
        $this->actingAs($daTela);

        (new ComoQuemPediu($this->usuario(self::EMPRESA_B)->id))->handle(new \stdClass, fn () => null);

        $this->assertSame($daTela->id, auth()->id());
    }

    private function usuario(int $empresa): User
    {
        $id = DB::table('users')->insertGetId(['nome' => 'Teste', 'tipo' => User::FUNCIONARIO, 'empresa_id' => $empresa]);

        return User::withoutGlobalScopes()->findOrFail($id);
    }

    /** Fora do console o escopo não devolve nada a visitante; nos testes (CLI) isso é simulado. */
    private function simularHttp(bool $http): void
    {
        (new \ReflectionProperty($this->app, 'isRunningInConsole'))->setValue($this->app, ! $http);
    }
}
