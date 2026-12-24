<?php

namespace Tests\Unit\Models;

use App\Models\PontoEletronico;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PontoEletronicoFormataTempoTest extends TestCase
{
    #[Test]
    public function formata_minutos_inteiros(): void
    {
        $this->assertSame('2h:05m', PontoEletronico::formataTempo(125));
    }

    #[Test]
    public function aceita_string_numerica_retornada_pelo_sum_do_mysql(): void
    {
        $this->assertSame('2h:05m', PontoEletronico::formataTempo('125'));
        $this->assertSame('2h:05m', PontoEletronico::formataTempo('125.0000'));
    }

    #[Test]
    public function soma_horas_acima_de_um_dia(): void
    {
        $this->assertSame('26h:00m', PontoEletronico::formataTempo('1560'));
    }

    #[Test]
    public function zero_e_nulo_viram_zero_horas(): void
    {
        $this->assertSame('0h:00m', PontoEletronico::formataTempo(0));
        $this->assertSame('0h:00m', PontoEletronico::formataTempo(null));
    }

    #[Test]
    public function saldo_negativo_mantem_o_sinal(): void
    {
        $this->assertSame('-15h:20m', PontoEletronico::formataTempo(-920));
        $this->assertSame('-0h:05m', PontoEletronico::formataTempo('-5'));
    }

    #[Test]
    public function fracao_negativa_menor_que_um_minuto_vira_zero_sem_sinal(): void
    {
        $this->assertSame('0h:00m', PontoEletronico::formataTempo(-0.5));
    }

    #[Test]
    public function soma_horas_acima_de_um_mes(): void
    {
        $this->assertSame('1000h:00m', PontoEletronico::formataTempo(60000));
    }

    #[Test]
    public function descarta_fracao_de_minuto(): void
    {
        $this->assertSame('2h:05m', PontoEletronico::formataTempo(125.9));
    }
}
