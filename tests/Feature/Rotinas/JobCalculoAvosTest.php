<?php

namespace Tests\Feature\Rotinas;

use App\Infrastructure\Ferias\AtualizadorAvosFerias;
use App\Jobs\Rotinas\JobCalculoAvos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E2-20 / D-017 / D-018 / D-019 — gravação dos avos de férias pela CLT (`AtualizadorAvosFerias`,
 * usado pelo `JobCalculoAvos` semanal e pelo `mybp:calculoAvos`). Datas fixas via `$hoje`, exceto no
 * teste do job, que usa a data real.
 */
class JobCalculoAvosTest extends TestCase
{
    private const HOJE = '2026-11-21';

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        foreach (['ferias_calculo_avos', 'periodos_aquisitivos', 'demissaos', 'admissoes', 'feedback_curriculos'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
        Schema::create('feedback_curriculos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->softDeletes();
        });
        Schema::create('admissoes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('feedback_id');
            $t->string('data_admissao')->nullable();
            $t->softDeletes();
        });
        Schema::create('demissaos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('feedback_id');
        });
        Schema::create('periodos_aquisitivos', function (Blueprint $t) {
            $t->id();
            $t->string('ano_inicial');
            $t->string('ano_final');
            $t->string('label');
        });
        Schema::create('ferias_calculo_avos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->unsignedBigInteger('admissao_id');
            $t->unsignedBigInteger('periodo_aquisitivo_id');
            $t->decimal('total_avos', 8, 2)->default(0);
            $t->longText('historico')->nullable();
            $t->boolean('atualizado_via_script')->nullable();
            $t->dateTime('ultima_atualizacao')->nullable();
        });
    }

    public function test_abre_as_linhas_do_periodo_atual_e_do_anterior_e_cria_os_periodos(): void
    {
        $admissao = $this->admissao('2024-10-20');
        Log::spy();

        $contagem = $this->atualizar();

        $this->assertSame(['admissoes' => 1, 'inseridas' => 2, 'atualizadas' => 0, 'sem_data_admissao' => 0, 'falhas' => 0], $contagem);
        $this->assertSame(['2025/2026', '2026/2027'], DB::table('periodos_aquisitivos')->orderBy('ano_inicial')->pluck('label')->all());
        $anterior = $this->linha($admissao, 2025);
        $atual = $this->linha($admissao, 2026);
        $this->assertEquals(30, (float) $anterior->total_avos);
        $this->assertCount(12, json_decode($anterior->historico, true));
        $this->assertEquals(2.5, (float) $atual->total_avos);
        $this->assertSame('2026-10-20', json_decode($atual->historico, true)[0]['data_mes']);
        $this->assertTrue((bool) $atual->atualizado_via_script);
        $this->assertSame($this->empresaDa($admissao), (int) $atual->empresa_id);
        $this->assertNull($this->linha($admissao, 2024), 'o semanal não reabre períodos mais antigos');
        Log::shouldHaveReceived('info')->with('ferias.calculo_avos.periodo_aquisitivo_criado', \Mockery::any())->twice();
    }

    public function test_rodar_de_novo_nao_duplica_nem_regrava(): void
    {
        $admissao = $this->admissao('2024-10-20');
        $this->atualizar();
        DB::table('ferias_calculo_avos')->update(['ultima_atualizacao' => '2000-01-01 00:00:00']);

        $contagem = $this->atualizar();

        $this->assertSame(0, $contagem['inseridas'] + $contagem['atualizadas']);
        $this->assertSame(2, DB::table('ferias_calculo_avos')->where('admissao_id', $admissao)->count());
        $this->assertSame(2, DB::table('periodos_aquisitivos')->count());
        $this->assertSame(['2000-01-01 00:00:00'], DB::table('ferias_calculo_avos')->distinct()->pluck('ultima_atualizacao')->all());
    }

    /** Linha gravada pela regra antiga (mês do calendário) é recalculada pela CLT. */
    public function test_linha_da_regra_antiga_e_recalculada_pela_clt(): void
    {
        $admissao = $this->admissao('2026-10-25');
        $periodo = DB::table('periodos_aquisitivos')->insertGetId(['ano_inicial' => 2026, 'ano_final' => 2027, 'label' => '2026/2027']);
        // Antes: admitido depois do dia 16 não contava outubro e ganhava novembro adiantado.
        $linha = DB::table('ferias_calculo_avos')->insertGetId([
            'admissao_id' => $admissao, 'periodo_aquisitivo_id' => $periodo, 'total_avos' => 2.5,
            'historico' => json_encode([['data_mes' => '2026-11-25', 'total_avos' => 2.5, 'data_atualizacao' => '2026-11-01 03:00:00']]),
        ]);

        $contagem = $this->atualizar();

        $this->assertSame(1, $contagem['atualizadas']);
        $historico = json_decode(DB::table('ferias_calculo_avos')->where('id', $linha)->value('historico'), true);
        $this->assertSame([['2026-10-25', '2026-11-08', 2.5]], array_map(fn ($l) => [$l['data_mes'], $l['adquirido_em'], $l['total_avos']], $historico));
    }

    public function test_mes_novo_mantem_o_carimbo_dos_meses_que_ja_estavam(): void
    {
        $admissao = $this->admissao('2026-10-20');
        $this->atualizar('2026-11-05');
        $linha = $this->linha($admissao, 2026);
        $historico = json_decode($linha->historico, true);
        $historico[0]['data_atualizacao'] = '2026-11-05 03:00:00';
        DB::table('ferias_calculo_avos')->where('id', $linha->id)->update(['historico' => json_encode($historico)]);

        $this->atualizar('2026-12-10');

        $novo = json_decode($this->linha($admissao, 2026)->historico, true);
        $this->assertCount(2, $novo);
        $this->assertSame('2026-11-05 03:00:00', $novo[0]['data_atualizacao']);
        $this->assertEquals(5.0, (float) $this->linha($admissao, 2026)->total_avos);
    }

    public function test_sem_mes_que_conte_nao_grava_linha(): void
    {
        $admissao = $this->admissao('2026-11-15');

        $this->atualizar();

        $this->assertSame(0, DB::table('ferias_calculo_avos')->where('admissao_id', $admissao)->count());
    }

    public function test_falha_numa_admissao_nao_impede_as_outras(): void
    {
        $quebrada = $this->admissao('2024-10-20');
        DB::table('admissoes')->where('id', $quebrada)->update(['data_admissao' => '0000-13-45']);
        $boa = $this->admissao('2024-10-20');
        Log::spy();

        $contagem = $this->atualizar();

        $this->assertSame(1, $contagem['falhas']);
        $this->assertSame(2, DB::table('ferias_calculo_avos')->where('admissao_id', $boa)->count());
        Log::shouldHaveReceived('warning')->with('ferias.calculo_avos.falha_admissao', \Mockery::on(fn ($c) => $c['admissao_id'] === $quebrada && isset($c['codigo_erro'])))->once();
    }

    /** Sem data de admissão não há período para contar: pula sem gravar e sem contar como falha. */
    public function test_sem_data_de_admissao_e_pulada_sem_falha(): void
    {
        $sem = $this->admissao('2024-10-20');
        DB::table('admissoes')->where('id', $sem)->update(['data_admissao' => null]);
        Log::spy();

        $contagem = $this->atualizar();

        $this->assertSame([1, 0], [$contagem['sem_data_admissao'], $contagem['falhas']]);
        $this->assertSame(0, DB::table('ferias_calculo_avos')->where('admissao_id', $sem)->count());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_demitido_fica_de_fora(): void
    {
        $admissao = $this->admissao('2024-10-20');
        DB::table('demissaos')->insert(['feedback_id' => DB::table('admissoes')->where('id', $admissao)->value('feedback_id')]);

        $this->atualizar();

        $this->assertSame(0, DB::table('ferias_calculo_avos')->count());
    }

    public function test_admissao_excluida_fica_de_fora(): void
    {
        $admissao = $this->admissao('2024-10-20');
        DB::table('admissoes')->where('id', $admissao)->update(['deleted_at' => '2026-01-01 00:00:00']);

        $this->assertSame(0, $this->atualizar()['admissoes']);
        $this->assertSame(0, DB::table('ferias_calculo_avos')->count());
    }

    public function test_simular_nao_grava_nada(): void
    {
        $this->admissao('2024-10-20');

        $contagem = (new AtualizadorAvosFerias)->atualizar(ultimosPeriodos: null, simular: true, hoje: self::HOJE);

        $this->assertSame(3, $contagem['inseridas']);
        $this->assertSame(0, DB::table('ferias_calculo_avos')->count());
        $this->assertSame(0, DB::table('periodos_aquisitivos')->count());
    }

    /** `mybp:calculoAvos`: todos os períodos desde a admissão. */
    public function test_script_recalcula_todos_os_periodos(): void
    {
        $admissao = $this->admissao('2023-05-10');

        (new AtualizadorAvosFerias)->atualizar(ultimosPeriodos: null, hoje: self::HOJE);

        $totais = DB::table('ferias_calculo_avos as f')->join('periodos_aquisitivos as p', 'p.id', '=', 'f.periodo_aquisitivo_id')
            ->where('f.admissao_id', $admissao)->orderBy('p.ano_inicial')->pluck('f.total_avos', 'p.label')->map(fn ($t) => (float) $t)->all();
        $this->assertSame(['2023/2024' => 30.0, '2024/2025' => 30.0, '2025/2026' => 30.0, '2026/2027' => 15.0], $totais);
    }

    /** O job semanal (data real) recalcula só os dois períodos mais recentes. */
    public function test_job_semanal_olha_so_o_periodo_atual_e_o_anterior(): void
    {
        $admissao = $this->admissao('2015-01-01');
        $ano = (int) date('Y');

        (new JobCalculoAvos)->handle();

        $this->assertEquals(30, (float) $this->linha($admissao, $ano - 1)?->total_avos);
        $this->assertSame(0, DB::table('ferias_calculo_avos as f')->join('periodos_aquisitivos as p', 'p.id', '=', 'f.periodo_aquisitivo_id')
            ->where('f.admissao_id', $admissao)->where('p.ano_inicial', '<', $ano - 1)->count());
    }

    /** @return array{admissoes: int, inseridas: int, atualizadas: int, sem_data_admissao: int, falhas: int} */
    private function atualizar(string $hoje = self::HOJE): array
    {
        return (new AtualizadorAvosFerias)->atualizar(ultimosPeriodos: 2, hoje: $hoje);
    }

    private function admissao(string $data): int
    {
        $feedback = DB::table('feedback_curriculos')->insertGetId(['empresa_id' => 10]);

        return DB::table('admissoes')->insertGetId(['feedback_id' => $feedback, 'data_admissao' => $data]);
    }

    private function linha(int $admissao, int $anoInicial): ?object
    {
        return DB::table('ferias_calculo_avos as f')->join('periodos_aquisitivos as p', 'p.id', '=', 'f.periodo_aquisitivo_id')
            ->where('f.admissao_id', $admissao)->where('p.ano_inicial', $anoInicial)->select('f.*')->first();
    }

    private function empresaDa(int $admissao): int
    {
        return (int) DB::table('feedback_curriculos')->where('id', DB::table('admissoes')->where('id', $admissao)->value('feedback_id'))->value('empresa_id');
    }
}
