<?php


namespace App\Exports;


use Illuminate\Contracts\View\View;
use App\Exports\Concerns\PadronizaPlanilhaExport;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;

class treinamentoExport implements FromView, WithEvents
{
//    use Exportable;

    private $data;

    public function __construct($data = [])
    {
        $this->data = $data;
    }

    use PadronizaPlanilhaExport;

    public function view(): View
    {
        $data = $this->data;
        return view('excel.portaria.exportExcel', compact('data'));
    }

}
