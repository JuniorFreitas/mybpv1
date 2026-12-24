<?php

namespace App\Jobs;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Models\Exportacao;
use App\Support\Pdf\ArmazenamentoExportacaoPdf;
use App\Support\Pdf\GeradorPdfEmPartes;
use App\Support\Pdf\RodapeDocumentoPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Event;
use PDF;


class JobExportaPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $queue;
    public $nome_arquivo;
    public $view;
    public $local;
    public $usuario;
    public $model;
    public $timeout = 600;

    /**
     * @param bool $comRodape views que incluem layouts.rodapePdfJob reservam a faixa; o texto é desenhado no canvas
     * @param int|null $linhasPorParte quando informado, $model['rows'] é renderizado em partes (memória constante)
     */
    public function __construct(
        $usuario,
        $local,
        $model,
        $nome_arquivo,
        $view,
        public bool $comRodape = false,
        public ?int $linhasPorParte = null,
    ) {
        $this->model = $model;
        $this->nome_arquivo = $nome_arquivo;
        $this->view = $view;
        $this->local = $local;
        $this->usuario = $usuario;
        $this->delay = now()->addSeconds(rand(1, 1));
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        if ($this->linhasPorParte) {
            $this->gerarEmPartes();
        } else {
            $this->gerarDocumentoUnico();
        }

        Exportacao::create([
            'user_id' => $this->usuario['id'],
            'arquivo' => $this->nome_arquivo,
            'local' => $this->local,
            'removido' => false,
        ]);

        Event::dispatch(new NotificacaoEvent([
            'user_id' => $this->usuario['id'],
            'local' => $this->local,
        ], NotificacaoEvent::EXPORTACAO_PDF, NotificacaoEvent::TIPO_PADRAO));
    }

    private function gerarEmPartes(): void
    {
        $linhas = $this->model['rows'] ?? [];
        $dados = $this->model;
        unset($dados['rows']);

        $arquivo = app(GeradorPdfEmPartes::class)->gerar(
            $this->view,
            array_chunk($linhas, $this->linhasPorParte),
            $dados,
            $this->usuario,
            ['com_rodape' => $this->comRodape]
        );
        unset($linhas);

        app(ArmazenamentoExportacaoPdf::class)->enviar($arquivo, $this->nome_arquivo);
    }

    private function gerarDocumentoUnico(): void
    {
        $pdf = PDF::setOptions([
            'logOutputFile' => storage_path('logs/log.htm'),
            'tempDir' => storage_path('logs/')
        ])->loadView($this->view, [ 'dados' => $this->model, 'usuario' => $this->usuario])
                    ->setPaper('A4', 'landscape');

        if ($this->comRodape) {
            app(RodapeDocumentoPdf::class)->desenharNaUltimaPagina($pdf, $this->usuario);
        }

        \Storage::disk(ArmazenamentoExportacaoPdf::DISCO)->put($this->nome_arquivo, $pdf->output());
    }
}
