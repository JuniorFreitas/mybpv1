<?php

namespace Tests\Feature;

use App\Http\Controllers\DossieController;
use App\Models\Arquivo;
use App\Models\FeedbackCurriculo;
use App\Models\User;
use App\Services\Dossie\DossieTipoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DossieAutorizacaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->garantirTabelas();
    }

    public function test_rotas_dossie_exigem_habilidade(): void
    {
        $rotas = [
            'g.historico.dossie.show',
            'g.historico.dossie.store',
            'g.historico.dossie.anexo-show',
            'g.historico.dossie.anexo-download',
            'g.historico.dossie.downloadModelo',
        ];

        foreach ($rotas as $nome) {
            $route = Route::getRoutes()->getByName($nome);
            $this->assertNotNull($route, "Rota {$nome} não encontrada");
            $middlewares = $route->gatherMiddleware();
            $this->assertTrue(
                in_array('can:admissao_historico_aba_dossie', $middlewares, true),
                "Rota {$nome} sem middleware can:admissao_historico_aba_dossie"
            );
        }
    }

    public function test_feedback_da_empresa_bloqueia_cross_tenant(): void
    {
        $this->actingAs($this->usuario(10));
        $this->criarFeedback(99, 20);

        $controller = app(DossieController::class);
        $method = new \ReflectionMethod($controller, 'feedbackDaEmpresa');
        $method->setAccessible(true);

        try {
            $method->invoke($controller, 99, 10);
            $this->fail('Esperava 404 cross-tenant');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_feedback_da_empresa_permite_mesmo_tenant(): void
    {
        $this->actingAs($this->usuario(10));
        $this->criarFeedback(50, 10);

        $controller = app(DossieController::class);
        $method = new \ReflectionMethod($controller, 'feedbackDaEmpresa');
        $method->setAccessible(true);

        $feedback = $method->invoke($controller, 50, 10);
        $this->assertInstanceOf(FeedbackCurriculo::class, $feedback);
        $this->assertSame(10, (int) $feedback->empresa_id);
    }

    public function test_autorizar_arquivo_dossie_bloqueia_arquivo_de_outra_empresa(): void
    {
        $this->actingAs($this->usuario(10));
        $path = 'segredo-outro-tenant.pdf';
        $arquivoId = DB::table('arquivos')->insertGetId([
            'nome' => 'segredo',
            'file' => $path,
            'disco' => Arquivo::DISCO_DOSSIE,
            'extensao' => '.pdf',
            'temporario' => false,
            'quem_enviou' => 999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $feedbackOutro = $this->criarFeedback(77, 20);
        DB::table('dossie')->insert([
            'arquivo_id' => $arquivoId,
            'curriculo_id' => 1,
            'feedback_id' => $feedbackOutro,
            'tipo' => 'DocSelecao',
            'label' => 'DOC',
        ]);

        $controller = new DossieController(app(DossieTipoService::class));
        $method = new \ReflectionMethod($controller, 'autorizarArquivoDossie');
        $method->setAccessible(true);

        try {
            $method->invoke($controller, $path);
            $this->fail('Esperava 404 para anexo cross-tenant');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_autorizar_arquivo_dossie_permite_temporario_do_uploader(): void
    {
        $user = $this->usuario(10);
        $this->actingAs($user);
        $path = 'tmp-meu.pdf';
        DB::table('arquivos')->insert([
            'nome' => 'tmp',
            'file' => $path,
            'disco' => Arquivo::DISCO_DOSSIE,
            'extensao' => '.pdf',
            'temporario' => true,
            'quem_enviou' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $controller = new DossieController(app(DossieTipoService::class));
        $method = new \ReflectionMethod($controller, 'autorizarArquivoDossie');
        $method->setAccessible(true);

        $arquivo = $method->invoke($controller, $path);
        $this->assertSame($path, $arquivo->file);
    }

    private function usuario(int $empresaId): User
    {
        $user = new User([
            'nome' => 'Tester',
            'tipo' => 'ADMINISTRADOR',
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
        ]);
        $user->id = 1000 + $empresaId;

        return $user;
    }

    private function criarFeedback(int $id, int $empresaId): int
    {
        DB::table('feedback_curriculos')->updateOrInsert(
            ['id' => $id],
            [
                'curriculo_id' => $id,
                'empresa_id' => $empresaId,
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]
        );

        return $id;
    }

    private function garantirTabelas(): void
    {
        if (! Schema::hasTable('feedback_curriculos')) {
            Schema::create('feedback_curriculos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('curriculo_id')->nullable();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('arquivos')) {
            Schema::create('arquivos', function (Blueprint $table) {
                $table->id();
                $table->string('nome')->nullable();
                $table->string('file')->nullable();
                $table->string('thumb')->nullable();
                $table->string('disco')->nullable();
                $table->string('extensao')->nullable();
                $table->boolean('temporario')->default(false);
                $table->boolean('imagem')->default(false);
                $table->string('chave')->nullable();
                $table->unsignedBigInteger('quem_enviou')->nullable();
                $table->timestamps();
            });
        } else {
            DB::table('arquivos')->delete();
        }

        if (! Schema::hasTable('dossie')) {
            Schema::create('dossie', function (Blueprint $table) {
                $table->unsignedBigInteger('arquivo_id');
                $table->unsignedBigInteger('curriculo_id');
                $table->unsignedBigInteger('feedback_id');
                $table->string('tipo');
                $table->string('label');
            });
        } else {
            DB::table('dossie')->delete();
        }

        if (Schema::hasTable('feedback_curriculos')) {
            DB::table('feedback_curriculos')->delete();
        }

        if (! Schema::hasTable('dossie_tipos')) {
            Schema::create('dossie_tipos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->nullable();
                $table->string('tipo', 100);
                $table->string('chave', 100);
                $table->string('label', 255);
                $table->string('tipo_modelo', 100)->nullable();
                $table->string('tipo_documento', 100)->nullable();
                $table->boolean('tem_modelo')->default(false);
                $table->boolean('permite_assinatura')->default(false);
                $table->unsignedBigInteger('modelo_arquivo_id')->nullable();
                $table->unsignedInteger('ordem')->default(0);
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        } else {
            DB::table('dossie_tipos')->delete();
        }
    }
}
