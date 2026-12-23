<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Admissao;

use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Enums\StatusCartaOferta;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Admissao\Exceptions\CotaAssinaturaIndisponivelException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Admissao\EloquentCartaOfertaRepository;
use App\Infrastructure\Admissao\LaravelCartaOfertaDespachanteGateway;
use App\Infrastructure\Admissao\LaravelCotaAssinaturaCartaOfertaGateway;
use App\Infrastructure\Whatsapp\WhatsappCurriculoTelefoneResolver;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Jobs\Entrevista\JobEnvioDocumento;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use App\Services\Preadmissao\DocumentosPreAdmissaoAcessoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class EloquentCartaOfertaRepositoryTest extends TestCase
{
    private EloquentCartaOfertaRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();

        Schema::dropIfExists('curriculo_carta_oferta');
        Schema::dropIfExists('curriculos');
        Schema::dropIfExists('clientes');

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('apelido')->nullable();
            $table->timestamps();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculo_carta_oferta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('token')->nullable();
            $table->string('status');
            $table->string('local')->default('MyBPIN');
            $table->json('logs')->nullable();
            $table->timestamps();
        });

        $this->repository = new EloquentCartaOfertaRepository;
    }

    #[Test]
    public function busca_e_registra_resposta_isolado_por_tenant_sem_sessao(): void
    {
        DB::table('curriculos')->insert([
            'id' => 50,
            'nome' => 'Maria',
            'email' => 'maria@teste.com',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 1,
            'empresa_id' => 10,
            'curriculo_id' => 50,
            'token' => 'tok-10',
            'status' => StatusCartaOferta::AGUARDANDO_RH->value,
            'local' => 'MyBPIN',
            'logs' => json_encode([]),
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 2,
            'empresa_id' => 20,
            'curriculo_id' => 50,
            'token' => 'tok-20',
            'status' => StatusCartaOferta::AGUARDANDO_RH->value,
            'local' => 'MyBPIN',
            'logs' => json_encode([]),
        ]);

        $tenant10 = TenantId::fromInt(10);

        $snap = $this->repository->buscarPorIdNoTenant($tenant10, 1);
        $this->assertNotNull($snap);
        $this->assertSame('maria@teste.com', $snap->candidatoEmail());
        $this->assertNotNull($this->repository->buscarPorTokenNoTenant($tenant10, 'tok-10'));

        // Bloqueio cross-tenant
        $this->assertNull($this->repository->buscarPorIdNoTenant($tenant10, 2));
        $this->assertNull($this->repository->buscarPorTokenNoTenant($tenant10, 'tok-20'));

        $this->repository->registrarRespostaRh($tenant10, 1, DecisaoRhCartaOferta::ACEITO_RH, 'RH', '2026-12-19 10:00:00');
        $this->assertSame(
            StatusCartaOferta::ACEITO_RH->value,
            DB::table('curriculo_carta_oferta')->where('id', 1)->value('status')
        );
        $this->assertCount(1, json_decode((string) DB::table('curriculo_carta_oferta')->where('id', 1)->value('logs'), true));

        // Despachante enfileira job de assinatura
        (new LaravelCartaOfertaDespachanteGateway)->despacharEnvioAssinatura($tenant10, 1, 99);
        Queue::assertPushed(JobProcessarEnvioAssinatura::class, 1);

        $this->expectException(CartaOfertaNaoEncontradaException::class);
        $this->repository->registrarRespostaRh($tenant10, 2, DecisaoRhCartaOferta::RECUSADO_RH, 'RH', '2026-12-19 11:00:00');
    }

    #[Test]
    public function gateway_de_cota_converte_runtime_exception_em_excecao_de_dominio(): void
    {
        $cotaService = $this->createStub(AssinaturaCotaService::class);
        $cotaService->method('validarDisponibilidadeOrFail')
            ->willThrowException(new RuntimeException('Sem cota disponível.'));

        $gateway = new LaravelCotaAssinaturaCartaOfertaGateway($cotaService);

        $this->expectException(CotaAssinaturaIndisponivelException::class);
        $gateway->validarDisponibilidade(TenantId::fromInt(10));
    }

    #[Test]
    public function despachante_notifica_pos_aceite_por_email_e_ignora_inexistente(): void
    {
        DB::table('clientes')->insert(['id' => 10, 'apelido' => 'empresa-dez']);
        DB::table('curriculos')->insert([
            'id' => 50,
            'nome' => 'Maria',
            'email' => 'maria@teste.com',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 7,
            'empresa_id' => 10,
            'curriculo_id' => 50,
            'token' => 'tok-ok',
            'status' => StatusCartaOferta::ACEITO_RH->value,
            'local' => 'MyBPIN',
        ]);

        $docService = $this->createStub(DocumentosPreAdmissaoAcessoService::class);
        $docService->method('urlPublica')->willReturn('https://app.test/empresa-dez/docs');
        $this->app->instance(DocumentosPreAdmissaoAcessoService::class, $docService);

        $telResolver = $this->createStub(WhatsappCurriculoTelefoneResolver::class);
        $telResolver->method('resolverPrincipalWhatsapp')->willReturn(null);
        $this->app->instance(WhatsappCurriculoTelefoneResolver::class, $telResolver);

        $despachante = new LaravelCartaOfertaDespachanteGateway;
        $despachante->notificarPosAceiteRh(TenantId::fromInt(10), 7, 99);
        Queue::assertPushed(JobEnvioDocumento::class, 1);

        Queue::fake();
        $despachante->notificarPosAceiteRh(TenantId::fromInt(10), 999, 99);
        Queue::assertNothingPushed();
    }
}
