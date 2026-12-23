<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Anexo;

use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Anexo\EloquentAnexoAcessoRepository;
use App\Models\Arquivo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAnexoAcessoRepositoryTest extends TestCase
{
    private EloquentAnexoAcessoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Auth::logout();
        $this->criarTabelas();
        $this->repository = new EloquentAnexoAcessoRepository;

        DB::table('users')->insert([
            ['id' => 101, 'empresa_id' => 10],
            ['id' => 201, 'empresa_id' => 20],
        ]);
    }

    #[Test]
    public function valida_por_quem_enviou_e_thumb_sem_depender_de_sessao_http(): void
    {
        $this->inserirArquivo(1, 101, Arquivo::DISCO_OCORRENCIA, 'ocorrencia_10.pdf', 'thumb_10.jpg');
        $this->inserirArquivo(2, 201, Arquivo::DISCO_OCORRENCIA, 'ocorrencia_20.pdf', null);

        $disco = DiscoAnexo::fromString(Arquivo::DISCO_OCORRENCIA);
        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $this->assertTrue($this->repository->arquivoPertenceAoTenant(NomeArquivoSeguro::fromString('ocorrencia_10.pdf'), $disco, $tenant10));
        $this->assertTrue($this->repository->arquivoPertenceAoTenant(NomeArquivoSeguro::fromString('thumb_10.jpg'), $disco, $tenant10));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(NomeArquivoSeguro::fromString('ocorrencia_10.pdf'), $disco, $tenant20));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(NomeArquivoSeguro::fromString('ocorrencia_20.pdf'), $disco, $tenant10));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(NomeArquivoSeguro::fromString('inexistente.pdf'), $disco, $tenant10));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('ocorrencia_10.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_CLOUD),
            $tenant10
        ));
    }

    #[Test]
    public function aceita_fallback_legado_de_disco_cloud_para_treinamento(): void
    {
        $this->inserirArquivo(10, 101, Arquivo::DISCO_CLOUD, 'certificado_fat.pdf', null);

        $this->assertTrue($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('certificado_fat.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_TREINAMENTO),
            TenantId::fromInt(10),
        ));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('certificado_fat.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_TREINAMENTO),
            TenantId::fromInt(20),
        ));
    }

    #[Test]
    public function valida_pivot_de_afastamento_e_documento_assinatura_quando_quem_enviou_e_nulo(): void
    {
        $this->inserirArquivo(20, null, Arquivo::DISCO_AFASTAMENTO, 'afast_sem_dono.pdf', null);
        $this->inserirArquivo(21, null, Arquivo::DISCO_AFASTAMENTO, 'afast_deletado.pdf', null);
        $this->inserirArquivo(22, null, Arquivo::DISCO_DOCUMENTO_ASSINATURA, 'contrato_assinado.pdf', null);
        $this->inserirArquivo(23, null, Arquivo::DISCO_MOVIMENTACAO, 'mov_sem_dono.pdf', null);

        DB::table('feedback_curriculos')->insert([
            ['id' => 1, 'empresa_id' => 10, 'deleted_at' => null],
            ['id' => 2, 'empresa_id' => 10, 'deleted_at' => now()->toDateTimeString()],
        ]);
        DB::table('afastamentos')->insert([
            ['id' => 10, 'feedback_id' => 1],
            ['id' => 11, 'feedback_id' => 2],
        ]);
        DB::table('afastamento_anexos')->insert([
            ['afastamento_id' => 10, 'arquivo_id' => 20],
            ['afastamento_id' => 11, 'arquivo_id' => 21],
        ]);
        DB::table('documentos_para_assinatura')->insert([
            ['id' => 50, 'empresa_id' => 10, 'arquivo_id' => 999, 'arquivo_assinado_id' => 22],
        ]);

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $this->assertTrue($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('afast_sem_dono.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_AFASTAMENTO),
            $tenant10
        ));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('afast_sem_dono.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_AFASTAMENTO),
            $tenant20
        ));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('afast_deletado.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_AFASTAMENTO),
            $tenant10
        ));
        $this->assertTrue($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('contrato_assinado.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_DOCUMENTO_ASSINATURA),
            $tenant10
        ));
        $this->assertFalse($this->repository->arquivoPertenceAoTenant(
            NomeArquivoSeguro::fromString('mov_sem_dono.pdf'),
            DiscoAnexo::fromString(Arquivo::DISCO_MOVIMENTACAO),
            $tenant10
        ));
    }

    private function inserirArquivo(int $id, ?int $quemEnviou, string $disco, string $file, ?string $thumb): void
    {
        DB::table('arquivos')->insert([
            'id' => $id,
            'quem_enviou' => $quemEnviou,
            'nome' => 'Doc',
            'extensao' => '.pdf',
            'file' => $file,
            'thumb' => $thumb,
            'temporario' => false,
            'disco' => $disco,
        ]);
    }

    private function criarTabelas(): void
    {
        foreach ([
            'documentos_para_assinatura',
            'afastamento_anexos',
            'afastamentos',
            'feedback_curriculos',
            'arquivos',
            'users',
        ] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('arquivos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->boolean('temporario')->default(false);
            $table->string('disco')->nullable();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('afastamentos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('feedback_id');
        });

        Schema::create('afastamento_anexos', function (Blueprint $table): void {
            $table->unsignedBigInteger('afastamento_id');
            $table->unsignedBigInteger('arquivo_id');
        });

        Schema::create('documentos_para_assinatura', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('arquivo_id')->nullable();
            $table->unsignedBigInteger('arquivo_assinado_id')->nullable();
        });
    }
}
