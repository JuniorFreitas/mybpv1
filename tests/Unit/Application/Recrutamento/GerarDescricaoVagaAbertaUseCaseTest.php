<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Recrutamento;

use App\Application\Recrutamento\DTOs\GerarDescricaoVagaInput;
use App\Application\Recrutamento\UseCases\GerarDescricaoVagaAbertaUseCase;
use App\Domain\Ai\LlmProxy;
use App\Domain\Recrutamento\Contracts\DadosVagaDescricaoRepository;
use App\Domain\Recrutamento\Exceptions\IaVagaDesabilitadaException;
use App\Domain\Recrutamento\Exceptions\VagaNaoEncontradaException;
use App\Domain\Recrutamento\ValueObjects\FatosVagaParaDescricao;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class GerarDescricaoVagaAbertaUseCaseTest extends TestCase
{
    #[Test]
    public function gera_descricao_quando_vaga_pertence_ao_tenant_e_ia_esta_habilitada(): void
    {
        $fatos = new FatosVagaParaDescricao('Dev PHP', 'Desenvolvedor', 'Programador', 'Mantém sistemas.', 'Curitiba', 'PR');

        $repo = $this->createMock(DadosVagaDescricaoRepository::class);
        $repo->expects($this->once())
            ->method('buscarFatosNoTenant')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10), 5, 9, 'Dev PHP')
            ->willReturn($fatos);
        $repo->expects($this->once())
            ->method('empresaHabilitouIa')
            ->with($this->callback(fn (TenantId $t) => $t->valor() === 10))
            ->willReturn(true);

        $proxy = $this->createMock(LlmProxy::class);
        $proxy->expects($this->once())->method('isConfigured')->willReturn(true);
        $proxy->expects($this->once())
            ->method('generate')
            ->willReturn(['text' => '<h3>Sobre</h3>', 'model' => 'Gemini', 'model_id' => 'gemini-flash']);

        $useCase = new GerarDescricaoVagaAbertaUseCase($proxy, $this->tenantContext(10), $repo);
        $res = $useCase->executar(new GerarDescricaoVagaInput(5, 9, 'Dev PHP'));

        $this->assertSame('<h3>Sobre</h3>', $res['text']);
        $this->assertSame(GerarDescricaoVagaAbertaUseCase::DISCLAIMER, $res['disclaimer']);
    }

    #[Test]
    public function bloqueia_vaga_inexistente_ia_desabilitada_e_proxy_nao_configurado(): void
    {
        $proxy = $this->createStub(LlmProxy::class);
        $proxy->method('isConfigured')->willReturn(false);

        $repoNaoExiste = $this->createStub(DadosVagaDescricaoRepository::class);
        $repoNaoExiste->method('buscarFatosNoTenant')->willReturn(null);

        try {
            (new GerarDescricaoVagaAbertaUseCase($proxy, $this->tenantContext(10), $repoNaoExiste))
                ->executar(new GerarDescricaoVagaInput(99));
            $this->fail('Esperava VagaNaoEncontradaException.');
        } catch (VagaNaoEncontradaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $repoDesabilitada = $this->createStub(DadosVagaDescricaoRepository::class);
        $repoDesabilitada->method('buscarFatosNoTenant')->willReturn(
            new FatosVagaParaDescricao(null, 'Cargo', null, null, null, null)
        );
        $repoDesabilitada->method('empresaHabilitouIa')->willReturn(false);

        try {
            (new GerarDescricaoVagaAbertaUseCase($proxy, $this->tenantContext(10), $repoDesabilitada))
                ->executar(new GerarDescricaoVagaInput(5));
            $this->fail('Esperava IaVagaDesabilitadaException.');
        } catch (IaVagaDesabilitadaException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $repoOk = $this->createStub(DadosVagaDescricaoRepository::class);
        $repoOk->method('buscarFatosNoTenant')->willReturn(
            new FatosVagaParaDescricao(null, 'Cargo', null, null, null, null)
        );
        $repoOk->method('empresaHabilitouIa')->willReturn(true);

        $this->expectException(RuntimeException::class);
        (new GerarDescricaoVagaAbertaUseCase($proxy, $this->tenantContext(10), $repoOk))
            ->executar(new GerarDescricaoVagaInput(5));
    }

    private function tenantContext(int $empresaId): TenantContext
    {
        $ctx = $this->createStub(TenantContext::class);
        $ctx->method('tenantIdAtual')->willReturn(TenantId::fromInt($empresaId));
        $ctx->method('usuarioIdAtual')->willReturn(1);

        return $ctx;
    }
}
