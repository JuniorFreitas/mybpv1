<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Jobs\Movimentacao\DemissaoPrevista\JobNotificacaoRecursiva as JobNotificacaoDemissao;
use App\Jobs\Movimentacao\FeriasPrevista\JobNotificacaoRecursiva as JobNotificacaoFerias;
use App\Jobs\Movimentacao\ValorExtraPrevista\JobNotificacaoRecursiva as JobNotificacaoValorExtra;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MovimentacaoAprovacaoMultiTenantTest extends TestCase
{
    private const TENANT_A = 10;

    private const TENANT_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Queue::fake();

        $this->withoutMiddleware([
            CarregaHabilidades::class,
            CheckPasswordReset::class,
        ]);

        $this->criarTabelas();
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);

        DB::table('users')->insert([
            ['id' => 1010, 'empresa_id' => self::TENANT_A, 'grupo_id' => 1, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
            ['id' => 1020, 'empresa_id' => self::TENANT_B, 'grupo_id' => 1, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
        ]);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function rotasLoteProvider(): array
    {
        return [
            'demissao' => ['/g/planejamento/movimentacao/demissao-prevista/atualizacao-status', 'demissao_previstas', 'status_aprovacao'],
            'ferias' => ['/g/planejamento/movimentacao/ferias-prevista/atualizacao-status', 'ferias', 'status_aprovacao_gestor'],
            'valor_extra' => ['/g/planejamento/movimentacao/valor-extra-prevista/atualizacao-status', 'valor_extra_previstas', 'status_aprovacao'],
            'intermitente_fixo' => ['/g/planejamento/movimentacao/intermitente-fixo-prevista/atualizacao-status', 'intermitente_fixo_previstas', 'status_aprovacao'],
            'transferencia' => ['/g/planejamento/movimentacao/transferencia-prevista/atualizacao-status', 'transferencia_previstas', 'status_aprovacao'],
        ];
    }

    #[Test]
    #[DataProvider('rotasLoteProvider')]
    public function atualizacao_status_em_lote_isola_por_tenant_e_valida_status_e_permissao(
        string $uri,
        string $tabela,
        string $colunaStatus,
    ): void {
        DB::table($tabela)->insert([
            // O usuário que aprova (1010) é o gestor escolhido nas duas; a da outra empresa não muda.
            ['id' => 1, 'empresa_id' => self::TENANT_A, 'gestor_id' => 1010, $colunaStatus => null],
            ['id' => 2, 'empresa_id' => self::TENANT_B, 'gestor_id' => 1010, $colunaStatus => null],
        ]);

        // Status inválido -> 422
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->postJson($uri, [
                'status_aprovacao' => 'hack',
                'obs_aprovacao' => 'Teste',
                'selecionados' => [[1]],
            ])
            ->assertStatus(422);

        // Sem permissão -> 403
        Gate::define('privilegio_aprovar_por_gestor', fn () => false);
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->postJson($uri, [
                'status_aprovacao' => 'aprovado',
                'obs_aprovacao' => 'Teste',
                'selecionados' => [[1]],
            ])
            ->assertForbidden();
        Gate::define('privilegio_aprovar_por_gestor', fn () => true);

        // Tenant A aprova lote contendo ID próprio (1) e ID do Tenant B (2):
        // apenas o registro 1 é alterado; o registro 2 permanece intacto.
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->postJson($uri, [
                'status_aprovacao' => 'aprovado',
                'obs_aprovacao' => 'Aprovado em lote',
                'selecionados' => [[1, 2]],
            ])
            ->assertStatus(201);

        $this->assertSame('aprovado', DB::table($tabela)->where('id', 1)->value($colunaStatus));
        $this->assertNull(DB::table($tabela)->where('id', 2)->value($colunaStatus));
    }

    #[Test]
    public function aprovar_extra_preserva_contratos_http_dispara_job_e_bloqueia_cross_tenant(): void
    {
        DB::table('demissao_previstas')->insert([
            ['id' => 1, 'empresa_id' => self::TENANT_A],
            ['id' => 2, 'empresa_id' => self::TENANT_B],
        ]);
        DB::table('ferias')->insert([
            ['id' => 1, 'empresa_id' => self::TENANT_A],
        ]);
        DB::table('valor_extra_previstas')->insert([
            ['id' => 1, 'empresa_id' => self::TENANT_A],
        ]);

        // Sem configuração ativa -> 400
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->putJson('/g/planejamento/movimentacao/demissao-prevista/1/aprovarextra', [
                'status_aprovacao_extra' => 'aprovado',
                'obs_aprovacao_extra' => 'Ok',
            ])
            ->assertStatus(400);

        DB::table('aprovacao_extra_configs')->insert([
            [
                'id' => 1,
                'empresa_id' => self::TENANT_A,
                'tipo_processo' => 'demissao',
                'nome_aprovacao' => 'Diretoria',
                'usuarios_autorizados' => json_encode([1010]),
                'ativo' => true,
            ],
            [
                'id' => 2,
                'empresa_id' => self::TENANT_A,
                'tipo_processo' => 'ferias',
                'nome_aprovacao' => 'Diretoria Férias',
                'usuarios_autorizados' => json_encode([1010]),
                'ativo' => true,
            ],
            [
                'id' => 3,
                'empresa_id' => self::TENANT_A,
                'tipo_processo' => 'valor_extra',
                'nome_aprovacao' => 'Diretoria Valor Extra',
                'usuarios_autorizados' => json_encode([1010]),
                'ativo' => true,
            ],
        ]);

        // Usuário não autorizado -> 403
        DB::table('users')->insert([
            ['id' => 1011, 'empresa_id' => self::TENANT_A, 'grupo_id' => 99, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
        ]);
        $this->actingAs($this->usuario(self::TENANT_A, 1011))
            ->putJson('/g/planejamento/movimentacao/demissao-prevista/1/aprovarextra', [
                'status_aprovacao_extra' => 'aprovado',
                'obs_aprovacao_extra' => 'Ok',
            ])
            ->assertStatus(403);

        // Cross-tenant (Tenant A tentando aprovar registro do Tenant B) -> 404
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->putJson('/g/planejamento/movimentacao/demissao-prevista/2/aprovarextra', [
                'status_aprovacao_extra' => 'aprovado',
                'obs_aprovacao_extra' => 'Hack',
            ])
            ->assertStatus(404);
        $this->assertNull(DB::table('demissao_previstas')->where('id', 2)->value('status_aprovacao_extra'));

        // Demissão sucesso -> 201 [] + JobNotificacaoDemissao
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->putJson('/g/planejamento/movimentacao/demissao-prevista/1/aprovarextra', [
                'status_aprovacao_extra' => 'aprovado',
                'obs_aprovacao_extra' => 'Autorizado',
            ])
            ->assertStatus(201);
        $this->assertSame('aprovado', DB::table('demissao_previstas')->where('id', 1)->value('status_aprovacao_extra'));
        Queue::assertPushed(JobNotificacaoDemissao::class);

        // Férias sucesso -> 200 msg + JobNotificacaoFerias
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->putJson('/g/planejamento/movimentacao/ferias-prevista/1/aprovarextra', [
                'status_aprovacao_extra' => 'reprovado',
                'obs_aprovacao_extra' => 'Reajuste',
            ])
            ->assertStatus(200)
            ->assertJsonPath('msg', 'Aprovação extra registrada com sucesso!');
        Queue::assertPushed(JobNotificacaoFerias::class);

        // Valor extra sucesso -> 201 + JobNotificacaoValorExtra
        $this->actingAs($this->usuario(self::TENANT_A, 1010))
            ->putJson('/g/planejamento/movimentacao/valor-extra-prevista/1/aprovarextra', [
                'status_aprovacao_extra' => 'aprovado',
                'obs_aprovacao_extra' => 'Ok',
            ])
            ->assertStatus(201);
        Queue::assertPushed(JobNotificacaoValorExtra::class);
    }

    private function usuario(int $empresaId, int $id): User
    {
        $user = new User([
            'nome' => 'Tester',
            'tipo' => User::FUNCIONARIO,
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
        ]);
        $user->id = $id;

        return $user;
    }

    private function criarTabelas(): void
    {
        foreach ([
            'papeis_habilidades',
            'habilidades',
            'papeis',
            'aprovacao_extra_configs',
            'demissao_previstas',
            'ferias',
            'valor_extra_previstas',
            'intermitente_fixo_previstas',
            'transferencia_previstas',
            'users',
        ] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->string('tipo')->nullable();
            $table->softDeletes();
        });

        Schema::create('papeis', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
            $table->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('habilidades', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
        });

        Schema::create('papeis_habilidades', function (Blueprint $table): void {
            $table->unsignedBigInteger('papel_id');
            $table->unsignedBigInteger('habilidade_id');
        });

        Schema::create('aprovacao_extra_configs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo_processo');
            $table->string('nome_aprovacao');
            $table->text('usuarios_autorizados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        foreach (['demissao_previstas', 'valor_extra_previstas', 'transferencia_previstas'] as $tabela) {
            Schema::create($tabela, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('empresa_id');
                $table->unsignedBigInteger('gestor_id')->nullable();
                $table->unsignedBigInteger('user_aprovacao_id')->nullable();
                $table->string('data_aprovacao')->nullable();
                $table->text('obs_aprovacao')->nullable();
                $table->string('status_aprovacao')->nullable();
                $table->unsignedBigInteger('aprovacao_extra_id')->nullable();
                $table->string('data_aprovacao_extra')->nullable();
                $table->text('obs_aprovacao_extra')->nullable();
                $table->string('status_aprovacao_extra')->nullable();
                $table->boolean('aprovacao_gestores_cc')->default(false);
                $table->timestamps();
            });
        }

        Schema::create('intermitente_fixo_previstas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('gestor_id')->nullable();
            $table->unsignedBigInteger('user_aprovacao_id')->nullable();
            $table->string('data_aprovacao')->nullable();
            $table->text('obs_aprovacao')->nullable();
            $table->string('status_aprovacao')->nullable();
            $table->unsignedBigInteger('aprovacao_extra_id')->nullable();
            $table->string('data_aprovacao_extra')->nullable();
            $table->text('obs_aprovacao_extra')->nullable();
            $table->string('status_aprovacao_extra')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ferias', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('gestor_id')->nullable();
            $table->unsignedBigInteger('gestor_aprovacao_id')->nullable();
            $table->string('data_aprovacao_gestor')->nullable();
            $table->unsignedBigInteger('user_aprovacao_id')->nullable();
            $table->string('data_aprovacao')->nullable();
            $table->text('obs_gestor')->nullable();
            $table->string('status_aprovacao_gestor')->nullable();
            $table->unsignedBigInteger('aprovacao_extra_id')->nullable();
            $table->string('data_aprovacao_extra')->nullable();
            $table->text('obs_aprovacao_extra')->nullable();
            $table->string('status_aprovacao_extra')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
