<?php

namespace App\Exports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Visual padrão das exportações em tabela (FromView), o mesmo do ModeloRowsExport e do XlsxStreamWriter:
 * - cabeçalho na linha 1, em negrito branco sobre fundo 366092;
 * - painel congelado na linha do cabeçalho e filtro automático;
 * - largura de coluna pelo conteúdo (mín. 10, máx. 60).
 *
 * Só formata a planilha depois que a view foi renderizada: não altera os dados.
 *
 * Uso: a classe implementa WithEvents e declara "use PadronizaPlanilhaExport;".
 */
trait PadronizaPlanilhaExport
{
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->aplicarPadraoPlanilha($event->sheet->getDelegate());
            },
        ];
    }

    protected function aplicarPadraoPlanilha(Worksheet $planilha): void
    {
        $totalColunas = Coordinate::columnIndexFromString($planilha->getHighestDataColumn());
        $totalLinhas = $planilha->getHighestDataRow();

        if ($totalColunas < 1 || $totalLinhas < 1) {
            return;
        }

        $ultimaColuna = Coordinate::stringFromColumnIndex($totalColunas);

        $cabecalho = $planilha->getStyle("A1:{$ultimaColuna}1");
        $cabecalho->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $cabecalho->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('366092');

        $planilha->freezePane('A2');
        $planilha->setAutoFilter("A1:{$ultimaColuna}{$totalLinhas}");

        $valores = $planilha->rangeToArray("A1:{$ultimaColuna}{$totalLinhas}", null, false, false, false);

        for ($indice = 1; $indice <= $totalColunas; $indice++) {
            $largura = 10;
            foreach ($valores as $linha) {
                $texto = (string) ($linha[$indice - 1] ?? '');
                $largura = max($largura, min(60, mb_strlen($texto) + 3));
            }

            $planilha->getColumnDimension(Coordinate::stringFromColumnIndex($indice))->setWidth($largura);
        }
    }
}
