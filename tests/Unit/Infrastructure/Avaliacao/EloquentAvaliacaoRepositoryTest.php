<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Avaliacao;

use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Avaliacao\Exceptions\AvaliacaoNaoEncontradaException;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Avaliacao\EloquentAvaliacaoRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAvaliacaoRepositoryTest extends TestCase
{
    private EloquentAvaliacaoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Cache::flush();

        Schema::create('avaliacoes_tipos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('titulo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('tipo_pj')->default(false);
        });

        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_tipo_id')->nullable();
            $table->string('titulo')->nullable();
            $table->string('status')->default(StatusAvaliacao::AGUARDANDO_INICIO->value);
            $table->boolean('ativo')->default(true);
            $table->boolean('auto_avaliacao')->default(true);
            $table->boolean('tipo_pj')->default(false);
            $table->boolean('mostrar_notas_avaliador_final')->default(false);
            $table->integer('ano_avaliacao')->nullable();
            $table->dateTime('data_inicio_prazo')->nullable();
            $table->dateTime('data_fim_prazo')->nullable();
            $table->json('fluxo')->nullable();
        });

        Schema::create('avaliacoes_prorrogacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_id');
            $table->unsignedInteger('user_id');
            $table->string('status_anterior', 40);
            $table->string('status_novo', 40);
            $table->dateTime('data_fim_prazo_anterior')->nullable();
            $table->dateTime('data_fim_prazo_nova');
            $table->text('motivo');
            $table->timestamps();
        });

        $this->repository = new EloquentAvaliacaoRepository;
    }

    #[Test]
    public function funciona_sem_auth_e_isola_tenants_em_crud_e_prorrogacao(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        // Cria ignorando empresa_id malicioso
        $id = $this->repository->criar($tenant10, [
            'titulo' => 'Avaliação Tenant 10',
            'empresa_id' => 999,
            'status' => StatusAvaliacao::ENCERRADA->value,
            'ano_avaliacao' => 2026,
            'data_inicio_prazo' => '01/06/2026',
            'data_fim_prazo' => '10/06/2026',
        ]);

        $this->assertSame(10, (int) DB::table('avaliacoes')->where('id', $id)->value('empresa_id'));

        // Tenant 20 não enxerga
        $this->assertNull($this->repository->buscarPorIdNoTenant($tenant20, $id));
        $snap = $this->repository->buscarPorIdNoTenant($tenant10, $id);
        $this->assertNotNull($snap);
        $this->assertSame(StatusAvaliacao::ENCERRADA->value, $snap->status);

        // Atualizar no tenant 10 ignora empresa_id forjado
        $this->repository->atualizar($tenant10, $id, [
            'titulo' => 'Avaliação Atualizada',
            'empresa_id' => 20,
        ]);
        $this->assertSame(10, (int) DB::table('avaliacoes')->where('id', $id)->value('empresa_id'));
        $this->assertSame('Avaliação Atualizada', DB::table('avaliacoes')->where('id', $id)->value('titulo'));

        // Reabrir e prorrogar invalida cache e grava histórico no tenant 10
        Cache::put('lista_av_grp_ano_10', 'valor-antigo', 600);
        $res = $this->repository->reabrirEProrrogar(
            $tenant10,
            $id,
            7,
            MotivoProrrogacaoAvaliacao::fromString('Prorrogação necessária para conclusão.'),
            DataPrazoAvaliacao::fromString('30/06/2026'),
        );

        $this->assertSame(StatusAvaliacao::ENCERRADA->value, $res['status_anterior']);
        $this->assertSame(StatusAvaliacao::ABERTA->value, $res['status_novo']);
        $this->assertSame(StatusAvaliacao::ABERTA->value, DB::table('avaliacoes')->where('id', $id)->value('status'));
        $this->assertSame(
            1,
            DB::table('avaliacoes_prorrogacoes')
                ->where('id', $res['prorrogacao_id'])
                ->where('empresa_id', 10)
                ->where('user_id', 7)
                ->count()
        );
        $this->assertNull(Cache::get('lista_av_grp_ano_10'));
    }

    #[Test]
    public function atualizar_e_reabrir_rejeitam_avaliacao_de_outro_tenant(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $id = $this->repository->criar($tenant10, [
            'titulo' => 'Avaliação Privada',
            'status' => StatusAvaliacao::ENCERRADA->value,
        ]);

        try {
            $this->repository->atualizar($tenant20, $id, ['titulo' => 'Hijack']);
            $this->fail('Deveria lançar AvaliacaoNaoEncontradaException.');
        } catch (AvaliacaoNaoEncontradaException) {
            $this->assertSame('Avaliação Privada', DB::table('avaliacoes')->where('id', $id)->value('titulo'));
        }

        $this->expectException(AvaliacaoNaoEncontradaException::class);
        $this->repository->reabrirEProrrogar(
            $tenant20,
            $id,
            99,
            MotivoProrrogacaoAvaliacao::fromString('Tentativa indevida de outro tenant.'),
            DataPrazoAvaliacao::fromString('30/06/2026'),
        );
    }
}
