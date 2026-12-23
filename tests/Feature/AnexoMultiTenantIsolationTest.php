<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\CihController;
use App\Http\Controllers\ControleExameController;
use App\Http\Controllers\DocumentosLegaisContratoController;
use App\Http\Controllers\DocumentosLegaisEmpresaController;
use App\Http\Controllers\DossieTipoController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\ItensCloudController;
use App\Http\Controllers\MedidasAdministrativasController;
use App\Http\Controllers\OcorrenciaController;
use App\Http\Controllers\PlanejamentoMovimentacaoController;
use App\Http\Controllers\RequisicaoVagaController;
use App\Models\Arquivo;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnexoMultiTenantIsolationTest extends TestCase
{
    private const TENANT_A = 10;

    private const TENANT_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Gate::define('cadastro_dossie_tipos', fn () => true);

        $this->criarTabelas();

        DB::table('users')->insert([
            ['id' => 1010, 'empresa_id' => self::TENANT_A],
            ['id' => 1020, 'empresa_id' => self::TENANT_B],
        ]);
    }

    /**
     * @return array<string, array{0: class-string, 1: string, 2: string, 3: string, 4: string}>
     */
    public static function controllersPrivadosProvider(): array
    {
        return [
            'ocorrencia' => [OcorrenciaController::class, Arquivo::DISCO_OCORRENCIA, 'anexoShow', 'download', 'anexoDelete'],
            'movimentacao' => [PlanejamentoMovimentacaoController::class, Arquivo::DISCO_MOVIMENTACAO, 'anexoShow', 'download', 'anexoDelete'],
            'medidas' => [MedidasAdministrativasController::class, Arquivo::DISCO_MEDIDAS, 'anexoShow', 'download', 'anexoDelete'],
            'requisicao_vaga' => [RequisicaoVagaController::class, Arquivo::DISCO_REQUISICAO_VAGA, 'anexoShow', 'download', 'anexoDelete'],
            'controle_exame' => [ControleExameController::class, Arquivo::DISCO_CONTROLE_EXAMES_RESULTADO, 'anexoShow', 'download', 'anexoDelete'],
            'cih' => [CihController::class, Arquivo::DISCO_CIH, 'anexoShow', 'download', 'anexoDelete'],
            'fornecedor' => [FornecedorController::class, Arquivo::DISCO_FORNECEDOR, 'anexoShow', 'download', 'anexoDelete'],
            'fornecedor_servico' => [FornecedorController::class, Arquivo::DISCO_SERVICO_FORNECEDOR, 'anexoServicoShow', 'downloadServico', 'anexoServicoDelete'],
            'doc_empresa_logo' => [DocumentosLegaisEmpresaController::class, Arquivo::DISCO_DOCUMENTO_EMPRESA, 'logoShow', 'logoDownload', 'logoDelete'],
            'doc_contrato_logo' => [DocumentosLegaisContratoController::class, Arquivo::DISCO_DOCUMENTO_CONTRATO, 'logoShow', 'logoDownload', 'logoDelete'],
            'dossie_tipo' => [DossieTipoController::class, Arquivo::DISCO_DOSSIE, 'anexoShow', 'anexoDownload', 'anexoDelete'],
            'itens_cloud' => [ItensCloudController::class, Arquivo::DISCO_CLOUD, 'anexoShow', 'download', 'anexoDelete'],
        ];
    }

    #[Test]
    #[DataProvider('controllersPrivadosProvider')]
    public function bloqueia_leitura_download_e_exclusao_cross_tenant_e_permite_ao_proprio_tenant(
        string $controllerClass,
        string $disco,
        string $metodoShow,
        string $metodoDownload,
        string $metodoDelete,
    ): void {
        Storage::fake($disco);
        $nomeArquivo = 'arquivo_tenant_a.pdf';
        Storage::disk($disco)->put($nomeArquivo, 'conteudo-tenant-a');

        DB::table('arquivos')->insert([
            'id' => 500,
            'quem_enviou' => 1010,
            'nome' => 'Documento A',
            'imagem' => false,
            'extensao' => '.pdf',
            'file' => $nomeArquivo,
            'thumb' => null,
            'bytes' => 17,
            'temporario' => true,
            'chave' => 'ch-500',
            'disco' => $disco,
        ]);

        $controller = app($controllerClass);

        // Sem autenticação -> bloqueado (404 pelo guard de anexo ou 403 pelo authorize do controller)
        Auth::logout();
        $this->assertBloqueadoSemAuth(fn () => $this->invocar($controller, $metodoShow, $nomeArquivo));

        // Tenant B -> 404 em show, download e delete; arquivo permanece intacto
        $this->actingAs($this->usuario(self::TENANT_B, 1020));
        $this->assertAbort404(fn () => $this->invocar($controller, $metodoShow, $nomeArquivo));
        $this->assertAbort404(fn () => $this->invocar($controller, $metodoDownload, $nomeArquivo));
        $this->assertAbort404(fn () => $this->invocar($controller, $metodoDelete, $nomeArquivo));
        Storage::disk($disco)->assertExists($nomeArquivo);

        // Path traversal pelo próprio Tenant A -> 404
        $this->actingAs($this->usuario(self::TENANT_A, 1010));
        $this->assertAbort404(fn () => $this->invocar($controller, $metodoShow, '../'.$nomeArquivo));

        // Tenant A acessa, baixa e exclui temporário com sucesso
        $respShow = $this->invocar($controller, $metodoShow, $nomeArquivo);
        $this->assertSame(200, $respShow->getStatusCode());

        $respDownload = $this->invocar($controller, $metodoDownload, $nomeArquivo);
        $this->assertSame(200, $respDownload->getStatusCode());

        $respDelete = $this->invocar($controller, $metodoDelete, $nomeArquivo);
        $this->assertTrue($respDelete === true);
        Storage::disk($disco)->assertMissing($nomeArquivo);
    }

    private function invocar(object $controller, string $metodo, string $arquivo): mixed
    {
        $ref = new \ReflectionMethod($controller, $metodo);
        if ($ref->getNumberOfParameters() === 1) {
            return $controller->{$metodo}($arquivo);
        }

        return $controller->{$metodo}(Request::create('/'), $arquivo);
    }

    private function assertAbort404(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Esperava HttpException 404.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    private function assertBloqueadoSemAuth(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Esperava bloqueio (404 ou AuthorizationException) sem autenticação.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function usuario(int $empresaId, int $id): User
    {
        $user = new User([
            'nome' => 'Tester',
            'tipo' => 'ADMINISTRADOR',
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
        ]);
        $user->id = $id;

        return $user;
    }

    private function criarTabelas(): void
    {
        foreach (['cliente_logotipo', 'arquivos', 'users'] as $tabela) {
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

        Schema::create('cliente_logotipo', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });
    }
}
