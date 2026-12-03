<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exportação tabular padrão CIH (cabeçalho + linhas), no mesmo visual do XlsxStreamWriter:
 * - cabeçalho em negrito, branco sobre fundo 366092;
 * - painel congelado na linha do cabeçalho e filtro automático;
 * - largura de coluna pelo conteúdo (mín. 10, máx. 60).
 *
 * Campos vazios viram "Não informado"; booleanos viram SIM/NÃO.
 */
class ModeloRowsExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithEvents
{
    private const COR_CABECALHO = '366092';
    private const LARGURA_MIN = 10;
    private const LARGURA_MAX = 60;

    protected $headdings;
    protected $rows;

    public function __construct($headdings, $rows)
    {
        $this->headdings = $headdings;
        $this->rows = $rows;
    }

    public function headings(): array
    {
        return array_map(fn ($h) => $this->sanitizar($h, true), array_values((array) $this->headdings));
    }

    public function array(): array
    {
        return array_map(function ($row) {
            return array_map(fn ($valor) => $this->sanitizar($valor), array_values((array) $row));
        }, $this->rows);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => self::COR_CABECALHO],
                ],
            ],
        ];
    }

    /**
     * Largura por coluna, calculada pelo maior texto (cabeçalho ou valor sanitizado).
     *
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        $larguras = [];

        $this->registrarLarguras($larguras, $this->headings());

        foreach ($this->rows as $row) {
            $this->registrarLarguras($larguras, array_map(
                fn ($valor) => $this->sanitizar($valor),
                array_values((array) $row)
            ));
        }

        $saida = [];
        foreach ($larguras as $indice => $largura) {
            $saida[Coordinate::stringFromColumnIndex($indice + 1)] = $largura;
        }

        return $saida;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $planilha = $event->sheet->getDelegate();
                $planilha->freezePane('A2');
                $planilha->setAutoFilter($planilha->calculateWorksheetDimension());
            },
        ];
    }

    /**
     * @param  array<int, int>  $larguras
     * @param  array<int, mixed>  $valores
     */
    private function registrarLarguras(array &$larguras, array $valores): void
    {
        foreach (array_values($valores) as $indice => $valor) {
            $texto = is_scalar($valor) ? (string) $valor : '';
            $tamanho = min(self::LARGURA_MAX, max(self::LARGURA_MIN, mb_strlen($texto) + 3));
            $larguras[$indice] = max($larguras[$indice] ?? self::LARGURA_MIN, $tamanho);
        }
    }

    /**
     * @param  mixed  $valor
     */
    private function sanitizar($valor, bool $cabecalho = false): mixed
    {
        if ($valor === null || $valor === '') {
            return $cabecalho ? '' : 'Não informado';
        }

        if (is_bool($valor)) {
            return $valor ? 'SIM' : 'NÃO';
        }

        if (is_scalar($valor)) {
            return $valor;
        }

        return json_encode($valor, JSON_UNESCAPED_UNICODE) ?: ($cabecalho ? '' : 'Não informado');
    }
}
