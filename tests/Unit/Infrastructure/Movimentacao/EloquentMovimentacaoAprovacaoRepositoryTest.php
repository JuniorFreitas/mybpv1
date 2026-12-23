<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Movimentacao;

use App\Domain\Movimentacao\Enums\StatusAprovacao;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Movimentacao\ValueObjects\LoteAprovacaoIds;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Movimentacao\EloquentMovimentacaoAprovacaoRepository;
use DateTimeImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentMovimentacaoAprovacaoRepositoryTest extends TestCase
{
    private EloquentMovimentacaoAprovacaoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        $this->criarTabelas();
        $this->repository = new EloquentMovimentacaoAprovacaoRepository;
    }

    #[Test]
    public function aprova_em_lote_isolando_tenant_e_respeitando_soft_deletes(): void
    {
        DB::table('demissao_previstas')->insert([
            ['id' => 1, 'empresa_id' => 10, 'status_aprovacao' => null],
            ['id' => 2, 'empresa_id' => 20, 'status_aprovacao' => null],
        ]);

        DB::table('ferias')->insert([
            ['id' => 10, 'empresa_id' => 10, 'status_aprovacao_gestor' => null, 'deleted_at' => null],
            ['id' => 11, 'empresa_id' => 10, 'status_aprovacao_gestor' => null, 'deleted_at' => now()->toDateTimeString()],
            ['id' => 12, 'empresa_id' => 20, 'status_aprovacao_gestor' => null, 'deleted_at' => null],
        ]);

        DB::table('valor_extra_previstas')->insert([
            ['id' => 20, 'empresa_id' => 10, 'status_aprovacao' => null],
        ]);

        DB::table('intermitente_fixo_previstas')->insert([
            ['id' => 30, 'empresa_id' => 10, 'status_aprovacao' => null, 'deleted_at' => null],
        ]);

        DB::table('transferencia_previstas')->insert([
            ['id' => 40, 'empresa_id' => 10, 'status_aprovacao' => null],
        ]);

        DB::table('mudanca_cargo')->insert([
            ['id' => 50, 'empresa_id' => 10, 'status_aprovacao_gestor' => null, 'deleted_at' => null],
        ]);

        $tenant10 = TenantId::fromInt(10);
        $decisao = new DecisaoAprovacao(
            StatusAprovacao::APROVADO,
            901,
            'Aprovado',
            new DateTimeImmutable('2026-12-18 12:00:00')
        );

        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::DEMISSAO,
            LoteAprovacaoIds::fromSelecionados([[1, 2]]),
            $decisao,
            $tenant10,
        ));
        $this->assertSame('aprovado', DB::table('demissao_previstas')->where('id', 1)->value('status_aprovacao'));
        $this->assertNull(DB::table('demissao_previstas')->where('id', 2)->value('status_aprovacao'));

        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::FERIAS,
            LoteAprovacaoIds::fromSelecionados([[10, 11, 12]]),
            $decisao,
            $tenant10,
        ));
        $this->assertSame('aprovado', DB::table('ferias')->where('id', 10)->value('status_aprovacao_gestor'));
        $this->assertSame(901, (int) DB::table('ferias')->where('id', 10)->value('gestor_aprovacao_id'));
        $this->assertNotNull(DB::table('ferias')->where('id', 10)->value('data_aprovacao_gestor'));
        $this->assertNull(DB::table('ferias')->where('id', 11)->value('status_aprovacao_gestor'));
        $this->assertNull(DB::table('ferias')->where('id', 12)->value('status_aprovacao_gestor'));

        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::VALOR_EXTRA,
            LoteAprovacaoIds::fromSelecionados([20]),
            $decisao,
            $tenant10,
        ));
        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::INTERMITENTE_FIXO,
            LoteAprovacaoIds::fromSelecionados([30]),
            $decisao,
            $tenant10,
        ));
        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::TRANSFERENCIA,
            LoteAprovacaoIds::fromSelecionados([40]),
            $decisao,
            $tenant10,
            static fn (int $id, ?string $obs): string => "{$obs} [RH #{$id}]"
        ));
        $this->assertSame('Aprovado [RH #40]', DB::table('transferencia_previstas')->where('id', 40)->value('obs_aprovacao'));

        $this->assertSame(1, $this->repository->atualizarStatusGestorEmLote(
            TipoMovimentacao::MUDANCA_CARGO,
            LoteAprovacaoIds::fromSelecionados([50]),
            $decisao,
            $tenant10,
        ));
        $this->assertSame('aprovado', DB::table('mudanca_cargo')->where('id', 50)->value('status_aprovacao_gestor'));
    }

    #[Test]
    public function registra_aprovacao_extra_isolada_por_tenant_e_rejeita_tipo_nao_suportado(): void
    {
        DB::table('demissao_previstas')->insert([
            ['id' => 1, 'empresa_id' => 10],
            ['id' => 2, 'empresa_id' => 20],
        ]);

        $decisao = new DecisaoAprovacao(StatusAprovacao::REPROVADO, 901, 'Negado');

        $this->assertFalse($this->repository->registrarAprovacaoExtra(TipoMovimentacao::DEMISSAO, 0, $decisao, TenantId::fromInt(10)));
        $this->assertFalse($this->repository->registrarAprovacaoExtra(TipoMovimentacao::DEMISSAO, 2, $decisao, TenantId::fromInt(10)));
        $this->assertTrue($this->repository->registrarAprovacaoExtra(TipoMovimentacao::DEMISSAO, 1, $decisao, TenantId::fromInt(10)));
        $this->assertSame('reprovado', DB::table('demissao_previstas')->where('id', 1)->value('status_aprovacao_extra'));
        $this->assertNull(DB::table('demissao_previstas')->where('id', 2)->value('status_aprovacao_extra'));

        $this->expectException(InvalidArgumentException::class);
        $this->repository->registrarAprovacaoExtra(TipoMovimentacao::ADMISSAO, 1, $decisao, TenantId::fromInt(10));
    }

    private function criarTabelas(): void
    {
        foreach ([
            'demissao_previstas',
            'ferias',
            'valor_extra_previstas',
            'intermitente_fixo_previstas',
            'transferencia_previstas',
            'mudanca_cargo',
        ] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        foreach (['demissao_previstas', 'valor_extra_previstas', 'transferencia_previstas'] as $tabela) {
            Schema::create($tabela, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('empresa_id');
                $table->unsignedBigInteger('user_aprovacao_id')->nullable();
                $table->string('data_aprovacao')->nullable();
                $table->text('obs_aprovacao')->nullable();
                $table->string('status_aprovacao')->nullable();
                $table->unsignedBigInteger('aprovacao_extra_id')->nullable();
                $table->string('data_aprovacao_extra')->nullable();
                $table->text('obs_aprovacao_extra')->nullable();
                $table->string('status_aprovacao_extra')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('intermitente_fixo_previstas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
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

        foreach (['ferias', 'mudanca_cargo'] as $tabela) {
            Schema::create($tabela, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('empresa_id');
                $table->unsignedBigInteger('gestor_aprovacao_id')->nullable();
                $table->string('data_aprovacao_gestor')->nullable();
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
}
