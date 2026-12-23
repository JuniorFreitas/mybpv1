<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Exceptions\ResultadoExameNaoEncontradoException;
use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\SaudeOcupacional\EloquentAnexoResultadoExameGateway;
use App\Infrastructure\SaudeOcupacional\EloquentResultadoExameRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentResultadoExameRepositoryAndGatewayTest extends TestCase
{
    private EloquentResultadoExameRepository $repository;

    private EloquentAnexoResultadoExameGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        $this->criarTabelas();

        $this->repository = new EloquentResultadoExameRepository;
        $this->gateway = new EloquentAnexoResultadoExameGateway;
    }

    #[Test]
    public function cria_atualiza_e_isola_resultados_e_atual_por_tenant(): void
    {
        DB::table('exame_funcionarios')->insert([
            'id' => 10,
            'empresa_id' => 10,
            'feedback_id' => 500,
            'exame_tipo_id' => 1,
        ]);
        DB::table('exame_funcionarios')->insert([
            'id' => 11,
            'empresa_id' => 10,
            'feedback_id' => 500,
            'exame_tipo_id' => 2,
        ]);
        DB::table('exame_funcionarios')->insert([
            'id' => 20,
            'empresa_id' => 20,
            'feedback_id' => 500, // mesmo feedback_id em outro tenant (isolamento estrito!)
            'exame_tipo_id' => 1,
        ]);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $this->assertNull($this->repository->buscarEncaminhamentoNoTenant($tenant10, 20));
        $enc20 = $this->repository->buscarEncaminhamentoNoTenant($tenant20, 20);
        $this->assertNotNull($enc20);

        $res20 = $this->repository->criarResultado(
            $tenant20,
            $enc20,
            true,
            ['aprovado' => 'Sim'],
            '10/01/2026',
            '09/01/2027',
            true,
            201,
        );

        $enc10 = $this->repository->buscarEncaminhamentoNoTenant($tenant10, 10);
        $this->assertNotNull($enc10);

        $res10 = $this->repository->criarResultado(
            $tenant10,
            $enc10,
            true,
            ['aprovado' => 'Sim'],
            '15/03/2026',
            '14/03/2027',
            true,
            101,
        );

        // Tenant 20 continua com atual = 1 mesmo tendo feedback_id = 500
        $this->assertTrue((bool) DB::table('examesesmts')->where('id', $res20->id())->value('atual'));
        $this->assertTrue($res10->atual());
        $this->assertSame('15/03/2026', $res10->dataRealizacaoBr());
        $this->assertSame('14/03/2027', $res10->dataVencimentoBr());

        $this->assertSame($res10->id(), $this->repository->encontrarIdResultadoPorExame($tenant10, 10));
        $this->assertNull($this->repository->encontrarIdResultadoPorExame($tenant10, 20));
        $this->assertNull($this->repository->buscarResultadoPorIdNoTenant($tenant10, $res20->id()));

        // Atualiza para não realizado limpa datas
        $atualizado = $this->repository->atualizarResultado(
            $tenant10,
            $res10->id(),
            false,
            ['aprovado' => 'Não'],
            null,
            null,
            false,
            false,
            102,
        );
        $this->assertFalse($atualizado->exameRealizado());
        $this->assertNull($atualizado->dataRealizacaoBr());
        $this->assertNull($atualizado->dataVencimentoBr());

        // Atualiza para realizado com recalculamento null (ex: Demissional)
        $recalculado = $this->repository->atualizarResultado(
            $tenant10,
            $res10->id(),
            true,
            ['aprovado' => 'Sim'],
            '20/04/2026',
            null,
            true,
            true,
            102,
        );
        $this->assertSame('20/04/2026', $recalculado->dataRealizacaoBr());
        $this->assertNull($recalculado->dataVencimentoBr());

        $this->expectException(ResultadoExameNaoEncontradoException::class);
        $this->repository->atualizarResultado($tenant10, $res20->id(), false, null, null, null, false, false, 102);
    }

    #[Test]
    public function gateway_anexa_e_remove_apenas_arquivos_do_tenant(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('aso10.pdf', 'pdf10');
        Storage::disk('public')->put('aso20.pdf', 'pdf20');

        DB::table('users')->insert([
            'id' => 101,
            'nome' => 'User 10',
            'empresa_id' => 10,
        ]);
        DB::table('users')->insert([
            'id' => 201,
            'nome' => 'User 20',
            'empresa_id' => 20,
        ]);
        DB::table('examesesmts')->insert([
            'id' => 88,
            'empresa_id' => 10,
            'exame_funcionario_id' => 10,
            'feedback_id' => 500,
            'exame_realizado' => true,
            'vencido' => false,
            'atual' => true,
            'user_id' => 101,
        ]);
        DB::table('arquivos')->insert([
            'id' => 1,
            'quem_enviou' => 101,
            'nome' => 'temp',
            'disco' => 'public',
            'file' => 'aso10.pdf',
            'imagem' => false,
            'temporario' => true,
            'chave' => 'chave-10',
        ]);
        DB::table('arquivos')->insert([
            'id' => 2,
            'quem_enviou' => 201,
            'nome' => 'temp-20',
            'disco' => 'public',
            'file' => 'aso20.pdf',
            'imagem' => false,
            'temporario' => true,
            'chave' => 'chave-20',
        ]);

        $tenant10 = TenantId::fromInt(10);

        $this->gateway->anexarTemporarios(
            $tenant10,
            88,
            [
                AnexoResultadoExameRef::tryFromArray(['id' => 1, 'chave' => 'chave-10', 'nome' => 'ASO Validado']),
                AnexoResultadoExameRef::tryFromArray(['id' => 2, 'chave' => 'chave-20', 'nome' => 'Roubado']),
            ],
            101,
        );

        $this->assertDatabaseHas('controle_exame_sesmt_anexos', ['examesesmt_id' => 88, 'arquivo_id' => 1]);
        $this->assertDatabaseMissing('controle_exame_sesmt_anexos', ['examesesmt_id' => 88, 'arquivo_id' => 2]);
        $this->assertSame('ASO Validado', DB::table('arquivos')->where('id', 1)->value('nome'));
        $this->assertFalse((bool) DB::table('arquivos')->where('id', 1)->value('temporario'));

        // Remoção seletiva
        $this->gateway->removerAnexosPorIds($tenant10, 88, [1, 2]);
        $this->assertDatabaseMissing('controle_exame_sesmt_anexos', ['examesesmt_id' => 88, 'arquivo_id' => 1]);
        $this->assertDatabaseHas('arquivos', ['id' => 2]); // arquivo de outro tenant preservado

        // Novo anexo temporário para testar removerTodosAnexos
        DB::table('arquivos')->insert([
            'id' => 3,
            'quem_enviou' => 101,
            'nome' => 'segundo',
            'disco' => null,
            'file' => null,
            'imagem' => false,
            'temporario' => true,
            'chave' => 'chave-3',
        ]);
        $this->gateway->anexarTemporarios(
            $tenant10,
            88,
            [AnexoResultadoExameRef::tryFromArray(['id' => 3, 'chave' => 'chave-3'])],
            101,
        );
        $this->assertDatabaseHas('controle_exame_sesmt_anexos', ['examesesmt_id' => 88, 'arquivo_id' => 3]);

        $this->gateway->removerTodosAnexos($tenant10, 88);
        $this->assertDatabaseMissing('controle_exame_sesmt_anexos', ['examesesmt_id' => 88, 'arquivo_id' => 3]);
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('controle_exame_sesmt_anexos');
        Schema::dropIfExists('examesesmts');
        Schema::dropIfExists('exame_funcionarios');
        Schema::dropIfExists('cliente_logotipo');
        Schema::dropIfExists('arquivos');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cliente_logotipo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->string('disco')->nullable();
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->boolean('imagem')->default(false);
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('exame_funcionarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('feedback_id');
            $table->unsignedBigInteger('exame_tipo_id')->nullable();
            $table->timestamps();
        });

        Schema::create('examesesmts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('exame_funcionario_id');
            $table->unsignedBigInteger('feedback_id')->nullable();
            $table->boolean('exame_realizado')->default(false);
            $table->json('resultado')->nullable();
            $table->string('data_realizacao')->nullable();
            $table->string('data_vencimento')->nullable();
            $table->boolean('vencido')->default(false);
            $table->boolean('atual')->default(false);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('controle_exame_sesmt_anexos', function (Blueprint $table) {
            $table->unsignedBigInteger('examesesmt_id');
            $table->unsignedBigInteger('arquivo_id');
        });
    }
}
