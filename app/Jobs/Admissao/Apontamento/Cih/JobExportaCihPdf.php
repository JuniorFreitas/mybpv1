<?php

namespace App\Jobs\Admissao\Apontamento\Cih;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Models\Cih;
use App\Models\Exportacao;
use App\Models\User;
use App\Services\Cih\CihQueryBuilder;
use App\Services\Cih\CihRelatorioPdfGerador;
use App\Services\Cih\CihRelatorioPdfLinhas;
use App\Support\Autorizacao\RegistradorHabilidades;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Gera o relatório PDF de CIH na fila: o payload leva só filtros, a consulta
 * roda aqui em lotes, o PDF é renderizado em partes (memória constante) e o
 * mesmo pedido não é enfileirado duas vezes.
 */
class JobExportaCihPdf implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 600;
    public int $uniqueFor = 1200;

    /**
     * @param array<string, mixed> $filtros
     * @param array{filtro_periodo: bool, data_inicio: string, data_fim: string} $periodo
     */
    public function __construct(
        public int $userId,
        public array $filtros,
        public array $periodo,
        public string $nomeArquivo,
        public string $local,
    ) {
    }

    public function uniqueId(): string
    {
        return $this->userId . ':' . md5(json_encode([$this->filtros, $this->periodo]));
    }

    public function handle(
        CihRelatorioPdfLinhas $linhasService,
        CihRelatorioPdfGerador $gerador,
        RegistradorHabilidades $habilidades,
    ): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            Log::warning('cih.relatorio_pdf.usuario_inexistente', ['user_id' => $this->userId]);
            return;
        }

        // Visibilidade (ver todas x vinculados) usa $user->can(), que na fila não passa pelo middleware
        $habilidades->registrar();

        // ScopeEmpresa e Cih::vinculados() dependem do usuário autenticado
        $guard = auth()->guard();
        $guard->setUser($user);

        try {
            $query = CihQueryBuilder::forPdfReport($user, $this->filtros)
                ->where((new Cih())->qualifyColumn('empresa_id'), $user->empresa_id);

            $linhas = $linhasService->montar($query);
            $totalLinhas = count($linhas);

            $arquivo = $gerador->gerar($linhas, [
                'data_inicio' => $this->periodo['data_inicio'],
                'data_fim' => $this->periodo['data_fim'],
                'filtro_periodo' => $this->periodo['filtro_periodo'],
                'modelo_cih_config' => $user->EmpresaConfiguracoes?->modelo_cih ?? Cih::CONFI_AREA,
            ], $this->dadosCabecalho($user));
            unset($linhas);

            $this->enviarArquivo($arquivo);

            Exportacao::create([
                'user_id' => $user->id,
                'arquivo' => $this->nomeArquivo,
                'local' => $this->local,
                'removido' => false,
            ]);

            Event::dispatch(new NotificacaoEvent([
                'user_id' => $user->id,
                'local' => $this->local,
            ], NotificacaoEvent::EXPORTACAO_PDF, NotificacaoEvent::TIPO_PADRAO));

            Log::info('cih.relatorio_pdf.gerado', [
                'user_id' => $user->id,
                'linhas' => $totalLinhas,
            ]);
        } finally {
            // O worker reaproveita o processo: não pode vazar o usuário para o próximo job
            $guard->forgetUser();
        }
    }

    private function enviarArquivo(string $arquivo): void
    {
        $stream = fopen($arquivo, 'rb');

        try {
            Storage::disk('disco-exportacao')->put($this->nomeArquivo, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($arquivo);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosCabecalho(User $user): array
    {
        $empresa = $user->DadosEmpresa;

        return [
            'empresa_id' => $user->empresa_id,
            'id' => $user->id,
            'nome' => $user->nome,
            'logo' => $user->ClientesLogo->first()?->urlThumb ?: null,
            'razao_social' => $empresa?->razao_social ?? '',
            'endereco' => $user->Empresa?->endereco_completo ?? '',
            'cnpj' => $empresa?->cnpj ?? '',
        ];
    }
}
