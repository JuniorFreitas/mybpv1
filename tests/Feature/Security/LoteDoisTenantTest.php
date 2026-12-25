<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\FeriasPrevistaController;
use App\Http\Controllers\FilialController;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Admissao;
use App\Models\ClienteFilial;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Isolamento por empresa do lote 2 (T5–T15 do levantamento de queries de tenant).
 *
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class LoteDoisTenantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
    }

    // ------------------------------------------------------------------
    // T15 — prova pública amarrada à sessão do candidato
    // ------------------------------------------------------------------

    public function test_prova_sem_sessao_do_candidato_retorna_403(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $this->postJson('/prova/grava-tempo', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'tempo' => 10])
            ->assertStatus(403);
        $this->postJson('/prova/responder', ['feedback_id' => 9, 'simulado_vaga_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/finalizar', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/get-simulado', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
        $this->postJson('/prova/salvar-vinculo', ['parente' => 'Irmão', 'nome' => 'Fulano'])
            ->assertStatus(403);
    }

    public function test_prova_com_feedback_de_outro_candidato_retorna_403(): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $sessao = ['prova_candidato' => ['feedback_id' => 5, 'curriculo_id' => 50, 'empresa_id' => 10, 'vagas_abertas_id' => 3]];

        $this->withSession($sessao)
            ->postJson('/prova/responder', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_pergunta_id' => 1, 'simulado_resposta_id' => 1])
            ->assertStatus(403);

        $this->withSession($sessao)
            ->postJson('/prova/get-simulado', ['feedback_id' => 9, 'simulado_vaga_id' => 1, 'simulado_id' => 1])
            ->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // T14 — filial só é tratada pela empresa autenticada
    // ------------------------------------------------------------------

    public function test_filial_de_outra_empresa_retorna_404(): void
    {
        $this->actingAs($this->usuario(10));

        $this->expectException(HttpException::class);
        $this->chamarPrivado(app(FilialController::class), 'filialDaEmpresa', new ClienteFilial(['empresa_id' => 20]));
    }

    public function test_filial_da_propria_empresa_e_liberada(): void
    {
        $this->actingAs($this->usuario(10));

        $filial = new ClienteFilial(['empresa_id' => 10]);
        $this->assertSame($filial, $this->chamarPrivado(app(FilialController::class), 'filialDaEmpresa', $filial));
    }

    // ------------------------------------------------------------------
    // T10 — férias prevista só usa admissão da empresa autenticada
    // ------------------------------------------------------------------

    public function test_admissao_de_outra_empresa_nao_e_encontrada_nas_ferias_previstas(): void
    {
        $this->criarFeedback(30, 20);
        $this->criarAdmissao(300, 30);
        $this->actingAs($this->usuario(10));

        $this->expectException(ModelNotFoundException::class);
        $this->chamarPrivado(app(FeriasPrevistaController::class), 'admissaoDaEmpresa', 300);
    }

    public function test_admissao_da_propria_empresa_e_encontrada_nas_ferias_previstas(): void
    {
        $this->criarFeedback(31, 10);
        $this->criarAdmissao(301, 31);
        $this->actingAs($this->usuario(10));

        $admissao = $this->chamarPrivado(app(FeriasPrevistaController::class), 'admissaoDaEmpresa', 301);

        $this->assertInstanceOf(Admissao::class, $admissao);
        $this->assertSame(301, (int) $admissao->id);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function chamarPrivado(object $controller, string $metodo, ...$argumentos): mixed
    {
        $method = new \ReflectionMethod($controller, $metodo);
        $method->setAccessible(true);

        return $method->invokeArgs($controller, $argumentos);
    }

    private function usuario(int $empresaId): User
    {
        $user = new User([
            'nome' => 'Ator',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => true,
            'empresa_id' => $empresaId,
        ]);
        $user->id = 5000 + $empresaId;

        return $user;
    }

    private function criarFeedback(int $id, int $empresaId): void
    {
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarAdmissao(int $id, int $feedbackId): void
    {
        DB::table('admissoes')->insert([
            'id' => $id,
            'feedback_id' => $feedbackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function garantirTabelas(): void
    {
        if (!Schema::hasTable('feedback_curriculos')) {
            Schema::create('feedback_curriculos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->unsignedBigInteger('curriculo_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        // ScopeOrderFeedback ordena por curriculos.nome dentro do whereHas.
        if (!Schema::hasTable('curriculos')) {
            Schema::create('curriculos', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->string('nome')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('admissoes')) {
            Schema::create('admissoes', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('feedback_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }
}
