<?php

namespace App\Jobs;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Models\Arquivo;
use App\Models\Exportacao;
use App\Models\User;
use App\Services\Treinamento\FeedbackCurriculoFilter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Exportação de carteira de treinamentos em CSV (padrão CIH):
 * chunk no banco + fputcsv, sem PhpSpreadsheet em memória.
 */
class JobExportaTreinamentos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;

    protected $requestData;

    protected $fileName;

    protected mixed $cacheKey;

    public int $timeout = 900;

    public int $tries = 3;

    public int $backoff = 10;

    public const CHUNK_QNT = 100;

    public function __construct(int $userId, array $requestData, string $fileName, ?string $cacheKey = null)
    {
        $this->userId = $userId;
        $this->requestData = $requestData;
        $this->fileName = $fileName;
        $this->cacheKey = $cacheKey;
    }

    public function handle(): void
    {
        try {
            $this->updateCacheStatus('processing', [
                'attempt' => $this->attempts(),
                'max_tries' => $this->tries,
            ]);

            \Auth::loginUsingId($this->userId);

            // Cap alinhado ao container ECS (~700MB). Nunca pedir 1024M aqui.
            ini_set('memory_limit', '256M');
            ini_set('max_execution_time', '0');

            if (function_exists('gc_enable')) {
                gc_enable();
            }

            $user = User::find($this->userId);
            if (!$user) {
                throw new \Exception("Usuário {$this->userId} não encontrado");
            }

            Log::info("Iniciando exportação CSV de treinamentos para usuário: {$this->userId} (Tentativa {$this->attempts()}/{$this->tries})");

            $localFilePath = $this->createLocalCsvFile();
            $this->uploadAndRegister($localFilePath);

            if (is_file($localFilePath)) {
                @unlink($localFilePath);
            }

            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }

            Log::info('Exportação CSV de treinamentos concluída para usuário: ' . $this->userId
                . '. Memória: ' . round(memory_get_usage(true) / 1024 / 1024, 1) . ' MB');

            $this->completeExport();
        } catch (\Exception $e) {
            Log::error('Erro ao exportar treinamentos: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            Log::error('User ID: ' . $this->userId);
            Log::error("Tentativa {$this->attempts()}/{$this->tries} falhou");

            $this->updateCacheStatus('retrying', [
                'attempt' => $this->attempts(),
                'max_tries' => $this->tries,
                'last_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function updateCacheStatus(string $status, array $additionalData = []): void
    {
        if (!$this->cacheKey || !Cache::has($this->cacheKey)) {
            return;
        }

        $cacheData = Cache::get($this->cacheKey);
        $cacheData['status'] = $status;
        $cacheData['updated_at'] = now();

        foreach ($additionalData as $key => $value) {
            $cacheData[$key] = $value;
        }

        $expiresAt = $cacheData['expires_at'] ?? now()->addMinutes(15);
        Cache::put($this->cacheKey, $cacheData, $expiresAt);

        if ($status === 'retrying') {
            Log::warning('EXPORT_RETRY', [
                'user_id' => $this->userId,
                'attempt' => $additionalData['attempt'] ?? 0,
                'max_tries' => $additionalData['max_tries'] ?? 3,
                'last_error' => $additionalData['last_error'] ?? 'Unknown',
            ]);
        }
    }

    private function completeExport(): void
    {
        Cache::forget($this->cacheKey);

        Log::info('EXPORT_SUCCESS', [
            'user_id' => $this->userId,
            'filename' => $this->fileName,
            'attempts' => $this->attempts(),
            'cache_key' => $this->cacheKey,
            'format' => 'csv',
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Cache::forget($this->cacheKey);

        Log::error('EXPORT_FAILED_FINAL', [
            'user_id' => $this->userId,
            'filename' => $this->fileName,
            'total_attempts' => $this->tries,
            'error_message' => $exception->getMessage(),
            'error_file' => $exception->getFile(),
            'error_line' => $exception->getLine(),
            'cache_key' => $this->cacheKey,
        ]);

        // Não dispara EXPORTACAO_EXCEL aqui: o handler trata como "arquivo pronto".
        Log::info('EXPORT_NOTIFICATION_SKIPPED_ON_FAILURE', [
            'user_id' => $this->userId,
            'filename' => $this->fileName,
        ]);
    }

    private function createLocalCsvFile(): string
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $localFilePath = $tempDir . DIRECTORY_SEPARATOR . $this->fileName;
        $file = fopen($localFilePath, 'w');
        if ($file === false) {
            throw new \Exception("Não foi possível criar arquivo temporário: {$localFilePath}");
        }

        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, $this->headers(), ';', '"');

        $this->processDataInChunks($file);

        fclose($file);

        return $localFilePath;
    }

    private function headers(): array
    {
        return [
            'Nome',
            'Cargo',
            'Status',
            'Data Admissão',
            'PCD',
            'Área',
            'Padrão de Treinamento',
            'Foto 3x4',
            'Treinamento',
            'Data do treinamento',
            'Data do vencimento',
            'Status Vencimento',
            'Dias para Vencer/Vencido',
            'Ultima Atualização',
        ];
    }

    /**
     * @param  resource  $file
     */
    private function processDataInChunks($file): void
    {
        $query = FeedbackCurriculoFilter::forUser($this->userId)
            ->apply($this->requestData);

        if (!empty($this->requestData['selecionados'])) {
            $query->whereIds($this->requestData['selecionados']);
        }

        $eloquent = $query->getQuery();
        $treinamentosSelecionados = $this->requestData['treinamentos_selecionados'] ?? [];
        $chunkCount = 0;
        $totalProcessed = 0;
        $totalRows = 0;

        Log::info("Iniciando CSV em chunks de treinamentos para usuário: {$this->userId}");

        $eloquent->chunkById(self::CHUNK_QNT, function ($results) use ($file, $treinamentosSelecionados, &$chunkCount, &$totalProcessed, &$totalRows) {
            foreach ($results as $item) {
                try {
                    $itemArray = $item->toArray();
                    $vencimentos = $itemArray['treinamento']['vencimentos'] ?? [];

                    if (count($treinamentosSelecionados) > 0) {
                        $vencimentos = array_values(array_filter($vencimentos, function ($vencimento) use ($treinamentosSelecionados) {
                            return in_array($vencimento['label'] ?? null, $treinamentosSelecionados, true);
                        }));
                    }

                    if ($vencimentos === []) {
                        $row = array_map([$this, 'cleanCell'], $this->buildRowData($itemArray, null));
                        fputcsv($file, $row, ';', '"');
                        $totalRows++;
                    } else {
                        foreach ($vencimentos as $vencimento) {
                            $row = array_map([$this, 'cleanCell'], $this->buildRowData($itemArray, $vencimento));
                            fputcsv($file, $row, ';', '"');
                            $totalRows++;
                        }
                    }

                    $totalProcessed++;
                    unset($itemArray, $vencimentos, $row);
                } catch (\Exception $e) {
                    Log::warning("Erro ao processar item {$item->id}: " . $e->getMessage());
                }
            }

            $chunkCount++;

            if ($chunkCount % 5 === 0) {
                $this->updateCacheStatus('processing', [
                    'progress' => min(90, $chunkCount * 10),
                    'chunks_processed' => $chunkCount,
                    'records_processed' => $totalProcessed,
                    'rows_written' => $totalRows,
                ]);
            }

            if ($chunkCount % 10 === 0 && function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
                Log::info("Processados {$chunkCount} chunks, {$totalProcessed} registros, {$totalRows} linhas. Memória: "
                    . round(memory_get_usage(true) / 1024 / 1024, 1) . ' MB');
            }
        }, 'id');

        Log::info("CSV treinamentos concluído. Total: {$totalProcessed} registros / {$totalRows} linhas em {$chunkCount} chunks");
    }

    /**
     * Constrói os dados de uma linha para o CSV.
     *
     * @param  array  $itemArray
     * @param  array|null  $vencimento
     */
    private function buildRowData(array $itemArray, ?array $vencimento = null): array
    {
        [$statusVencimento, $diasVencimento] = $this->calcularStatusVencimento($vencimento);

        $admissao = $itemArray['admissao'] ?? [];
        $padraoTreinamento = $admissao['padrao_treinamento']['nome']
            ?? $admissao['padrao_treinamento_nome']
            ?? 'Não informado';

        return [
            $itemArray['curriculo']['nome'] ?? '',
            $admissao['cargo'] ?? '',
            $admissao['status'] ?? '',
            $admissao['data_admissao'] ?? '',
            ($itemArray['curriculo']['pcd'] ?? false) ? 'Sim' : 'Não',
            $admissao['area_etiqueta']['label'] ?? 'Não informado',
            $padraoTreinamento,
            ($itemArray['curriculo']['foto_tres'] ?? false) ? 'Sim' : 'Não',
            $vencimento['label'] ?? '',
            $vencimento['pivot']['data_treinamento'] ?? '',
            $vencimento['pivot']['data_vencimento'] ?? '',
            $statusVencimento,
            $diasVencimento,
            $itemArray['treinamento']['updated_at'] ?? '',
        ];
    }

    /**
     * @param  array|null  $vencimento
     * @return array{0: string, 1: string}
     */
    private function calcularStatusVencimento(?array $vencimento): array
    {
        if (!$vencimento || !isset($vencimento['pivot']['data_vencimento'])) {
            return ['', ''];
        }

        $dataVencimento = $vencimento['pivot']['data_vencimento'];

        if (empty($dataVencimento) || $dataVencimento === '0000-00-00' || $dataVencimento === '0000-00-00 00:00:00') {
            return ['Sem data', 'Não informado'];
        }

        try {
            $hoje = \Carbon\Carbon::now()->startOfDay();
            $dataVenc = $this->parseDataVencimento($dataVencimento);

            if (!$dataVenc) {
                return ['Data inválida', 'Formato não reconhecido'];
            }

            $diasDiferenca = $hoje->diffInDays($dataVenc, false);

            if ($diasDiferenca < 0) {
                $diasAbsolutos = abs($diasDiferenca);

                return [
                    'VENCIDO',
                    'Vencido há ' . $diasAbsolutos . ($diasAbsolutos == 1 ? ' dia' : ' dias'),
                ];
            }

            if ($diasDiferenca == 0) {
                return ['VENCE HOJE', 'Vence hoje'];
            }

            if ($diasDiferenca <= 30) {
                return [
                    'VENCENDO',
                    'Vence em ' . $diasDiferenca . ($diasDiferenca == 1 ? ' dia' : ' dias'),
                ];
            }

            if ($diasDiferenca <= 60) {
                return [
                    'PROXIMO A VENCER',
                    'Vence em ' . $diasDiferenca . ($diasDiferenca == 1 ? ' dia' : ' dias'),
                ];
            }

            return ['EM DIA', 'Em dia'];
        } catch (\Exception $e) {
            Log::warning("Erro ao processar data '{$dataVencimento}': " . $e->getMessage());

            return ['Erro na data', 'Erro ao processar'];
        }
    }

    private function parseDataVencimento($dataString): ?\Carbon\Carbon
    {
        if (empty($dataString)) {
            return null;
        }

        $dataString = trim((string) $dataString);

        $formatos = [
            'd/m/Y H:i:s',
            'd/m/Y',
            'd-m-Y H:i:s',
            'd-m-Y',
            'd.m.Y H:i:s',
            'd.m.Y',
            'Y-m-d H:i:s',
            'Y-m-d',
            'Y/m/d H:i:s',
            'Y/m/d',
            'm/d/Y H:i:s',
            'm/d/Y',
        ];

        foreach ($formatos as $formato) {
            try {
                $data = \Carbon\Carbon::createFromFormat($formato, $dataString);

                if ($data) {
                    $errors = \Carbon\Carbon::getLastErrors();
                    if (!$errors || ($errors['warning_count'] == 0 && $errors['error_count'] == 0)) {
                        return $data->startOfDay();
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        try {
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $dataString)) {
                $data = \Carbon\Carbon::createFromFormat('d/m/Y', $dataString);
                if ($data) {
                    return $data->startOfDay();
                }
            }
        } catch (\Exception $e) {
            // ignora
        }

        try {
            $originalLocale = \Carbon\Carbon::getLocale();
            \Carbon\Carbon::setLocale('pt_BR');
            $data = \Carbon\Carbon::parse($dataString);
            \Carbon\Carbon::setLocale($originalLocale);

            return $data->startOfDay();
        } catch (\Exception $e) {
            Log::warning("Não foi possível fazer parse da data: '{$dataString}' - " . $e->getMessage());

            return null;
        }
    }

    private function cleanCell($value): string
    {
        if ($value === null) {
            return '';
        }

        $text = is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\r\n\t]+/', ' ', $text) ?? $text;

        return trim($text);
    }

    private function uploadAndRegister(string $localFilePath): void
    {
        // Nome explícito .csv (putFile detectava text/plain e gravava .txt)
        $nomeArquivo = $this->fileName;
        if (!str_ends_with(strtolower($nomeArquivo), '.csv')) {
            $nomeArquivo = pathinfo($nomeArquivo, PATHINFO_FILENAME) . '.csv';
        }

        $conteudo = file_get_contents($localFilePath);
        if ($conteudo === false) {
            throw new \Exception("Não foi possível ler o arquivo temporário: {$localFilePath}");
        }

        $ok = Storage::disk(Arquivo::DISCO_EXPORTACAO)->put($nomeArquivo, $conteudo);
        if (!$ok) {
            throw new \Exception('Falha ao fazer upload para S3');
        }

        $local = 'Carteira Treinamentos';

        Exportacao::create([
            'user_id' => $this->userId,
            'arquivo' => $nomeArquivo,
            'local' => $local,
            'removido' => false,
        ]);

        Event::dispatch(new NotificacaoEvent([
            'user_id' => $this->userId,
            'local' => $local,
        ], NotificacaoEvent::EXPORTACAO_EXCEL, NotificacaoEvent::TIPO_PADRAO));

        Log::info("Exportação CSV de treinamentos salva no S3: {$nomeArquivo}");
    }
}
