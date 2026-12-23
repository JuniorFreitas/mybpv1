<?php

namespace App\Domain\Ferias;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Avos de férias pela CLT (D-019: "deve seguir sempre a regra da CLT").
 *
 * - Período aquisitivo (art. 130): 12 meses contados da admissão; cada aniversário abre um novo.
 *   Ex.: admitido em 20/10/2024 → 20/10/2024 a 19/10/2025, 20/10/2025 a 19/10/2026...
 * - Os meses do período também contam da admissão (20/10 a 19/11, 20/11 a 19/12...), não pelo
 *   calendário. Admitido no dia 29, 30 ou 31, o mês começa no último dia dos meses mais curtos
 *   (31/01 → 28/02 → 31/03), sem acumular atraso.
 * - Cada mês vale 1/12 dos 30 dias (2,5 avos) e conta quando a pessoa passa de 14 dias trabalhados
 *   nele (art. 146, parágrafo único: "fração superior a 14 dias"), ou seja, no 15º dia.
 * - Teto: 30 avos (12 meses) por período.
 *
 * Fora daqui (dependem de dados que o cálculo não tem): redução por faltas (art. 130, informadas no
 * pedido de férias) e perda do direito (art. 133).
 *
 * Classe pura: datas em `Y-m-d`, "hoje" sempre informado.
 */
final class CalculoAvosClt
{
    public const AVOS_POR_MES = 2.5;

    public const MESES_DO_PERIODO = 12;

    public const TETO_AVOS = 30.0;

    /** Dias trabalhados no mês para ele contar (fração superior a 14 dias). */
    public const DIAS_PARA_CONTAR_O_MES = 15;

    /** Como `DataHora::mesExtM()`, usado no histórico desde o início. */
    private const MESES_PT = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    /**
     * Períodos já iniciados até hoje, do primeiro (número 0) ao atual.
     *
     * @return list<array{numero: int, ano_inicial: int, inicio: string, fim: string}>
     */
    public static function periodosIniciados(string $dataAdmissao, string $hoje): array
    {
        $admissao = self::data($dataAdmissao);
        $hoje = self::data($hoje)->format('Y-m-d');

        $periodos = [];
        for ($numero = 0; ($periodo = self::periodo($admissao, $numero))['inicio'] <= $hoje; $numero++) {
            $periodos[] = $periodo;
        }

        return $periodos;
    }

    /**
     * Linhas de avos do período `$numero` até hoje (uma por mês que já conta), com o total acumulado.
     *
     * @return list<array{data_mes: string, mes_fim: string, adquirido_em: string, data_admissao: string, mes: string, avos: float, total_avos: float, periodo_aquisitivo: string}>
     */
    public static function avosDoPeriodo(string $dataAdmissao, int $numero, string $label, string $hoje): array
    {
        $admissao = self::data($dataAdmissao);
        $hoje = self::data($hoje)->format('Y-m-d');

        $linhas = [];
        $total = 0.0;
        for ($i = 0; $i < self::MESES_DO_PERIODO; $i++) {
            $inicio = self::somarMeses($admissao, $numero * self::MESES_DO_PERIODO + $i);
            $adquiridoEm = $inicio->modify('+'.(self::DIAS_PARA_CONTAR_O_MES - 1).' days');
            if ($adquiridoEm->format('Y-m-d') > $hoje) {
                break;
            }

            $total += self::AVOS_POR_MES;
            $linhas[] = [
                'data_mes' => $inicio->format('Y-m-d'),
                'mes_fim' => self::somarMeses($admissao, $numero * self::MESES_DO_PERIODO + $i + 1)->modify('-1 day')->format('Y-m-d'),
                'adquirido_em' => $adquiridoEm->format('Y-m-d'),
                'data_admissao' => $admissao->format('Y-m-d'),
                'mes' => self::MESES_PT[(int) $inicio->format('n')].'/'.$inicio->format('Y'),
                'avos' => self::AVOS_POR_MES,
                'total_avos' => $total,
                'periodo_aquisitivo' => $label,
            ];
        }

        return $linhas;
    }

    /** @return array{numero: int, ano_inicial: int, inicio: string, fim: string} */
    private static function periodo(DateTimeImmutable $admissao, int $numero): array
    {
        $inicio = self::somarMeses($admissao, $numero * self::MESES_DO_PERIODO);

        return [
            'numero' => $numero,
            'ano_inicial' => (int) $inicio->format('Y'),
            'inicio' => $inicio->format('Y-m-d'),
            'fim' => self::somarMeses($admissao, ($numero + 1) * self::MESES_DO_PERIODO)->modify('-1 day')->format('Y-m-d'),
        ];
    }

    /** Admissão + N meses, no dia da admissão ou no último dia do mês quando ele é mais curto. */
    private static function somarMeses(DateTimeImmutable $admissao, int $meses): DateTimeImmutable
    {
        $primeiroDia = $admissao->modify('first day of this month')->modify("+{$meses} months");
        $dia = min((int) $admissao->format('j'), (int) $primeiroDia->format('t'));

        return $primeiroDia->setDate((int) $primeiroDia->format('Y'), (int) $primeiroDia->format('n'), $dia);
    }

    private static function data(string $data): DateTimeImmutable
    {
        $texto = substr(trim($data), 0, 10);
        $convertida = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if ($convertida === false || $convertida->format('Y-m-d') !== $texto) {
            throw new InvalidArgumentException('Data inválida para o cálculo de avos.');
        }

        return $convertida;
    }
}
