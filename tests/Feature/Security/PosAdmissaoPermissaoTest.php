<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E1-18 — Pós-admissão: `demitir`, `desmobilizar` e o PDF da demissão não checavam permissão (qualquer
 * usuário logado no painel demitia um colaborador e desativava o usuário dele), e o erro do `demitir`
 * devolvia o stack trace ao navegador.
 */
class PosAdmissaoPermissaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'activitylog.enabled' => false]);
        // Habilidades vêm do banco nesses middlewares; o teste define o gate direto.
        $this->withoutMiddleware([CarregaHabilidades::class, CheckPasswordReset::class]);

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
        $id = DB::table('users')->insertGetId(['nome' => 'Usuário Teste', 'tipo' => User::FUNCIONARIO, 'empresa_id' => 10]);
        $this->actingAs(User::find($id));
    }

    public function test_sem_a_permissao_da_tela_nao_demite_nem_desmobiliza(): void
    {
        Gate::define('admissao_pos_admissao', fn () => false);

        $this->postJson('/g/posadmissao/demitir', $this->dadosDemissao())->assertForbidden();
        $this->putJson('/g/posadmissao/desmobilizar', ['id' => 1])->assertForbidden();
        $this->getJson('/g/posadmissao/demitir/pdf/qualquer')->assertForbidden();
    }

    public function test_erro_ao_demitir_nao_devolve_stack_trace(): void
    {
        Gate::define('admissao_pos_admissao', fn () => true);
        // Sem a tabela `feedback_curriculos`, a consulta falha dentro do try (QueryException).

        $resposta = $this->postJson('/g/posadmissao/demitir', $this->dadosDemissao())->assertStatus(400);

        $corpo = $resposta->getContent();
        $this->assertSame('Erro ao demitir', $resposta->json('msg'));
        $this->assertStringNotContainsString('#0 ', $corpo);
        $this->assertStringNotContainsString('.php', $corpo);
        $this->assertStringNotContainsString('feedback_curriculos', $corpo);
    }

    /** @return array<string, mixed> */
    private function dadosDemissao(): array
    {
        return [
            'feedback_id' => 999,
            'demissao' => ['cipa' => 'nao', 'motivo_rescisao_id' => 1, 'tipo_aviso_id' => 1, 'solicitado_por' => 'RH'],
        ];
    }
}
