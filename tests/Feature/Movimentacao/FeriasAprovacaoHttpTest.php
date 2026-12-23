<?php

namespace Tests\Feature\Movimentacao;

use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Jobs\Movimentacao\FeriasPrevista\JobNotificacaoRecursiva;
use App\Models\Cliente;
use App\Models\User;
use Database\Factories\AdmissaoFactory;
use Database\Factories\EmpresaFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Tests\Support\EsquemaFerias;
use Tests\Support\EsquemaNucleo;
use Tests\TestCase;

/**
 * E2-06 — caracterização das rotas de aprovação de Férias (gestor → aprovação extra opcional → RH).
 * Registra o comportamento atual, inclusive o que ainda está errado (testes "Hoje:"). Desde o E1-19
 * (D-020, opção b), a etapa do gestor exige o gestor escolhido com `privilegio_aprovar_por_gestor`, ou RH.
 */
class FeriasAprovacaoHttpTest extends TestCase
{
    use EsquemaFerias, EsquemaNucleo;

    private const BASE = '/g/planejamento/movimentacao/ferias-prevista';

    private Cliente $empresa;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'activitylog.enabled' => false]);
        $this->withoutMiddleware([CarregaHabilidades::class, CheckPasswordReset::class]);
        $this->criarEsquemaNucleo();
        $this->criarEsquemaFerias();
        Queue::fake();

        $this->empresa = EmpresaFactory::new()->create();
        $this->usuario = UserFactory::new()->daEmpresa($this->empresa)->create();
        $this->actingAs($this->usuario);
        foreach (['privilegio_aprovar_por_gestor', 'privilegio_aprovar_por_rh', 'privilegio_gestao_rh', 'privilegio_aprovar_rh'] as $habilidade) {
            Gate::define($habilidade, fn () => false);
        }
    }

    // ── Gestor (E1-19 / D-020: gestor escolhido com a permissão, ou RH) ───────────────────

    public function test_gestor_escolhido_com_a_permissao_aprova(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovargestor", ['id' => $ferias, 'obs_gestor' => 'ok', 'status_aprovacao_gestor' => 'aprovado'])
            ->assertCreated()->assertExactJson(['tem_aprovacao_extra' => false]);

        $linha = DB::table('ferias')->find($ferias);
        $this->assertSame(['aprovado', $this->usuario->id], [$linha->status_aprovacao_gestor, (int) $linha->gestor_aprovacao_id]);
        $this->assertNotNull($linha->data_aprovacao_gestor);
        Queue::assertPushed(JobNotificacaoRecursiva::class, 1);
    }

    /** Antes do E1-19, qualquer usuário logado aprovava como gestor. */
    public function test_sem_permissao_nao_aprova_como_gestor(): void
    {
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovargestor", ['id' => $ferias, 'obs_gestor' => 'ok', 'status_aprovacao_gestor' => 'aprovado'])->assertForbidden();

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_gestor'));
        Queue::assertNothingPushed();
    }

    public function test_outro_gestor_com_a_permissao_nao_aprova(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $ferias = $this->ferias(['gestor_id' => $this->outroUsuario()]);

        $this->putJson(self::BASE."/{$ferias}/aprovargestor", ['id' => $ferias, 'obs_gestor' => null, 'status_aprovacao_gestor' => 'aprovado'])->assertForbidden();

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_gestor'));
    }

    public function test_rh_aprova_no_lugar_do_gestor(): void
    {
        Gate::define('privilegio_gestao_rh', fn () => true);
        $ferias = $this->ferias(['gestor_id' => $this->outroUsuario()]);

        $this->putJson(self::BASE."/{$ferias}/aprovargestor", ['id' => $ferias, 'obs_gestor' => null, 'status_aprovacao_gestor' => 'aprovado'])->assertCreated();

        $this->assertSame((int) $this->usuario->id, (int) DB::table('ferias')->where('id', $ferias)->value('gestor_aprovacao_id'));
    }

    /** Antes do E1-19, o registro aprovado vinha do `id` do corpo; agora vem da URL. */
    public function test_aprovacao_do_gestor_usa_o_registro_da_url(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $daUrl = $this->ferias();
        $doCorpo = $this->ferias();

        $this->putJson(self::BASE."/{$daUrl}/aprovargestor", ['id' => $doCorpo, 'obs_gestor' => null, 'status_aprovacao_gestor' => 'reprovado'])->assertCreated();

        $this->assertSame('reprovado', DB::table('ferias')->where('id', $daUrl)->value('status_aprovacao_gestor'));
        $this->assertNull(DB::table('ferias')->where('id', $doCorpo)->value('status_aprovacao_gestor'));
    }

    public function test_aprovacao_do_gestor_avisa_se_ha_aprovacao_extra(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $this->configAprovacaoExtra([999]);
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovargestor", ['id' => $ferias, 'obs_gestor' => null, 'status_aprovacao_gestor' => 'aprovado'])
            ->assertCreated()->assertExactJson(['tem_aprovacao_extra' => true]);
    }

    // ── Aprovação extra ───────────────────────────────────────────────────────

    public function test_aprovacao_extra_sem_config_ativa_e_recusada(): void
    {
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovarextra", ['status_aprovacao_extra' => 'aprovado'])->assertStatus(400);

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_extra'));
        Queue::assertNothingPushed();
    }

    public function test_aprovacao_extra_so_para_usuario_autorizado(): void
    {
        $this->configAprovacaoExtra([$this->usuario->id + 1000]);
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovarextra", ['status_aprovacao_extra' => 'aprovado'])->assertForbidden();

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_extra'));
    }

    public function test_usuario_autorizado_registra_a_aprovacao_extra(): void
    {
        $this->configAprovacaoExtra([$this->usuario->id]);
        $ferias = $this->ferias(['status_aprovacao_gestor' => 'aprovado']);

        $this->putJson(self::BASE."/{$ferias}/aprovarextra", ['status_aprovacao_extra' => 'aprovado', 'obs_aprovacao_extra' => 'ok'])->assertOk();

        $linha = DB::table('ferias')->find($ferias);
        $this->assertSame(['aprovado', $this->usuario->id, 'ok'], [$linha->status_aprovacao_extra, (int) $linha->aprovacao_extra_id, $linha->obs_aprovacao_extra]);
        Queue::assertPushed(JobNotificacaoRecursiva::class, 1);
    }

    // ── RH ────────────────────────────────────────────────────────────────────

    public function test_aprovacao_do_rh_exige_privilegio_aprovar_por_rh(): void
    {
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovarrh", ['status_aprovacao_rh' => 'aprovado', 'obs_rh' => null])->assertForbidden();

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_rh'));
    }

    /** O status das férias aprovadas sai das datas: futura → aguardando, em curso → gozando, passada → gozada. */
    public function test_rh_aprova_e_o_status_das_ferias_sai_das_datas(): void
    {
        Gate::define('privilegio_aprovar_por_rh', fn () => true);
        $casos = [
            'aguardando' => [10, 39],
            'gozando' => [-5, 24],
            'gozada' => [-40, -11],
        ];

        foreach ($casos as $esperado => [$saida, $retorno]) {
            $ferias = $this->ferias(['data_saida' => $this->dia($saida), 'data_retorno' => $this->dia($retorno)]);

            $this->putJson(self::BASE."/{$ferias}/aprovarrh", ['status_aprovacao_rh' => 'aprovado', 'obs_rh' => null])->assertCreated();

            $linha = DB::table('ferias')->find($ferias);
            $this->assertSame([$esperado, 'aprovado', $this->usuario->id], [$linha->status_ferias, $linha->status_aprovacao_rh, (int) $linha->rh_aprovacao_id], $esperado);
            $this->assertNotNull($linha->data_status_ferias);
        }
        Queue::assertPushed(JobNotificacaoRecursiva::class, 3);
    }

    public function test_rh_reprova_e_as_ferias_ficam_reprovadas(): void
    {
        Gate::define('privilegio_aprovar_por_rh', fn () => true);
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovarrh", ['status_aprovacao_rh' => 'reprovado', 'obs_rh' => 'sem saldo'])->assertCreated();

        $linha = DB::table('ferias')->find($ferias);
        $this->assertSame(['reprovado', 'reprovado', 'sem saldo'], [$linha->status_ferias, $linha->status_aprovacao_rh, $linha->obs_rh]);
    }

    /** Hoje: o RH aprova mesmo sem o gestor ter aprovado (não há checagem de etapa). */
    public function test_hoje_rh_aprova_sem_o_gestor_ter_aprovado(): void
    {
        Gate::define('privilegio_aprovar_por_rh', fn () => true);
        $ferias = $this->ferias();

        $this->putJson(self::BASE."/{$ferias}/aprovarrh", ['status_aprovacao_rh' => 'aprovado', 'obs_rh' => null])->assertCreated();

        $linha = DB::table('ferias')->find($ferias);
        $this->assertSame([null, 'aprovado'], [$linha->status_aprovacao_gestor, $linha->status_aprovacao_rh]);
    }

    public function test_ferias_de_outra_empresa_nao_e_encontrada(): void
    {
        Gate::define('privilegio_aprovar_por_rh', fn () => true);
        $outra = EmpresaFactory::new()->create();
        $ferias = $this->ferias(['empresa_id' => $outra->id], $outra);

        $this->putJson(self::BASE."/{$ferias}/aprovarrh", ['status_aprovacao_rh' => 'aprovado', 'obs_rh' => null])->assertNotFound();
    }

    // ── Aprovação em massa (tela de Férias) ────────────────────────────────────

    /** Antes do E1-19: sem checagem de permissão, e sem quem aprovou nem data (gravava colunas da Demissão). */
    public function test_aprovacao_em_massa_registra_quem_aprovou_e_a_data(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $a = $this->ferias();
        $b = $this->ferias();

        $this->postJson(self::BASE.'/atualizacao-status', ['selecionados' => [[$a, $b]], 'obs_aprovacao' => 'lote', 'status_aprovacao' => 'aprovado'])->assertCreated();

        foreach ([$a, $b] as $id) {
            $linha = DB::table('ferias')->find($id);
            $this->assertSame(['aprovado', 'lote', $this->usuario->id], [$linha->status_aprovacao_gestor, $linha->obs_gestor, (int) $linha->gestor_aprovacao_id]);
            $this->assertNotNull($linha->data_aprovacao_gestor);
        }
        // Como nas outras movimentações, a aprovação em massa não dispara o aviso da próxima etapa.
        Queue::assertNothingPushed();
    }

    public function test_aprovacao_em_massa_sem_permissao_e_recusada(): void
    {
        $ferias = $this->ferias();

        $this->postJson(self::BASE.'/atualizacao-status', ['selecionados' => [[$ferias]], 'obs_aprovacao' => 'lote', 'status_aprovacao' => 'aprovado'])->assertForbidden();

        $this->assertNull(DB::table('ferias')->where('id', $ferias)->value('status_aprovacao_gestor'));
    }

    /** Uma de outro gestor no lote recusa o lote inteiro: nenhuma é gravada. */
    public function test_aprovacao_em_massa_com_uma_de_outro_gestor_nao_grava_nenhuma(): void
    {
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);
        $minha = $this->ferias();
        $deOutro = $this->ferias(['gestor_id' => $this->outroUsuario()]);

        $this->postJson(self::BASE.'/atualizacao-status', ['selecionados' => [[$minha, $deOutro]], 'obs_aprovacao' => 'lote', 'status_aprovacao' => 'aprovado'])->assertForbidden();

        $this->assertSame(0, DB::table('ferias')->whereNotNull('status_aprovacao_gestor')->count());
    }

    public function test_rh_aprova_em_massa_de_qualquer_gestor(): void
    {
        Gate::define('privilegio_aprovar_por_rh', fn () => true);
        $deOutro = $this->ferias(['gestor_id' => $this->outroUsuario()]);

        $this->postJson(self::BASE.'/atualizacao-status', ['selecionados' => [[$deOutro]], 'obs_aprovacao' => null, 'status_aprovacao' => 'aprovado'])->assertCreated();

        $this->assertSame('aprovado', DB::table('ferias')->where('id', $deOutro)->value('status_aprovacao_gestor'));
    }

    /** @param array<string, mixed> $campos */
    private function ferias(array $campos = [], ?Cliente $empresa = null): int
    {
        $empresa ??= $this->empresa;
        $admissao = AdmissaoFactory::new()->daEmpresa($empresa)->create(['data_admissao' => '2024-01-10']);
        $periodo = DB::table('periodos_aquisitivos')->insertGetId(['ano_inicial' => 2025, 'ano_final' => 2026, 'label' => '2025/2026']);

        return DB::table('ferias')->insertGetId($campos + [
            'empresa_id' => $empresa->id,
            'admissao_id' => $admissao->id,
            'periodo_aquisitivo_id' => $periodo,
            'data_saida' => $this->dia(10),
            'data_retorno' => $this->dia(39),
            'ultima_data' => $this->dia(39),
            'qnt_dias' => 30,
            'tem_faltas' => false,
            'solicitante_id' => $this->usuario->id,
            'data_solicitacao' => date('Y-m-d H:i:s'),
            'gestor_id' => $this->usuario->id,
        ]);
    }

    /** @param list<int> $autorizados */
    private function configAprovacaoExtra(array $autorizados): void
    {
        DB::table('aprovacao_extra_configs')->insert([
            'empresa_id' => $this->empresa->id,
            'tipo_processo' => 'ferias',
            'nome_aprovacao' => 'Diretoria',
            'usuarios_autorizados' => json_encode($autorizados),
            'ativo' => true,
        ]);
    }

    private function outroUsuario(): int
    {
        return UserFactory::new()->daEmpresa($this->empresa)->create()->id;
    }

    private function dia(int $deslocamento): string
    {
        return date('Y-m-d', strtotime("{$deslocamento} days"));
    }
}
