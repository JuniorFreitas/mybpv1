<?php

namespace Tests\Unit\Domain\Recrutamento;

use App\Domain\Recrutamento\Contracts\VinculoAtivoRepository;
use App\Domain\Recrutamento\Exceptions\VinculoAtivoException;
use App\Domain\Recrutamento\Services\ProtecaoVinculoAtivo;
use App\Models\FeedbackCurriculo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E1-10: processo seletivo não pode alterar/duplicar o vínculo de quem está em admissão ou admitido.
 */
class ProtecaoVinculoAtivoTest extends TestCase
{
    private const EMPRESA = 10;

    private const OUTRA_EMPRESA = 20;

    private ProtecaoVinculoAtivo $protecao;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        foreach (['admissoes', 'feedback_curriculos'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curriculo_id');
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('vaga_id')->nullable();
            $table->unsignedBigInteger('vagas_abertas_id')->nullable();
            $table->string('selecionado')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('admissoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_id');
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->protecao = app(ProtecaoVinculoAtivo::class);
    }

    private function feedback(int $id = 1, int $empresa = self::EMPRESA, int $curriculo = 100): FeedbackCurriculo
    {
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'curriculo_id' => $curriculo,
            'empresa_id' => $empresa,
            'cliente_id' => $empresa,
            'vaga_id' => 5,
            'vagas_abertas_id' => 50,
            'selecionado' => 'sim',
            'status' => 'APROVADO',
        ]);

        return FeedbackCurriculo::withoutGlobalScopes()->findOrFail($id);
    }

    private function admissao(int $feedbackId, ?string $status, bool $excluida = false): void
    {
        DB::table('admissoes')->insert([
            'feedback_id' => $feedbackId,
            'status' => $status,
            'deleted_at' => $excluida ? now() : null,
        ]);
    }

    public function test_sem_admissao_permite_trocar_vaga(): void
    {
        $feedback = $this->feedback();

        $this->protecao->garantirQuePodeAlterarFeedback(1, $feedback->getRawOriginal(), ['vaga_id' => 9, 'vagas_abertas_id' => 90]);

        $this->assertTrue(true);
    }

    public function test_admitido_bloqueia_troca_de_vaga(): void
    {
        $feedback = $this->feedback();
        $this->admissao(1, 'ADMITIDO');

        try {
            $this->protecao->garantirQuePodeAlterarFeedback(1, $feedback->getRawOriginal(), ['vaga_id' => 9, 'status' => 'APROVADO']);
            $this->fail('Deveria bloquear');
        } catch (VinculoAtivoException $e) {
            $this->assertSame('ADMITIDO', $e->statusAdmissao);
            $this->assertSame(['vaga_id'], $e->camposBloqueados);
            $this->assertSame(1, $e->feedbackId);
        }
    }

    public function test_admitido_permite_salvar_sem_mudar_campos_protegidos(): void
    {
        $feedback = $this->feedback();
        $this->admissao(1, 'ADMITIDO');

        // mesmos valores (inclusive como string, como chegam do formulário) + campos livres
        $this->protecao->garantirQuePodeAlterarFeedback(1, $feedback->getRawOriginal(), [
            'vaga_id' => '5',
            'vagas_abertas_id' => 50,
            'selecionado' => 'sim',
            'obs' => 'nova observação',
        ]);

        $this->assertTrue(true);
    }

    public function test_admissao_sem_status_conta_como_em_processo(): void
    {
        $feedback = $this->feedback();
        $this->admissao(1, null);

        $this->expectException(VinculoAtivoException::class);
        $this->expectExceptionMessage('EM PROCESSO');

        $this->protecao->garantirQuePodeAlterarFeedback(1, $feedback->getRawOriginal(), ['selecionado' => 'nao']);
    }

    public function test_demitido_ou_excluida_libera(): void
    {
        $feedback = $this->feedback();
        $this->admissao(1, 'DEMITIDO');
        $this->admissao(1, 'ADMITIDO', excluida: true);

        $this->protecao->garantirQuePodeAlterarFeedback(1, $feedback->getRawOriginal(), ['vaga_id' => 9]);

        $this->assertNull(app(VinculoAtivoRepository::class)->statusAdmissaoAtiva(1));
    }

    public function test_novo_processo_bloqueado_com_vinculo_ativo_na_mesma_empresa(): void
    {
        $this->feedback(1, self::EMPRESA, 100);
        $this->admissao(1, 'PENDENTE ASO');

        $this->expectException(VinculoAtivoException::class);

        $this->protecao->garantirSemVinculoAtivoNaEmpresa(100, self::EMPRESA);
    }

    public function test_novo_processo_liberado_se_vinculo_ativo_e_de_outra_empresa(): void
    {
        $this->feedback(1, self::OUTRA_EMPRESA, 100);
        $this->admissao(1, 'ADMITIDO');

        $this->protecao->garantirSemVinculoAtivoNaEmpresa(100, self::EMPRESA);

        $this->assertTrue(true);
    }

    public function test_novo_processo_liberado_para_readmissao_apos_desligamento(): void
    {
        $this->feedback(1, self::EMPRESA, 100);
        $this->admissao(1, 'DEMITIDO');

        $this->protecao->garantirSemVinculoAtivoNaEmpresa(100, self::EMPRESA);

        $this->assertTrue(true);
    }
}
