<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\PontoEletronico;

use App\Domain\PontoEletronico\ValueObjects\CoordenadasPonto;
use App\Domain\PontoEletronico\ValueObjects\FotoPontoBase64;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\PontoEletronico\EloquentPontoEletronicoRepository;
use App\Infrastructure\PontoEletronico\LaravelFotoPontoStorage;
use App\Models\Arquivo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentPontoEletronicoAndStorageTest extends TestCase
{
    private const PNG_1X1_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private EloquentPontoEletronicoRepository $repository;

    private LaravelFotoPontoStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Storage::fake(Arquivo::DISCO_PONTO_ELETRONICO);
        $this->criarTabelas();

        $this->repository = new EloquentPontoEletronicoRepository;
        $this->storage = new LaravelFotoPontoStorage;
    }

    #[Test]
    public function storage_salva_mede_tamanho_e_exclui_foto(): void
    {
        $foto = FotoPontoBase64::fromDataUri(self::PNG_1X1_DATA_URI);
        $nome = $this->storage->salvar($foto);

        Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->assertExists($nome);
        $this->assertGreaterThan(0, $this->storage->tamanhoBytes($nome));

        $this->storage->excluir($nome);
        Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->assertMissing($nome);
    }

    #[Test]
    public function registra_entrada_saida_e_isola_buscar_periodo_autorizado_sem_sessao(): void
    {
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);
        $coordenadas = CoordenadasPonto::fromRaw('-23.55', '-46.63');
        $config = [
            'tipo_frequencia' => 'normal',
            'tempo_limite_falta' => 60,
            'tempo_limite_saida' => 30,
            'limite_tolerancia' => 10,
        ];

        $entrada = $this->repository->registrarBatida(
            $tenant10,
            101,
            5,
            1,
            480,
            $config,
            'entrada.png',
            'png',
            68,
            $coordenadas,
            '2026-12-18',
            '2026-12-18 08:00:00',
        );
        $this->assertSame('entrada', $entrada->tipoBatida());

        $saida = $this->repository->registrarBatida(
            $tenant10,
            101,
            5,
            1,
            480,
            $config,
            'saida.png',
            'png',
            68,
            $coordenadas,
            '2026-12-18',
            '2026-12-18 12:00:00',
        );
        $this->assertSame('saida', $saida->tipoBatida());
        $this->assertSame($entrada->pontoId(), $saida->pontoId());
        $this->assertSame($entrada->periodoId(), $saida->periodoId());
        $this->assertSame(240, (int) DB::table('periodo_ponto_eletronicos')->where('id', $entrada->periodoId())->value('minutos'));

        // Autorizado somente para (tenant 10, funcionario 101, pontoId, periodoId)
        $autorizado = $this->repository->buscarPeriodoAutorizado($tenant10, 101, $entrada->pontoId(), $entrada->periodoId());
        $this->assertNotNull($autorizado);

        // Bloqueado para outro tenant, outro funcionário e período inexistente
        $this->assertNull($this->repository->buscarPeriodoAutorizado($tenant20, 101, $entrada->pontoId(), $entrada->periodoId()));
        $this->assertNull($this->repository->buscarPeriodoAutorizado($tenant10, 999, $entrada->pontoId(), $entrada->periodoId()));
        $this->assertNull($this->repository->buscarPeriodoAutorizado($tenant10, 101, $entrada->pontoId(), 8888));
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('periodo_ponto_eletronicos');
        Schema::dropIfExists('ponto_eletronicos');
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
            $table->string('layout')->nullable();
            $table->unsignedBigInteger('bytes')->nullable();
            $table->boolean('imagem')->default(false);
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ponto_eletronicos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('funcionario_id');
            $table->unsignedBigInteger('jornada_id')->nullable();
            $table->unsignedBigInteger('ocorrencia_id')->default(0);
            $table->integer('duracao')->default(0);
            $table->integer('duracao_normal')->nullable();
            $table->integer('duracao_extra')->nullable();
            $table->integer('duracao_noturna')->nullable();
            $table->string('tipo_frequencia')->default('');
            $table->integer('tempo_limite_falta')->default(0);
            $table->integer('tempo_limite_saida')->default(0);
            $table->integer('limite_tolerancia')->default(0);
            $table->string('justificativa')->nullable();
            $table->boolean('verificado')->default(false);
            $table->timestamps();
        });

        Schema::create('periodo_ponto_eletronicos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ponto_id');
            $table->string('autenticacao_entrada')->nullable();
            $table->string('entrada')->nullable();
            $table->boolean('facial_entrada')->default(false);
            $table->unsignedBigInteger('arquivo_id_entrada')->nullable();
            $table->float('lat_entrada')->nullable();
            $table->float('long_entrada')->nullable();
            $table->string('autenticacao_saida')->nullable();
            $table->string('saida')->nullable();
            $table->boolean('facial_saida')->default(false);
            $table->unsignedBigInteger('arquivo_id_saida')->nullable();
            $table->float('lat_saida')->nullable();
            $table->float('long_saida')->nullable();
            $table->integer('minutos')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
