<?php


namespace App\Exports\Entrevistas;


use Illuminate\Contracts\View\View;
use App\Exports\Concerns\PadronizaPlanilhaExport;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;

class parecerTestePraticoExport implements FromView, WithEvents
{
    private $data;

    public function __construct($data = [])
    {
        $this->data = $data;
    }

    use PadronizaPlanilhaExport;

    public function view(): View
    {
        $data = $this->data;

        return view('excel.entrevista.parecerTestePratico', compact('data'));
    }


}
