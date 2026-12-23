<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Afastamento;

use App\Application\Afastamento\UseCases\ValidarAcessoAnexoAfastamentoUseCase;
use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Exceptions\AnexoAfastamentoNaoAutorizadoException;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidarAcessoAnexoAfastamentoUseCaseTest extends TestCase
{
    #[Test]
    public function permite_quando_anexo_pertence_ao_tenant(): void
    {
        $gateway = $this->createMock(AfastamentoAnexoGateway::class);
        $gateway->expects($this->once())
            ->method('arquivoPertenceAoTenant')
            ->with('atestado.pdf', $this->callback(static fn (TenantId $t): bool => $t->valor() === 10))
            ->willReturn(true);

        $useCase = new ValidarAcessoAnexoAfastamentoUseCase($gateway);
        $useCase->handle('atestado.pdf', TenantId::fromInt(10));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function bloqueia_quando_anexo_nao_pertence_ao_tenant(): void
    {
        $gateway = $this->createStub(AfastamentoAnexoGateway::class);
        $gateway->method('arquivoPertenceAoTenant')->willReturn(false);

        $useCase = new ValidarAcessoAnexoAfastamentoUseCase($gateway);

        $this->expectException(AnexoAfastamentoNaoAutorizadoException::class);
        $useCase->handle('segredo_outro_tenant.pdf', TenantId::fromInt(10));
    }
}
