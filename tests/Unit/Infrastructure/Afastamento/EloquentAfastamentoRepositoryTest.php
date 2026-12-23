<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Afastamento;

use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\ValueObjects\PeriodoAfastamento;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Afastamento\EloquentAfastamentoRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAfastamentoRepositoryTest extends TestCase
{
    private EloquentAfastamentoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();

        $this->criarTabelas();
        $this->repository = new EloquentAfastamentoRepository;
    }

    #[Test]
    public function isola_historico_por_tenant_mesmo_sem_usuario_autenticado_no_console(): void
    {
        $this->inserirFeedback(1, 10);
        $this->inserirFeedback(2, 20);
        $this->inserirFeedback(3, 10, deletedAt: now()->toDateTimeString());

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $this->assertTrue($this->repository->historicoPertenceAoTenant(1, $tenant10));
        $this->assertFalse($this->repository->historicoPertenceAoTenant(2, $tenant10));
        $this->assertFalse($this->repository->historicoPertenceAoTenant(3, $tenant10));
        $this->assertFalse($this->repository->historicoPertenceAoTenant(0, $tenant10));
        $this->assertTrue($this->repository->historicoPertenceAoTenant(2, $tenant20));
    }

    #[Test]
    public function cria_atualiza_busca_ids_e_carrega_historico_com_isolamento_multi_tenant(): void
    {
        $this->inserirUser(101, 10);
        $this->inserirUser(201, 20);
        $this->inserirFeedback(1, 10);
        $this->inserirFeedback(2, 20);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $id1 = $this->repository->criar(new AfastamentoParaCriar(
            feedbackId: 1,
            motivo: 'Férias',
            periodo: PeriodoAfastamento::fromStringBr('01/02/2026 até 10/02/2026'),
            observacao: 'Primeira',
            cadastradoPorId: 101,
        ), $tenant10);

        $id2 = $this->repository->criar(new AfastamentoParaCriar(
            feedbackId: 1,
            motivo: 'Licença',
            periodo: PeriodoAfastamento::fromStringBr('15/02/2026 até 20/02/2026'),
            observacao: null,
            cadastradoPorId: 101,
        ), $tenant10);

        $idOutroTenant = $this->repository->criar(new AfastamentoParaCriar(
            feedbackId: 2,
            motivo: 'Outro tenant',
            periodo: PeriodoAfastamento::fromStringBr('01/03/2026 até 05/03/2026'),
            observacao: null,
            cadastradoPorId: 201,
        ), $tenant20);

        $this->assertSame([$id1, $id2], $this->repository->buscarIdsExistentesNoHistorico(1, [$id1, $id2, $idOutroTenant], $tenant10));
        $this->assertSame([], $this->repository->buscarIdsExistentesNoHistorico(1, [$id1], $tenant20));
        $this->assertSame([], $this->repository->buscarIdsExistentesNoHistorico(1, [], $tenant10));

        // Tenant 20 não pode atualizar afastamento do Tenant 10
        $this->assertFalse($this->repository->atualizar(1, new AfastamentoParaAtualizar(
            id: $id1,
            motivo: 'Hack',
            periodo: PeriodoAfastamento::fromStringBr('01/04/2026 até 02/04/2026'),
        ), $tenant20));

        // Tenant 10 atualiza seu próprio afastamento
        $this->assertTrue($this->repository->atualizar(1, new AfastamentoParaAtualizar(
            id: $id1,
            motivo: 'Férias ajustadas',
            periodo: PeriodoAfastamento::fromStringBr('02/02/2026 até 12/02/2026'),
            observacao: 'Atualizada',
        ), $tenant10));

        $dados = $this->repository->carregarHistoricoComAfastamentos(1, $tenant10);
        $this->assertNotNull($dados);
        $this->assertSame(1, $dados['id']);
        $this->assertSame(10, $dados['empresa_id']);
        $this->assertCount(2, $dados['afastamentos']);
        // Ordenado por id desc
        $this->assertSame($id2, $dados['afastamentos'][0]['id']);
        $this->assertSame($id1, $dados['afastamentos'][1]['id']);
        $this->assertSame('Férias ajustadas', $dados['afastamentos'][1]['motivo']);
        $this->assertSame('02/02/2026 até 12/02/2026', $dados['afastamentos'][1]['periodo']);

        $this->assertNull($this->repository->carregarHistoricoComAfastamentos(1, $tenant20));
        $this->assertNull($this->repository->carregarHistoricoComAfastamentos(0, $tenant10));
    }

    #[Test]
    public function lanca_excecao_ao_tentar_criar_em_historico_de_outro_tenant(): void
    {
        $this->inserirFeedback(2, 20);

        $this->expectException(HistoricoAfastamentoNaoEncontradoException::class);

        $this->repository->criar(new AfastamentoParaCriar(
            feedbackId: 2,
            motivo: 'Férias',
            periodo: PeriodoAfastamento::fromStringBr('01/02/2026 até 10/02/2026'),
        ), TenantId::fromInt(10));
    }

    private function inserirUser(int $id, int $empresaId): void
    {
        DB::table('users')->insert([
            'id' => $id,
            'empresa_id' => $empresaId,
        ]);
    }

    private function inserirFeedback(int $id, int $empresaId, ?string $deletedAt = null): void
    {
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'curriculo_id' => $id,
            'empresa_id' => $empresaId,
            'deleted_at' => $deletedAt,
        ]);
    }

    private function criarTabelas(): void
    {
        foreach (['afastamento_anexos', 'arquivos', 'afastamentos', 'feedback_curriculos', 'curriculos', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('curriculos', function (Blueprint $table): void {
            $table->id();
            $table->string('nome')->nullable();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('afastamentos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('feedback_id');
            $table->unsignedBigInteger('cadastrado_id')->nullable();
            $table->string('motivo')->nullable();
            $table->date('data_inicio')->nullable();
            $table->date('data_fim')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();
        });

        Schema::create('arquivos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->boolean('imagem')->default(false);
            $table->string('layout')->nullable();
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->unsignedBigInteger('bytes')->default(0);
            $table->boolean('temporario')->default(true);
            $table->string('chave')->nullable();
            $table->string('disco')->nullable();
            $table->timestamps();
        });

        Schema::create('afastamento_anexos', function (Blueprint $table): void {
            $table->unsignedBigInteger('arquivo_id');
            $table->unsignedBigInteger('afastamento_id');
        });
    }
}
