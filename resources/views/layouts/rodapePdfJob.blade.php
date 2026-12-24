{{--
    Reserva a faixa do rodapé no pé de todas as páginas: o conteúdo nunca entra nela.
    O texto do rodapé é desenhado na última página por App\Support\Pdf\RodapeDocumentoPdf
    (JobExportaPdf com comRodape: true, ou CihRelatorioPdfGerador).
--}}
@push('style')
    <style type="text/css">
        @page :first {
            margin-bottom: 110px;
        }

        @page {
            margin-bottom: 110px;
        }
    </style>
@endpush
