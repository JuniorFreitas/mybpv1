<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Anexo;

use App\Application\Anexo\UseCases\ValidarAcessoAnexoUseCase;
use App\Domain\Anexo\Contracts\AnexoAcessoRepository;
use App\Domain\Anexo\Exceptions\AnexoNaoAutorizadoException;
use App\Domain\Anexo\Exceptions\NomeArquivoInvalidoException;
use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidarAcessoAnexoUseCaseTest extends TestCase
{
    #[Test]
    public function libera_quando_arquivo_pertence_ao_tenant(): void
    {
        $repo = $this->createMock(AnexoAcessoRepository::class);
        $repo->expects($this->once())
            ->method('arquivoPertenceAoTenant')
            ->with(
                $this->callback(static fn (NomeArquivoSeguro $a): bool => $a->valor() === 'doc.pdf'),
                $this->callback(static fn (DiscoAnexo $d): bool => $d->valor() === 'disco-ocorrencia'),
                $this->callback(static fn (TenantId $t): bool => $t->valor() === 10),
            )
            ->willReturn(true);

        $useCase = new ValidarAcessoAnexoUseCase($repo);
        $resultado = $useCase->handle('/doc.pdf', 'disco-ocorrencia', TenantId::fromInt(10));

        $this->assertSame('doc.pdf', $resultado->valor());
    }

    #[Test]
    public function libera_disco_publico_sem_consultar_repositorio(): void
    {
        $repo = $this->createMock(AnexoAcessoRepository::class);
        $repo->expects($this->never())->method('arquivoPertenceAoTenant');

        $useCase = new ValidarAcessoAnexoUseCase($repo);
        $resultado = $useCase->handle('banner.png', 'public', TenantId::fromInt(10));

        $this->assertSame('banner.png', $resultado->valor());
    }

    #[Test]
    public function bloqueia_quando_arquivo_nao_pertence_ao_tenant(): void
    {
        $repo = $this->createStub(AnexoAcessoRepository::class);
        $repo->method('arquivoPertenceAoTenant')->willReturn(false);

        $useCase = new ValidarAcessoAnexoUseCase($repo);

        $this->expectException(AnexoNaoAutorizadoException::class);
        $useCase->handle('segredo.pdf', 'disco-cloud', TenantId::fromInt(10));
    }

    #[Test]
    public function rejeita_path_traversal_antes_de_consultar_repositorio(): void
    {
        $repo = $this->createMock(AnexoAcessoRepository::class);
        $repo->expects($this->never())->method('arquivoPertenceAoTenant');

        $useCase = new ValidarAcessoAnexoUseCase($repo);

        $this->expectException(NomeArquivoInvalidoException::class);
        $useCase->handle('../etc/passwd', 'disco-cloud', TenantId::fromInt(10));
    }
}
