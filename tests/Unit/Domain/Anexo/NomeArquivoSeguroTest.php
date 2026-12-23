<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Anexo;

use App\Domain\Anexo\Exceptions\NomeArquivoInvalidoException;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class NomeArquivoSeguroTest extends TestCase
{
    #[Test]
    public function normaliza_barras_iniciais_e_compara_igualdade(): void
    {
        $a = NomeArquivoSeguro::fromString('///pasta\\arquivo_1.pdf');
        $b = NomeArquivoSeguro::fromString('pasta/arquivo_1.pdf');

        $this->assertSame('pasta/arquivo_1.pdf', $a->valor());
        $this->assertSame('pasta/arquivo_1.pdf', (string) $a);
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals(NomeArquivoSeguro::fromString('outro.pdf')));
    }

    #[Test]
    public function rejeita_path_traversal(): void
    {
        $this->expectException(NomeArquivoInvalidoException::class);
        NomeArquivoSeguro::fromString('../segredo.pdf');
    }

    #[Test]
    public function rejeita_null_byte(): void
    {
        $this->expectException(NomeArquivoInvalidoException::class);
        NomeArquivoSeguro::fromString("arquivo.pdf\0.png");
    }

    #[Test]
    public function rejeita_string_vazia_ou_apenas_barras(): void
    {
        $this->expectException(NomeArquivoInvalidoException::class);
        NomeArquivoSeguro::fromString('///');
    }

    #[Test]
    public function rejeita_caracteres_de_controle(): void
    {
        $this->expectException(NomeArquivoInvalidoException::class);
        NomeArquivoSeguro::fromString("arquivo\n.pdf");
    }
}
