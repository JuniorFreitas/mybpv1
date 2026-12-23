<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Whatsapp;

use App\Domain\Whatsapp\ValueObjects\ModulosWhatsappConfig;
use App\Domain\Whatsapp\ValueObjects\TelefoneWhatsapp;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TelefoneEModulosWhatsappTest extends TestCase
{
    #[Test]
    public function telefone_normaliza_valida_e_mascara(): void
    {
        $tel = TelefoneWhatsapp::fromRaw('(98) 98765-4321');
        $this->assertSame('98987654321', $tel->soDigitos());
        $this->assertTrue($tel->ehValido());
        $this->assertSame('*******4321', $tel->mascarar());

        $curto = TelefoneWhatsapp::fromRaw('123');
        $this->assertFalse($curto->ehValido());
        $this->assertSame('123', $curto->mascarar());
    }

    #[Test]
    public function modulos_config_retorna_padrao_e_normaliza_entradas(): void
    {
        $padrao = ModulosWhatsappConfig::padraoHabilitados();
        $this->assertNotEmpty($padrao);
        $this->assertTrue($padrao['Recrutamento'] ?? false);

        $normalizado = ModulosWhatsappConfig::normalizar([
            'Recrutamento' => false,
            'Inexistente' => false,
            ['modulo' => 'Movimentação', 'habilitado' => '0'],
        ]);

        $this->assertFalse($normalizado['Recrutamento']);
        $this->assertFalse($normalizado['Movimentação']);
        $this->assertArrayNotHasKey('Inexistente', $normalizado);
    }
}
