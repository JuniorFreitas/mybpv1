<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\PontoEletronico;

use App\Domain\PontoEletronico\Entities\BatidaPontoRegistrada;
use App\Domain\PontoEletronico\Entities\PeriodoPontoAutorizado;
use App\Domain\PontoEletronico\Exceptions\CoordenadasPontoInvalidasException;
use App\Domain\PontoEletronico\Exceptions\FotoPontoInvalidaException;
use App\Domain\PontoEletronico\ValueObjects\CoordenadasPonto;
use App\Domain\PontoEletronico\ValueObjects\FotoPontoBase64;
use App\Domain\Shared\ValueObjects\TenantId;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FotoECoordenadasPontoTest extends TestCase
{
    private const PNG_1X1_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    #[Test]
    public function foto_valida_png_real_e_bloqueia_svg_ou_mime_falso(): void
    {
        $foto = FotoPontoBase64::fromDataUri(self::PNG_1X1_DATA_URI);
        $this->assertSame('png', $foto->extensao());
        $this->assertSame('image/png', $foto->mimeType());
        $this->assertGreaterThan(0, $foto->tamanhoBytes());
        $this->assertNotEmpty($foto->conteudoBinario());

        try {
            FotoPontoBase64::fromDataUri('data:image/svg+xml;base64,'.base64_encode('<svg onload="alert(1)"/>'));
            $this->fail('Esperava FotoPontoInvalidaException para SVG.');
        } catch (FotoPontoInvalidaException $e) {
            $this->assertStringContainsString('Formato de imagem inválido', $e->getMessage());
        }

        try {
            FotoPontoBase64::fromDataUri('data:image/jpeg;base64,'.base64_encode('<svg onload="alert(1)"/>'));
            $this->fail('Esperava FotoPontoInvalidaException para MIME falsificado.');
        } catch (FotoPontoInvalidaException $e) {
            $this->assertSame('Conteúdo da imagem inválido.', $e->getMessage());
        }

        $this->expectException(FotoPontoInvalidaException::class);
        FotoPontoBase64::fromDataUri(self::PNG_1X1_DATA_URI, 5);
    }

    #[Test]
    public function coordenadas_validam_intervalos_e_aceitam_ausencia(): void
    {
        $vazia = CoordenadasPonto::fromRaw(null, '');
        $this->assertNull($vazia->latitude());
        $this->assertNull($vazia->longitude());

        $valida = CoordenadasPonto::fromRaw('-23.55052', '-46.633308');
        $this->assertSame(-23.55052, $valida->latitude());
        $this->assertSame(-46.633308, $valida->longitude());

        try {
            CoordenadasPonto::fromRaw('-23.5', null);
            $this->fail('Esperava CoordenadasPontoInvalidasException para par incompleto.');
        } catch (CoordenadasPontoInvalidasException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $this->expectException(CoordenadasPontoInvalidasException::class);
        CoordenadasPonto::fromRaw('95.0', '-46.6');
    }

    #[Test]
    public function entidades_expoem_propriedades_imutaveis(): void
    {
        $tenant = TenantId::fromInt(10);
        $periodo = new PeriodoPontoAutorizado(7, 19, $tenant, 55, 'Ajuste aprovado');
        $this->assertSame(7, $periodo->pontoId());
        $this->assertSame(19, $periodo->periodoId());
        $this->assertTrue($tenant->equals($periodo->tenantId()));
        $this->assertSame(55, $periodo->funcionarioId());
        $this->assertSame('Ajuste aprovado', $periodo->justificativa());

        $batida = new BatidaPontoRegistrada(7, 19, 'entrada', 120);
        $this->assertSame(7, $batida->pontoId());
        $this->assertSame(19, $batida->periodoId());
        $this->assertSame('entrada', $batida->tipoBatida());
        $this->assertSame(120, $batida->arquivoId());
    }
}
