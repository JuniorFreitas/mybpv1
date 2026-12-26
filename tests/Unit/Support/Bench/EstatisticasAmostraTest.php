<?php

namespace Tests\Unit\Support\Bench;

use App\Support\Bench\EstatisticasAmostra;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EstatisticasAmostraTest extends TestCase
{
    #[Test]
    public function mediana_impar_e_par(): void
    {
        $this->assertSame(20.0, EstatisticasAmostra::mediana([10, 30, 20]));
        $this->assertSame(25.0, EstatisticasAmostra::mediana([10, 20, 30, 40]));
        $this->assertSame(0.0, EstatisticasAmostra::mediana([]));
    }

    #[Test]
    public function ganho_positivo_quando_depois_diminui(): void
    {
        $this->assertSame(50.0, EstatisticasAmostra::ganhoPercentual(200, 100));
        $this->assertSame(-25.0, EstatisticasAmostra::ganhoPercentual(80, 100));
        $this->assertNull(EstatisticasAmostra::ganhoPercentual(0, 10));
        $this->assertSame(0.0, EstatisticasAmostra::ganhoPercentual(0, 0));
    }
}
