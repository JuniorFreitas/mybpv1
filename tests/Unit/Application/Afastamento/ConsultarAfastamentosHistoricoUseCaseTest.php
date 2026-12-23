<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Afastamento;

use App\Application\Afastamento\UseCases\ConsultarAfastamentosHistoricoUseCase;
use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ConsultarAfastamentosHistoricoUseCaseTest extends TestCase
{
    #[Test]
    public function retorna_historico_com_data_hoje_preenchida(): void
    {
        $repo = $this->createMock(AfastamentoRepository::class);
        $repo->expects($this->once())
            ->method('carregarHistoricoComAfastamentos')
            ->with(12, $this->callback(static fn (TenantId $t): bool => $t->valor() === 10))
            ->willReturn([
                'id' => 12,
                'afastamentos' => [['id' => 3, 'motivo' => 'Férias']],
            ]);

        $useCase = new ConsultarAfastamentosHistoricoUseCase($repo);
        $resultado = $useCase->handle(12, TenantId::fromInt(10), '18/12/2026');

        $this->assertSame(12, $resultado['id']);
        $this->assertSame('18/12/2026', $resultado['hoje']);
        $this->assertCount(1, $resultado['afastamentos']);
    }

    #[Test]
    public function gera_data_hoje_no_formato_br_quando_nao_informada(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $repo->method('carregarHistoricoComAfastamentos')->willReturn([
            'id' => 12,
            'afastamentos' => [],
        ]);

        $useCase = new ConsultarAfastamentosHistoricoUseCase($repo);
        $resultado = $useCase->handle(12, TenantId::fromInt(10));

        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', $resultado['hoje']);
    }

    #[Test]
    public function lanca_excecao_quando_historico_nao_existe_para_o_tenant(): void
    {
        $repo = $this->createStub(AfastamentoRepository::class);
        $repo->method('carregarHistoricoComAfastamentos')->willReturn(null);

        $useCase = new ConsultarAfastamentosHistoricoUseCase($repo);

        $this->expectException(HistoricoAfastamentoNaoEncontradoException::class);
        $useCase->handle(999, TenantId::fromInt(10));
    }
}
