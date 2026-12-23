<?php

namespace Tests\Unit\Domain\Ferias;

use App\Domain\Ferias\CalculoAvosClt;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * D-019 — avos de férias pela CLT: período e meses contados da admissão; o mês conta com mais de
 * 14 dias trabalhados (art. 146, parágrafo único); 2,5 avos por mês, até 30.
 */
class CalculoAvosCltTest extends TestCase
{
    public function test_periodo_aquisitivo_vai_de_aniversario_a_vespera_do_seguinte(): void
    {
        $periodos = CalculoAvosClt::periodosIniciados('2024-10-20', '2026-11-21');

        $this->assertSame([
            ['numero' => 0, 'ano_inicial' => 2024, 'inicio' => '2024-10-20', 'fim' => '2025-10-19'],
            ['numero' => 1, 'ano_inicial' => 2025, 'inicio' => '2025-10-20', 'fim' => '2026-10-19'],
            ['numero' => 2, 'ano_inicial' => 2026, 'inicio' => '2026-10-20', 'fim' => '2027-10-19'],
        ], $periodos);
    }

    public function test_admissao_futura_nao_tem_periodo(): void
    {
        $this->assertSame([], CalculoAvosClt::periodosIniciados('2026-12-01', '2026-11-21'));
    }

    public function test_mes_conta_no_15o_dia_trabalhado(): void
    {
        $this->assertSame([], CalculoAvosClt::avosDoPeriodo('2026-10-20', 0, '2026/2027', '2026-11-02'));

        $linhas = CalculoAvosClt::avosDoPeriodo('2026-10-20', 0, '2026/2027', '2026-11-03');

        $this->assertCount(1, $linhas);
        $this->assertSame('2026-10-20', $linhas[0]['data_mes']);
        $this->assertSame('2026-11-19', $linhas[0]['mes_fim']);
        $this->assertSame('2026-11-03', $linhas[0]['adquirido_em']);
        $this->assertSame(2.5, $linhas[0]['total_avos']);
        $this->assertSame('Outubro/2026', $linhas[0]['mes']);
        $this->assertSame('2026/2027', $linhas[0]['periodo_aquisitivo']);
    }

    /** Antes (mês do calendário), admitido depois do dia 16 não ganhava o 1º mês. */
    public function test_admitido_no_fim_do_mes_ganha_o_primeiro_mes(): void
    {
        $linhas = CalculoAvosClt::avosDoPeriodo('2026-10-25', 0, '2026/2027', '2026-11-21');

        $this->assertSame([['2026-10-25', '2026-11-08', 2.5]], $this->resumo($linhas));
    }

    public function test_periodo_completo_tem_12_meses_e_30_avos(): void
    {
        $linhas = CalculoAvosClt::avosDoPeriodo('2024-03-10', 0, '2024/2025', '2026-11-21');

        $this->assertCount(12, $linhas);
        $this->assertSame(30.0, end($linhas)['total_avos']);
        $this->assertSame('2025-02-10', end($linhas)['data_mes']);
        $this->assertSame('2025-03-09', end($linhas)['mes_fim']);
    }

    public function test_virada_de_ano_continua_o_mesmo_periodo(): void
    {
        $linhas = CalculoAvosClt::avosDoPeriodo('2026-03-10', 0, '2026/2027', '2027-01-24');

        $this->assertCount(11, $linhas);
        $this->assertSame(['2027-01-10', '2027-01-24', 27.5], $this->resumo($linhas)[10]);
    }

    public function test_segundo_periodo_comeca_no_aniversario(): void
    {
        $linhas = CalculoAvosClt::avosDoPeriodo('2024-03-10', 2, '2026/2027', '2026-05-01');

        $this->assertSame([['2026-03-10', '2026-03-24', 2.5], ['2026-04-10', '2026-04-24', 5.0]], $this->resumo($linhas));
    }

    /** Antes: 31/01 + 1 mês = 03/03, e o atraso se acumulava. */
    public function test_admitido_no_dia_31_usa_o_ultimo_dia_dos_meses_curtos_sem_atraso(): void
    {
        $linhas = CalculoAvosClt::avosDoPeriodo('2026-01-31', 0, '2026/2027', '2026-12-31');

        $this->assertSame(
            ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31'],
            array_slice(array_column($linhas, 'data_mes'), 0, 5)
        );
        $this->assertSame('2026-02-27', $linhas[0]['mes_fim']);
    }

    public function test_admitido_em_29_de_fevereiro(): void
    {
        $periodos = CalculoAvosClt::periodosIniciados('2024-02-29', '2028-03-01');

        $this->assertSame(['2024-02-29', '2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'], array_column($periodos, 'inicio'));
        $this->assertSame('2025-02-27', $periodos[0]['fim']);
    }

    public function test_aceita_data_com_hora(): void
    {
        $this->assertCount(1, CalculoAvosClt::periodosIniciados('2026-10-20 00:00:00', '2026-11-21'));
    }

    public function test_data_invalida_e_recusada(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CalculoAvosClt::periodosIniciados('0000-13-45', '2026-11-21');
    }

    /** @return list<array{0: string, 1: string, 2: float}> */
    private function resumo(array $linhas): array
    {
        return array_map(fn (array $l) => [$l['data_mes'], $l['adquirido_em'], $l['total_avos']], $linhas);
    }
}
