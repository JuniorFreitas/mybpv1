<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Middleware\CarregaHabilidades;
use App\Http\Middleware\CheckPasswordReset;
use App\Models\Afastamento;
use App\Models\Arquivo;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class AfastamentoMultiTenantRegressionTest extends TestCase
{
    private const TENANT_A = 10;

    private const TENANT_B = 20;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Storage::fake(Arquivo::DISCO_AFASTAMENTO);

        $this->withoutMiddleware([
            CarregaHabilidades::class,
            CheckPasswordReset::class,
        ]);

        $this->criarTabelas();
        Gate::define('admissao_historico_aba_afastamento', fn () => true);

        DB::table('users')->insert([
            ['id' => 1010, 'empresa_id' => self::TENANT_A],
            ['id' => 1020, 'empresa_id' => self::TENANT_B],
        ]);
    }

    #[Test]
    public function show_retorna_afastamentos_com_hoje_para_o_tenant_e_bloqueia_outro_tenant_e_guest(): void
    {
        $feedbackA = $this->criarFeedback(1, self::TENANT_A);
        $this->criarAfastamento($feedbackA, 'Férias', '2026-01-10', '2026-01-20', 1010);

        $this->getJson("/g/historico/afastamento-historico/{$feedbackA}")
            ->assertUnauthorized();

        $this->actingAs($this->usuario(self::TENANT_B))
            ->getJson("/g/historico/afastamento-historico/{$feedbackA}")
            ->assertStatus(404);

        $resp = $this->actingAs($this->usuario(self::TENANT_A))
            ->getJson("/g/historico/afastamento-historico/{$feedbackA}")
            ->assertOk();

        $resp->assertJsonPath('id', $feedbackA);
        $resp->assertJsonPath('afastamentos.0.motivo', 'Férias');
        $resp->assertJsonPath('afastamentos.0.periodo', '10/01/2026 até 20/01/2026');
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', (string) $resp->json('hoje'));
    }

    #[Test]
    public function store_cria_e_anexa_apenas_do_mesmo_tenant_rejeitando_periodo_invalido(): void
    {
        $feedbackA = $this->criarFeedback(1, self::TENANT_A);
        $feedbackB = $this->criarFeedback(2, self::TENANT_B);

        $arquivoA = $this->criarArquivo(11, 1010, 'anexo_a.pdf', true, 'ch-a');
        $arquivoB = $this->criarArquivo(22, 1020, 'anexo_b.pdf', true, 'ch-b');

        // Tentativa de cadastrar referenciando feedback_id de outro tenant -> 400 na validação do request
        $this->actingAs($this->usuario(self::TENANT_A))
            ->postJson("/g/historico/afastamento-historico/{$feedbackA}", [
                'afastamento' => [[
                    'novo' => true,
                    'feedback_id' => $feedbackB,
                    'motivo' => 'Invasão',
                    'periodo' => '01/03/2026 até 05/03/2026',
                ]],
            ])
            ->assertStatus(400);

        // Data inexistente (31/02/2026) -> 400
        $this->actingAs($this->usuario(self::TENANT_A))
            ->postJson("/g/historico/afastamento-historico/{$feedbackA}", [
                'afastamento' => [[
                    'novo' => true,
                    'motivo' => 'Licença',
                    'periodo' => '31/02/2026 até 05/03/2026',
                ]],
            ])
            ->assertStatus(400);

        // Cadastro válido no Tenant A tentando referenciar também um anexo do Tenant B:
        // o anexo do Tenant A é vinculado e o do Tenant B é ignorado com segurança.
        $this->actingAs($this->usuario(self::TENANT_A))
            ->postJson("/g/historico/afastamento-historico/{$feedbackA}", [
                'afastamento' => [
                    [
                        'motivo' => 'Sem flag novo deve ser ignorado',
                        'periodo' => '01/03/2026 até 05/03/2026',
                    ],
                    [
                        'novo' => true,
                        'motivo' => 'Licença médica',
                        'observacao' => 'Com anexo',
                        'periodo' => '01/03/2026 até 05/03/2026',
                        'anexos' => [
                            ['id' => $arquivoA, 'chave' => 'ch-a'],
                            ['id' => $arquivoB, 'chave' => 'ch-b'],
                        ],
                    ],
                ],
            ])
            ->assertOk();

        $criado = Afastamento::where('feedback_id', $feedbackA)->firstOrFail();
        $this->assertSame('Licença médica', $criado->motivo);
        $this->assertSame([$arquivoA], $criado->Anexos()->pluck('arquivos.id')->all());
        $this->assertSame(1, (int) DB::table('arquivos')->where('id', $arquivoB)->value('temporario'));
    }

    #[Test]
    public function update_rejeita_data_inicial_maior_que_data_final(): void
    {
        $feedbackA = $this->criarFeedback(1, self::TENANT_A);
        $afastamentoA = $this->criarAfastamento($feedbackA, 'Férias', '2026-01-10', '2026-01-20', 1010);

        $this->actingAs($this->usuario(self::TENANT_A))
            ->putJson("/g/historico/afastamento-historico/{$feedbackA}", [
                'afastamento' => [[
                    'id' => $afastamentoA,
                    'motivo' => 'Férias',
                    'periodo' => '20/02/2026 até 10/02/2026',
                ]],
            ])
            ->assertStatus(400);
    }

    #[Test]
    public function endpoints_de_anexo_bloqueiam_acesso_download_e_exclusao_cross_tenant(): void
    {
        $feedbackA = $this->criarFeedback(1, self::TENANT_A);
        $afastamentoA = $this->criarAfastamento($feedbackA, 'Férias', '2026-01-10', '2026-01-20', 1010);

        $anexoVinculado = $this->criarArquivo(30, 1010, 'atestado_tenant_a.pdf', false, '');
        DB::table('afastamento_anexos')->insert([
            'afastamento_id' => $afastamentoA,
            'arquivo_id' => $anexoVinculado,
        ]);
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->put('atestado_tenant_a.pdf', 'conteudo-a');

        $anexoTemp = $this->criarArquivo(31, 1010, 'temp_tenant_a.pdf', true, 'ch-temp');
        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->put('temp_tenant_a.pdf', 'conteudo-temp');

        // Tenant B não pode visualizar, baixar nem excluir anexos do Tenant A
        $this->actingAs($this->usuario(self::TENANT_B))
            ->get('/g/historico/afastamento-historico/anexo/atestado_tenant_a.pdf')
            ->assertStatus(404);

        $this->actingAs($this->usuario(self::TENANT_B))
            ->get('/g/historico/afastamento-historico/anexoDownload/atestado_tenant_a.pdf')
            ->assertStatus(404);

        $this->actingAs($this->usuario(self::TENANT_B))
            ->delete('/g/historico/afastamento-historico/anexo/temp_tenant_a.pdf')
            ->assertStatus(404);

        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->assertExists('temp_tenant_a.pdf');

        // Tenant A acessa, baixa e exclui o próprio temporário
        $this->actingAs($this->usuario(self::TENANT_A))
            ->get('/g/historico/afastamento-historico/anexo/atestado_tenant_a.pdf')
            ->assertOk();

        $this->actingAs($this->usuario(self::TENANT_A))
            ->get('/g/historico/afastamento-historico/anexoDownload/atestado_tenant_a.pdf')
            ->assertOk();

        $this->actingAs($this->usuario(self::TENANT_A))
            ->delete('/g/historico/afastamento-historico/anexo/temp_tenant_a.pdf')
            ->assertOk();

        Storage::disk(Arquivo::DISCO_AFASTAMENTO)->assertMissing('temp_tenant_a.pdf');
    }

    #[Test]
    public function upload_anexo_grava_temporario_e_erros_inesperados_nao_vazam_detalhes(): void
    {
        $arquivoFake = UploadedFile::fake()->create('atestado.pdf', 12, 'application/pdf');

        $uploadResp = $this->actingAs($this->usuario(self::TENANT_A))
            ->post('/g/historico/afastamento-historico/uploadAnexos', [
                'arquivo' => $arquivoFake,
                'chave' => 'chave-upload-1',
            ])
            ->assertStatus(201);

        $this->assertSame(Arquivo::DISCO_AFASTAMENTO, $uploadResp->json('disco'));
        $this->assertTrue((bool) $uploadResp->json('temporario'));

        $feedbackA = $this->criarFeedback(1, self::TENANT_A);

        // Simula falha interna inesperada no repositório: não deve expor mensagem interna nem usuário
        $repoMock = $this->createStub(AfastamentoRepository::class);
        $repoMock->method('historicoPertenceAoTenant')->willThrowException(new RuntimeException('SQL internal error secret'));
        $this->app->instance(AfastamentoRepository::class, $repoMock);

        $this->actingAs($this->usuario(self::TENANT_A))
            ->postJson("/g/historico/afastamento-historico/{$feedbackA}", [
                'afastamento' => [[
                    'novo' => true,
                    'motivo' => 'Teste erro',
                    'periodo' => '01/03/2026 até 05/03/2026',
                ]],
            ])
            ->assertStatus(400)
            ->assertExactJson(['msg' => 'Erro ao processar afastamento.']);

        // Usuário com empresa_id = 0 é barrado já no route model binding (404).
        $userSemTenant = new User([
            'nome' => 'SemEmpresa',
            'tipo' => 'ADMINISTRADOR',
            'ativo' => true,
            'temp' => false,
            'empresa_id' => 0,
        ]);
        $userSemTenant->id = 9999;

        $this->actingAs($userSemTenant)
            ->getJson("/g/historico/afastamento-historico/{$feedbackA}")
            ->assertStatus(404);
    }

    #[Test]
    public function tenant_context_nao_resolvido_retorna_403(): void
    {
        $feedbackA = $this->criarFeedback(1, self::TENANT_A);

        $tenantCtx = $this->createStub(TenantContext::class);
        $tenantCtx->method('tenantIdAtual')->willThrowException(
            new TenantNaoResolvidoException('Tenant não resolvido.')
        );
        $this->app->instance(TenantContext::class, $tenantCtx);

        $this->actingAs($this->usuario(self::TENANT_A))
            ->getJson("/g/historico/afastamento-historico/{$feedbackA}")
            ->assertStatus(403);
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
        DB::table('feedback_curriculos')->insert([
            'id' => $id,
            'curriculo_id' => $id,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $id;
    }

    private function criarAfastamento(int $feedbackId, string $motivo, string $inicio, string $fim, int $cadastradoId): int
    {
        return DB::table('afastamentos')->insertGetId([
            'feedback_id' => $feedbackId,
            'cadastrado_id' => $cadastradoId,
            'motivo' => $motivo,
            'data_inicio' => $inicio,
            'data_fim' => $fim,
            'observacao' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function criarArquivo(int $id, int $quemEnviou, string $file, bool $temporario, string $chave): int
    {
        DB::table('arquivos')->insert([
            'id' => $id,
            'quem_enviou' => $quemEnviou,
            'nome' => 'Documento',
            'imagem' => false,
            'extensao' => '.pdf',
            'file' => $file,
            'thumb' => null,
            'bytes' => 64,
            'temporario' => $temporario,
            'chave' => $chave,
            'disco' => Arquivo::DISCO_AFASTAMENTO,
        ]);

        return $id;
    }

    private function criarTabelas(): void
    {
        foreach (['cliente_logotipo', 'afastamento_anexos', 'arquivos', 'afastamentos', 'feedback_curriculos', 'curriculos', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('cliente_logotipo', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });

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
