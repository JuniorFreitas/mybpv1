<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Anexo;

use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DiscoAnexoTest extends TestCase
{
    #[Test]
    public function cria_disco_valido_e_distingue_publico_de_privado(): void
    {
        $privado = DiscoAnexo::fromString(' disco-ocorrencia ');
        $publico = DiscoAnexo::fromString('public');

        $this->assertSame('disco-ocorrencia', $privado->valor());
        $this->assertFalse($privado->ehDiscoPublico());
        $this->assertTrue($publico->ehDiscoPublico());
        $this->assertTrue($privado->equals(DiscoAnexo::fromString('disco-ocorrencia')));
        $this->assertFalse($privado->equals($publico));
    }

    #[Test]
    public function rejeita_disco_vazio_ou_com_caracteres_invalidos(): void
    {
        try {
            DiscoAnexo::fromString('   ');
            $this->fail('Deveria rejeitar disco vazio.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        DiscoAnexo::fromString('../disco');
    }
}
