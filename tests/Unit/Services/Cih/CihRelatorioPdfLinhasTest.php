<?php

namespace Tests\Unit\Services\Cih;

use App\Jobs\Admissao\Apontamento\Cih\JobExportaCihPdf;
use App\Models\Cih;
use App\Models\User;
use App\Services\Cih\CihQueryBuilder;
use App\Services\Cih\CihRelatorioPdfLinhas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CihRelatorioPdfLinhasTest extends TestCase
{
    private const EMPRESA = 10;
    private const OUTRA_EMPRESA = 20;

    private int $proximoId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        $this->criarSchema();
    }

    public function test_gera_uma_linha_por_colaborador_da_cih(): void
    {
        $this->actingAs($this->usuario(['admissao_cih_ver_todas']));

        $this->criarCih(['acao' => 'FALTA'], [
            ['nome' => 'ANA', 'vaga' => 'ANALISTA'],
            ['nome' => 'BRUNO', 'vaga' => 'TÉCNICO'],
        ]);

        $linhas = $this->montar();

        $this->assertCount(2, $linhas);
        $this->assertEqualsCanonicalizing(['ANA', 'BRUNO'], array_column($linhas, 'colaborador'));
        $this->assertEqualsCanonicalizing(['ANALISTA', 'TÉCNICO'], array_column($linhas, 'cargo'));
    }

    public function test_relacoes_ausentes_nao_quebram_e_preenchem_area_e_centro_de_custo(): void
    {
        $this->actingAs($this->usuario(['admissao_cih_ver_todas']));

        $this->criarCih(['outra_area' => 'ÁREA LIVRE', 'outra_tag' => 'OUTRA', 'status' => null], [
            ['nome' => 'CARLA', 'vaga' => null],
        ]);

        $linha = $this->montar()[0];

        $this->assertSame('', $linha['cargo']);
        $this->assertSame('ÁREA LIVRE', $linha['area']);
        $this->assertSame('', $linha['centro_de_custo']);
        $this->assertSame('OUTRA', $linha['tag']);
        $this->assertSame('aguardando', $linha['status']);
        $this->assertSame('', $linha['responsavel_lancamento']);
    }

    public function test_nao_inclui_cih_de_outra_empresa(): void
    {
        $this->actingAs($this->usuario(['admissao_cih_ver_todas']));

        $this->criarCih([], [['nome' => 'DA EMPRESA', 'vaga' => 'X']]);
        $this->criarCih(['empresa_id' => self::OUTRA_EMPRESA], [['nome' => 'DE FORA', 'vaga' => 'Y']]);

        $this->assertSame(['DA EMPRESA'], array_column($this->montar(), 'colaborador'));
    }

    public function test_quantidade_de_queries_nao_cresce_com_o_volume(): void
    {
        $this->actingAs($this->usuario(['admissao_cih_ver_todas']));

        for ($i = 0; $i < 3; $i++) {
            $this->criarCih([], [['nome' => "C{$i}", 'vaga' => "V{$i}"]]);
        }
        $queriesPoucos = $this->contarQueries(fn () => $this->montar());

        for ($i = 3; $i < 40; $i++) {
            $this->criarCih([], [['nome' => "C{$i}", 'vaga' => "V{$i}"]]);
        }
        $queriesMuitos = $this->contarQueries(fn () => $this->montar());

        $this->assertSame($queriesPoucos, $queriesMuitos);
    }

    public function test_consulta_do_pdf_mantem_escopo_de_vinculados_sem_ver_todas(): void
    {
        $user = $this->usuario([]);
        $this->actingAs($user);

        $sql = strtolower(CihQueryBuilder::forPdfReport($user)->toSql());

        $this->assertStringContainsString('user_lancamento_id', $sql);
        $this->assertStringContainsString('or ', $sql);
        $this->assertStringNotContainsString('order by', $sql);
    }

    public function test_job_nao_enfileira_duplicado_para_mesmo_pedido(): void
    {
        $periodo = ['filtro_periodo' => false, 'data_inicio' => '', 'data_fim' => ''];

        $a = new JobExportaCihPdf(1, ['status' => 'aprovado'], $periodo, 'a.pdf', 'CIH');
        $b = new JobExportaCihPdf(1, ['status' => 'aprovado'], $periodo, 'b.pdf', 'CIH');
        $outroFiltro = new JobExportaCihPdf(1, ['status' => 'reprovado'], $periodo, 'c.pdf', 'CIH');
        $outroUsuario = new JobExportaCihPdf(2, ['status' => 'aprovado'], $periodo, 'd.pdf', 'CIH');

        $this->assertSame($a->uniqueId(), $b->uniqueId());
        $this->assertNotSame($a->uniqueId(), $outroFiltro->uniqueId());
        $this->assertNotSame($a->uniqueId(), $outroUsuario->uniqueId());
    }

    /**
     * @return list<array<string, string>>
     */
    private function montar(): array
    {
        $user = auth()->user();
        $query = CihQueryBuilder::forPdfReport($user)
            ->where((new Cih())->qualifyColumn('empresa_id'), $user->empresa_id);

        return (new CihRelatorioPdfLinhas())->montar($query);
    }

    private function contarQueries(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    /**
     * @param array<string, mixed> $atributos
     * @param list<array{nome: string, vaga: ?string}> $colaboradores
     */
    private function criarCih(array $atributos, array $colaboradores): void
    {
        $empresaId = $atributos['empresa_id'] ?? self::EMPRESA;
        $cihId = DB::table('cihs')->insertGetId(array_merge([
            'empresa_id' => $empresaId,
            'acao' => 'AÇÃO',
            'status' => 'aprovado',
            'created_at' => now(),
            'updated_at' => now(),
        ], $atributos));

        foreach ($colaboradores as $colaborador) {
            $id = $this->proximoId++;
            DB::table('curriculos')->insert(['id' => $id, 'nome' => $colaborador['nome'], 'empresa_id' => $empresaId]);
            DB::table('users')->insert(['id' => $id, 'nome' => $colaborador['nome'], 'empresa_id' => $empresaId]);

            $vagaAbertaId = null;
            if ($colaborador['vaga'] !== null) {
                DB::table('vagas')->insert(['id' => $id, 'nome' => $colaborador['vaga'], 'empresa_id' => $empresaId]);
                DB::table('vagas_abertas')->insert(['id' => $id, 'vaga_id' => $id, 'empresa_id' => $empresaId]);
                $vagaAbertaId = $id;
            }

            DB::table('feedback_curriculos')->insert([
                'id' => $id,
                'curriculo_id' => $id,
                'vagas_abertas_id' => $vagaAbertaId,
                'empresa_id' => $empresaId,
            ]);
            DB::table('cih_feedback')->insert(['cih_id' => $cihId, 'feedback_id' => $id]);
        }
    }

    /**
     * @param list<string> $habilidades
     */
    private function usuario(array $habilidades): User
    {
        $user = new class extends User {
            /** @var list<string> */
            public array $habilidadesPermitidas = [];

            public function can($ability, $arguments = []): bool
            {
                return in_array($ability, $this->habilidadesPermitidas, true);
            }
        };
        $user->id = 1;
        $user->empresa_id = self::EMPRESA;
        $user->grupo_id = 1;
        $user->habilidadesPermitidas = $habilidades;

        return $user;
    }

    private function criarSchema(): void
    {
        $tabelas = [
            'cihs' => function (Blueprint $t) {
                $t->increments('id');
                foreach (['tag_id', 'area_id', 'centro_custo_id', 'gestor_id', 'user_aprovacao_id', 'user_rh_id', 'user_lancamento_id', 'empresa_id'] as $col) {
                    $t->unsignedInteger($col)->nullable();
                }
                foreach (['outra_tag', 'outra_area', 'status', 'resposta_rh', 'acao'] as $col) {
                    $t->string($col)->nullable();
                }
                $t->dateTime('data_lancamento')->nullable();
                $t->dateTime('data_aprovacao')->nullable();
                $t->dateTime('data_aprovacao_rh')->nullable();
                $t->boolean('varios_colaboradores')->default(false);
                $t->timestamps();
                $t->softDeletes();
            },
            'cih_feedback' => function (Blueprint $t) {
                $t->unsignedInteger('cih_id');
                $t->unsignedInteger('feedback_id');
            },
            'feedback_curriculos' => function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('curriculo_id')->nullable();
                $t->unsignedInteger('vagas_abertas_id')->nullable();
                $t->unsignedInteger('empresa_id')->nullable();
                $t->softDeletes();
            },
            'curriculos' => function (Blueprint $t) {
                $t->increments('id');
                $t->string('nome')->nullable();
                $t->unsignedInteger('empresa_id')->nullable();
                $t->softDeletes();
            },
            'admissoes' => function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('feedback_id')->nullable();
                $t->string('cargo')->nullable();
                $t->unsignedInteger('centro_custo_id')->nullable();
                $t->softDeletes();
            },
            'vagas_abertas' => function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('vaga_id')->nullable();
                $t->unsignedInteger('empresa_id')->nullable();
            },
            'vagas' => function (Blueprint $t) {
                $t->increments('id');
                $t->string('nome')->nullable();
                $t->unsignedInteger('empresa_id')->nullable();
            },
        ];

        foreach (['cih_tags', 'area_etiquetas', 'centro_custos'] as $tabela) {
            $tabelas[$tabela] = function (Blueprint $t) {
                $t->increments('id');
                $t->string('label')->nullable();
                $t->unsignedInteger('empresa_id')->nullable();
            };
        }

        $tabelas['users'] = function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome')->nullable();
            $t->unsignedInteger('empresa_id')->nullable();
            $t->softDeletes();
        };

        foreach ($tabelas as $nome => $definicao) {
            Schema::dropIfExists($nome);
            Schema::create($nome, $definicao);
        }
    }
}
