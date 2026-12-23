<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Afastamento;

use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Afastamento\EloquentAfastamentoAnexoGateway;
use App\Models\Arquivo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAfastamentoAnexoGatewayTest extends TestCase
{
    private EloquentAfastamentoAnexoGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Storage::fake(Arquivo::DISCO_AFASTAMENTO);

        $this->criarTabelas();
        $this->gateway = new EloquentAfastamentoAnexoGateway;
    }

    #[Test]
    public function anexa_temporario_do_proprio_tenant_e_bloqueia_cross_tenant(): void
    {
        $this->seedBase();

        $arquivo10 = $this->criarArquivo(10, 101, 'atestado_10.pdf', true, 'chave-10');
        $arquivo20 = $this->criarArquivo(20, 201, 'atestado_20.pdf', true, 'chave-20');

        // Tenant 10 não consegue anexar arquivo do Tenant 20
        $this->assertFalse($this->gateway->anexarTemporario(
            1,
            new AnexoTemporarioRef($arquivo20, 'chave-20'),
            TenantId::fromInt(10),
            101,
        ));

        // Tenant 20 não consegue anexar no afastamento do Tenant 10
        $this->assertFalse($this->gateway->anexarTemporario(
            1,
            new AnexoTemporarioRef($arquivo20, 'chave-20'),
            TenantId::fromInt(20),
            201,
        ));

        // Tenant 10 anexa o seu próprio arquivo
        $this->assertTrue($this->gateway->anexarTemporario(
            1,
            new AnexoTemporarioRef($arquivo10, 'chave-10'),
            TenantId::fromInt(10),
            101,
        ));

        $row = DB::table('arquivos')->where('id', $arquivo10)->first();
        $this->assertSame(0, (int) $row->temporario);
        $this->assertSame('', (string) $row->chave);
        $this->assertTrue(
            DB::table('afastamento_anexos')
                ->where('afastamento_id', 1)
                ->where('arquivo_id', $arquivo10)
                ->exists()
        );
    }

    #[Test]
    public function verifica_acesso_por_tenant_em_arquivos_vinculados_temporarios_e_path_traversal(): void
    {
        $this->seedBase();

        $vinculado10 = $this->criarArquivo(10, 101, 'doc_10.pdf', false, '');
        DB::table('afastamento_anexos')->insert(['afastamento_id' => 1, 'arquivo_id' => $vinculado10]);

        $temp20 = $this->criarArquivo(20, 201, 'temp_20.pdf', true, 'ch-20');

        $tenant10 = TenantId::fromInt(10);
        $tenant20 = TenantId::fromInt(20);

        $this->assertTrue($this->gateway->arquivoPertenceAoTenant('doc_10.pdf', $tenant10));
        $this->assertFalse($this->gateway->arquivoPertenceAoTenant('doc_10.pdf', $tenant20));

        $this->assertTrue($this->gateway->arquivoPertenceAoTenant('temp_20.pdf', $tenant20));
        $this->assertFalse($this->gateway->arquivoPertenceAoTenant('temp_20.pdf', $tenant10));

        $this->assertFalse($this->gateway->arquivoPertenceAoTenant('../doc_10.pdf', $tenant10));
        $this->assertFalse($this->gateway->arquivoPertenceAoTenant('', $tenant10));
        $this->assertFalse($this->gateway->arquivoPertenceAoTenant('inexistente.pdf', $tenant10));
    }

    #[Test]
    public function exclui_anexo_apenas_do_proprio_tenant(): void
    {
        $this->seedBase();

        $arquivo10 = $this->criarArquivo(10, 101, 'excluir_10.pdf', true, 'ch-10');
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->put('excluir_10.pdf', 'conteudo');

        // Tenant 20 tenta excluir anexo do Tenant 10 -> negado, arquivo intacto
        $this->assertFalse($this->gateway->excluirAnexoDoTenant($arquivo10, TenantId::fromInt(20), 201));
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->assertExists('excluir_10.pdf');
        $this->assertNotNull(DB::table('arquivos')->where('id', $arquivo10)->first());

        // Outro usuário do mesmo tenant tentando excluir temporário de outro colega -> negado
        $this->assertFalse($this->gateway->excluirAnexoDoTenant($arquivo10, TenantId::fromInt(10), 102));
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->assertExists('excluir_10.pdf');

        // Próprio usuário do Tenant 10 exclui com sucesso
        $this->assertTrue($this->gateway->excluirAnexoDoTenant($arquivo10, TenantId::fromInt(10), 101));
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->assertMissing('excluir_10.pdf');
        $this->assertNull(DB::table('arquivos')->where('id', $arquivo10)->first());
        $this->assertFalse($this->gateway->excluirAnexoDoTenant(0, TenantId::fromInt(10), 101));
    }

    private function seedBase(): void
    {
        DB::table('users')->insert([
            ['id' => 101, 'empresa_id' => 10],
            ['id' => 102, 'empresa_id' => 10],
            ['id' => 201, 'empresa_id' => 20],
        ]);

        DB::table('feedback_curriculos')->insert([
            ['id' => 1, 'curriculo_id' => 1, 'empresa_id' => 10, 'deleted_at' => null],
            ['id' => 2, 'curriculo_id' => 2, 'empresa_id' => 20, 'deleted_at' => null],
        ]);

        DB::table('afastamentos')->insert([
            [
                'id' => 1,
                'feedback_id' => 1,
                'cadastrado_id' => 101,
                'motivo' => 'Férias',
                'data_inicio' => '2026-01-01',
                'data_fim' => '2026-01-10',
            ],
        ]);
    }

    private function criarArquivo(int $id, int $quemEnviou, string $file, bool $temporario, string $chave): int
    {
        DB::table('arquivos')->insert([
            'id' => $id,
            'quem_enviou' => $quemEnviou,
            'nome' => 'Atestado',
            'imagem' => false,
            'extensao' => '.pdf',
            'file' => $file,
            'thumb' => null,
            'bytes' => 128,
            'temporario' => $temporario,
            'chave' => $chave,
            'disco' => Arquivo::DISCO_AFASTAMENTO,
        ]);

        return $id;
    }

    private function criarTabelas(): void
    {
        foreach (['cliente_logotipo', 'afastamento_anexos', 'arquivos', 'afastamentos', 'feedback_curriculos', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('cliente_logotipo', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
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
