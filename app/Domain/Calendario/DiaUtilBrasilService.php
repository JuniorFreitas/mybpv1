<?php

namespace App\Domain\Calendario;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use MasterTag\DataHora;

class DiaUtilBrasilService
{
    private const FERIADOS_FIXOS = [
        '01-01', // Confraternização Universal
        '04-21', // Tiradentes
        '05-01', // Dia do Trabalho
        '09-07', // Independência do Brasil
        '10-12', // Nossa Senhora Aparecida
        '11-02', // Finados
        '11-15', // Proclamação da República
        '11-20', // Dia Nacional de Zumbi e da Consciência Negra
        '12-25', // Natal
    ];

    public function ehDiaUtil(CarbonInterface $data): bool
    {
        if ($data->isWeekend()) {
            return false;
        }

        return !$this->ehFeriadoNacional($data);
    }

    public function ehFeriadoNacional(CarbonInterface $data): bool
    {
        if (in_array($data->format('m-d'), self::FERIADOS_FIXOS, true)) {
            return true;
        }

        $pascoa = $this->calcularPascoa($data->year);
        $moveis = [
            $pascoa->subDays(48), // Segunda-feira de Carnaval
            $pascoa->subDays(47), // Terça-feira de Carnaval
            $pascoa->subDays(46), // Quarta-feira de Cinzas
            $pascoa->subDays(2),  // Sexta-feira Santa
            $pascoa->addDays(60), // Corpus Christi
        ];

        foreach ($moveis as $feriadoMovel) {
            if ($data->isSameDay($feriadoMovel)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mantém a data se for dia útil (segunda a sexta, não feriado nacional);
     * caso contrário, avança para o próximo dia útil.
     */
    public function ajustarParaDiaUtil(CarbonInterface $data): CarbonImmutable
    {
        $atual = CarbonImmutable::instance($data)->startOfDay();

        while (!$this->ehDiaUtil($atual)) {
            $atual = $atual->addDay();
        }

        return $atual;
    }

    public function resolverDataRealizacaoExame(?string $dataInformada): ?string
    {
        if (empty($dataInformada)) {
            return null;
        }

        $iso = (new DataHora($dataInformada))->dataInsert();
        $data = CarbonImmutable::createFromFormat('Y-m-d', $iso);

        if (!$data) {
            return null;
        }

        return $this->ajustarParaDiaUtil($data)->format('d/m/Y');
    }

    public function formatarPrazoExameWhatsapp(?string $dataInformada): string
    {
        $dataAjustada = $this->resolverDataRealizacaoExame($dataInformada);

        if (!empty($dataAjustada)) {
            return "no dia *{$dataAjustada}*";
        }

        return 'no primeiro dia útil após o recebimento desta notificação (considerar de segunda a sexta-feira)';
    }

    /**
     * Algoritmo de Meeus/Jones/Butcher para o domingo de Páscoa no calendário gregoriano.
     */
    private function calcularPascoa(int $ano): CarbonImmutable
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($ano, $mes, $dia)->startOfDay();
    }
}
