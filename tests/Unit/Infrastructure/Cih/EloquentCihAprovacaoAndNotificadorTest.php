<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cih;

use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\Enums\EtapaAprovacaoCih;
use App\Domain\Cih\Exceptions\CihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Cih\EloquentCihAprovacaoRepository;
use App\Infrastructure\Cih\LaravelNotificadorAprovacaoCih;
use App\Jobs\Admissao\Apontamento\Cih\JobCihAprovarReprovar;
use App\Models\Cih;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentCihAprovacaoAndNotificadorTest extends TestCase
{
    private EloquentCihAprovacaoRepository $repository;

    private LaravelNotificadorAprovacaoCih $notificador;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();

        $this->criarTabelas();
        $this->repository = new EloquentCihAprovacaoRepository;
        $this->notificador = new LaravelNotificadorAprovacaoCih;
    }

    #[Test]
    public function registra_aprovacao_gestor_e_rh_e_isola_tenant_e_soft_delete(): void
    {
        DB::table('cihs')->insert([
            'id' => 1,
            'empresa_id' => 10,
            'gestor_id' => 101,
            'user_lancamento_id' => 100,
            'tag_id' => 0,
            'outra_tag' => 'Tag Avulsa',
            'area_id' => 0,
            'outra_area' => 'Área Avulsa',
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aberto',
            'deleted_at' => null,
        ]);
        DB::table('cihs')->insert([
            'id' => 2,
            'empresa_id' => 20,
            'gestor_id' => 201,
            'user_lancamento_id' => 200,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aberto',
            'deleted_at' => null,
        ]);
        DB::table('cihs')->insert([
            'id' => 3,
            'empresa_id' => 10,
            'gestor_id' => 101,
            'user_lancamento_id' => 100,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aberto',
            'deleted_at' => now()->toDateTimeString(),
        ]);

        $tenant10 = TenantId::fromInt(10);

        $resGestor = $this->repository->registrarAprovacao(
            $tenant10,
            1,
            101,
            DecisaoAprovacaoCih::fromRaw('aprovado', 'Tudo certo', null, null),
            '2026-12-18 10:15:00'
        );
        $this->assertSame(EtapaAprovacaoCih::GESTOR, $resGestor->etapa());
        $this->assertSame('aprovado', DB::table('cihs')->where('id', 1)->value('status'));
        $this->assertSame(101, (int) DB::table('cihs')->where('id', 1)->value('user_aprovacao_id'));

        $resRh = $this->repository->registrarAprovacao(
            $tenant10,
            1,
            102,
            DecisaoAprovacaoCih::fromRaw(null, null, 'reprovado', 'Faltou documento'),
            '2026-12-18 11:30:00'
        );
        $this->assertSame(EtapaAprovacaoCih::RH, $resRh->etapa());
        $this->assertSame('reprovado', DB::table('cihs')->where('id', 1)->value('resposta_rh'));
        $this->assertSame(102, (int) DB::table('cihs')->where('id', 1)->value('user_rh_id'));

        try {
            $this->repository->registrarAprovacao(
                $tenant10,
                2,
                101,
                DecisaoAprovacaoCih::fromRaw('aprovado', null, null, null),
                '2026-12-18 10:15:00'
            );
            $this->fail('Esperava CihNaoEncontradoException para CIH de outro tenant.');
        } catch (CihNaoEncontradoException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(CihNaoEncontradoException::class);
        $this->repository->registrarAprovacao(
            $tenant10,
            3,
            101,
            DecisaoAprovacaoCih::fromRaw('aprovado', null, null, null),
            '2026-12-18 10:15:00'
        );
    }

    #[Test]
    public function notificador_monta_payload_para_centro_custo_e_area_sem_npe(): void
    {
        DB::table('clientes')->insert([
            'id' => 10,
            'razao_social' => 'Empresa Dez LTDA',
            'apelido' => 'empresa-dez',
        ]);
        DB::table('users')->insert([
            ['id' => 100, 'nome' => 'Lancador', 'login' => 'lancador@dez.test', 'empresa_id' => 10],
            ['id' => 101, 'nome' => 'Gestor', 'login' => 'gestor@dez.test', 'empresa_id' => 10],
            ['id' => 102, 'nome' => 'Analista RH', 'login' => 'rh@dez.test', 'empresa_id' => 10],
        ]);
        DB::table('cih_tags')->insert([
            ['id' => 5, 'empresa_id' => 10, 'label' => 'Hora Extra', 'ativo' => true, 'anexo_obrigatorio' => false],
        ]);
        DB::table('centro_custos')->insert([
            ['id' => 8, 'empresa_id' => 10, 'label' => 'CC Operações'],
        ]);
        DB::table('area_etiquetas')->insert([
            ['id' => 9, 'empresa_id' => 10, 'label' => 'Área Logística', 'ativo' => true],
        ]);
        DB::table('cihs')->insert([
            'id' => 50,
            'empresa_id' => 10,
            'tag_id' => 5,
            'area_id' => 9,
            'centro_custo_id' => 8,
            'gestor_id' => 101,
            'user_lancamento_id' => 100,
            'user_aprovacao_id' => 101,
            'user_rh_id' => 102,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aprovado',
            'resposta_rh' => 'reprovado',
        ]);
        DB::table('cihs')->insert([
            'id' => 51,
            'empresa_id' => 10,
            'tag_id' => 0,
            'outra_tag' => 'Tag Customizada',
            'area_id' => 0,
            'outra_area' => 'Área Customizada',
            'centro_custo_id' => null,
            'gestor_id' => null,
            'user_lancamento_id' => 9999,
            'user_aprovacao_id' => 9999,
            'data_lancamento' => '2026-12-18 09:00:00',
            'acao' => 'inclusao',
            'status' => 'aprovado',
        ]);

        $tenant10 = TenantId::fromInt(10);

        $this->notificador->notificar(
            new AprovacaoCihResultado(50, $tenant10, EtapaAprovacaoCih::GESTOR, 'aprovado', 101, '2026-12-18 10:00:00'),
            Cih::CONFIG_CENTRO_DE_CUSTO
        );

        Queue::assertPushed(JobCihAprovarReprovar::class, function (JobCihAprovarReprovar $job): bool {
            return $job->mail['empresa_id'] === 10
                && $job->mail['nome_de'] === 'Gestor'
                && $job->mail['nome_para'] === 'Lancador'
                && $job->mail['tipo'] === 'Hora Extra'
                && $job->mail['status'] === 'Aprovado'
                && ($job->mail['centro_de_custo'] ?? null) === 'CC Operações';
        });

        Queue::fake();

        $this->notificador->notificar(
            new AprovacaoCihResultado(50, $tenant10, EtapaAprovacaoCih::RH, 'reprovado', 102, '2026-12-18 11:00:00'),
            Cih::CONFI_AREA
        );

        Queue::assertPushed(JobCihAprovarReprovar::class, function (JobCihAprovarReprovar $job): bool {
            return $job->mail['nome_de'] === 'Analista RH'
                && $job->mail['status'] === 'Reprovado'
                && ($job->mail['area'] ?? null) === 'Área Logística';
        });

        Queue::fake();

        // Relações nulas (usuário excluído / avulso) não devem lançar exceção
        $this->notificador->notificar(
            new AprovacaoCihResultado(51, $tenant10, EtapaAprovacaoCih::GESTOR, 'aprovado', 9999, '2026-12-18 12:00:00'),
            Cih::CONFI_AREA
        );

        Queue::assertPushed(JobCihAprovarReprovar::class, function (JobCihAprovarReprovar $job): bool {
            return $job->mail['tipo'] === 'Tag Customizada'
                && ($job->mail['area'] ?? null) === 'Área Customizada'
                && $job->mail['nome_de'] === '';
        });

        Queue::fake();

        // Registro inexistente retorna silenciosamente sem despachar
        $this->notificador->notificar(
            new AprovacaoCihResultado(999, $tenant10, EtapaAprovacaoCih::GESTOR, 'aprovado', 101, '2026-12-18 12:00:00'),
            Cih::CONFI_AREA
        );
        Queue::assertNothingPushed();
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('cihs');
        Schema::dropIfExists('area_etiquetas');
        Schema::dropIfExists('centro_custos');
        Schema::dropIfExists('cih_tags');
        Schema::dropIfExists('users');
        Schema::dropIfExists('clientes');

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('razao_social')->nullable();
            $table->string('apelido')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cih_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->boolean('ativo')->default(true);
            $table->boolean('anexo_obrigatorio')->default(false);
            $table->timestamps();
        });

        Schema::create('centro_custos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
        });

        Schema::create('area_etiquetas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('label');
            $table->boolean('ativo')->default(true);
        });

        Schema::create('cihs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('tag_id')->nullable();
            $table->unsignedBigInteger('gestor_id')->nullable();
            $table->string('outra_tag')->nullable();
            $table->unsignedBigInteger('user_lancamento_id')->nullable();
            $table->unsignedBigInteger('area_id')->nullable();
            $table->string('outra_area')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->string('data_lancamento')->nullable();
            $table->string('acao')->nullable();
            $table->unsignedBigInteger('user_aprovacao_id')->nullable();
            $table->string('obs_aprovacao')->nullable();
            $table->string('data_aprovacao')->nullable();
            $table->string('status')->nullable();
            $table->unsignedBigInteger('user_rh_id')->nullable();
            $table->string('resposta_rh')->nullable();
            $table->string('obs_rh')->nullable();
            $table->string('data_aprovacao_rh')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
