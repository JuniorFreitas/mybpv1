<?php


namespace App\Exports;


use App\Models\Curriculo;
use Illuminate\Contracts\View\View;
use App\Exports\Concerns\PadronizaPlanilhaExport;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;


class CurriculoExport implements FromView, WithEvents
{

    use PadronizaPlanilhaExport;

    public function view(): View
    {
        $data = Curriculo::with(
            'Qualificacoes',
            'Experiencias',
            'Vaga',
            'Formacao',
            'Telefones',
            'Usuario',
            'FeedBack'
        )->get();

        return view('excel.curriculo', compact('data'));
    }


}
