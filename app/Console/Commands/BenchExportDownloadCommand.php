<?php

namespace App\Console\Commands;

use App\Models\Arquivo;
use App\Models\Exportacao;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Benchmark do gargalo atual de download: S3 → disco (materialização X-Accel).
 *
 * Exemplos:
 *  php artisan mybp:bench-export-download
 *  php artisan mybp:bench-export-download --concurrency=5 --iterations=3
 */
class BenchExportDownloadCommand extends Command
{
    protected $signature = 'mybp:bench-export-download
        {--arquivo= : Nome do arquivo em disco-exportacao}
        {--user= : user_id dono (opcional; usa o da exportação)}
        {--iterations=3 : Repetições sequenciais}
        {--concurrency=1 : Processos paralelos na materialização}
        {--http : Também testa HTTP assinado end-to-end (requer APP_URL alcançável)}';

    protected $description = 'Benchmark de performance do download de exportações (S3→disco / X-Accel)';

    public function handle(): int
    {
        $arquivo = $this->option('arquivo');
        $exportacao = null;

        if ($arquivo) {
            $exportacao = Exportacao::whereArquivo($arquivo)->whereRemovido(false)->first();
        } else {
            $exportacao = Exportacao::query()
                ->where('removido', false)
                ->where('local', 'Carteira Treinamentos')
                ->orderByDesc('id')
                ->first();
        }

        if (!$exportacao) {
            $this->error('Nenhuma exportação encontrada para benchmark.');

            return self::FAILURE;
        }

        $arquivo = $exportacao->arquivo;
        $disk = Storage::disk(Arquivo::DISCO_EXPORTACAO);

        if (!$disk->exists($arquivo)) {
            $this->error("Arquivo não existe no storage: {$arquivo}");

            return self::FAILURE;
        }

        $size = (int) $disk->size($arquivo);
        $iterations = max(1, (int) $this->option('iterations'));
        $concurrency = max(1, (int) $this->option('concurrency'));

        $this->info('=== Bench download exportação ===');
        $this->line("arquivo     : {$arquivo}");
        $this->line('tamanho     : ' . $this->formatBytes($size) . " ({$size} bytes)");
        $this->line('bucket/disk : ' . (config('filesystems.disks.disco-exportacao.bucket') ?: 'local'));
        $this->line("driver      : " . config('filesystems.disks.disco-exportacao.driver'));
        $this->line("iterations  : {$iterations}");
        $this->line("concurrency : {$concurrency}");
        $this->newLine();

        $this->info('1) Materialização sequencial (S3 → disco) — gargalo FPM');
        $seq = $this->benchMaterialize($disk, $arquivo, $iterations);
        $this->table(
            ['métrica', 'valor'],
            [
                ['runs', (string) count($seq['times_ms'])],
                ['min', round(min($seq['times_ms']), 1) . ' ms'],
                ['avg', round(array_sum($seq['times_ms']) / count($seq['times_ms']), 1) . ' ms'],
                ['max', round(max($seq['times_ms']), 1) . ' ms'],
                ['throughput avg', $this->formatBytes((int) ($seq['avg_bps'])) . '/s'],
                ['mem peak delta', $this->formatBytes((int) $seq['mem_peak_delta'])],
                ['mem peak abs', $this->formatBytes((int) $seq['mem_peak_abs'])],
            ]
        );

        if ($concurrency > 1) {
            $this->newLine();
            $this->info("2) Materialização concorrente (x{$concurrency})");
            $par = $this->benchMaterializeConcurrent($disk, $arquivo, $concurrency);
            $this->table(
                ['métrica', 'valor'],
                [
                    ['workers', (string) $concurrency],
                    ['wall clock', round($par['wall_ms'], 1) . ' ms'],
                    ['ok', (string) $par['ok']],
                    ['fail', (string) $par['fail']],
                    ['throughput agregado', $this->formatBytes((int) $par['aggregate_bps']) . '/s'],
                    ['mem peak processo', $this->formatBytes((int) $par['mem_peak_abs'])],
                ]
            );
        }

        if ($this->option('http')) {
            $this->newLine();
            $this->info('3) HTTP assinado end-to-end (APP_URL)');
            $http = $this->benchHttp($exportacao);
            if ($http === null) {
                $this->warn('HTTP bench pulado (falha ao autenticar/assinar).');
            } else {
                $this->table(
                    ['métrica', 'valor'],
                    [
                        ['status', (string) $http['status']],
                        ['ttfb/total', round($http['total_ms'], 1) . ' ms'],
                        ['bytes', $this->formatBytes((int) $http['bytes'])],
                        ['x-accel', $http['accel'] ? 'sim' : 'não/indeterminado'],
                    ]
                );
            }
        }

        $this->newLine();
        $this->comment('Interpretação: o tempo de materialização ≈ tempo em que 1 worker FPM fica ocupado por download.');
        $this->comment('Com X-Accel, após esse tempo o Nginx serve o cliente sem segurar o FPM.');

        return self::SUCCESS;
    }

    /**
     * @return array{times_ms: list<float>, avg_bps: float, mem_peak_delta: int, mem_peak_abs: int}
     */
    private function benchMaterialize($disk, string $arquivo, int $iterations): array
    {
        $dir = storage_path('app/accel-export-bench');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $times = [];
        $memDeltas = [];
        $peakAbs = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $target = $dir . '/bench_' . Str::random(12) . '.bin';
            $memBefore = memory_get_usage(true);
            $peakBefore = memory_get_peak_usage(true);

            $t0 = hrtime(true);
            $source = $disk->readStream($arquivo);
            if (!is_resource($source)) {
                throw new \RuntimeException('readStream falhou');
            }
            $out = fopen($target, 'wb');
            stream_copy_to_stream($source, $out);
            fclose($source);
            fclose($out);
            $elapsedMs = (hrtime(true) - $t0) / 1e6;

            $times[] = $elapsedMs;
            $memDeltas[] = memory_get_usage(true) - $memBefore;
            $peakAbs = max($peakAbs, memory_get_peak_usage(true) - $peakBefore + $peakBefore);

            @unlink($target);
        }

        $size = (int) $disk->size($arquivo);
        $avgMs = array_sum($times) / count($times);
        $avgBps = $avgMs > 0 ? ($size / ($avgMs / 1000)) : 0;

        return [
            'times_ms' => $times,
            'avg_bps' => $avgBps,
            'mem_peak_delta' => max($memDeltas),
            'mem_peak_abs' => memory_get_peak_usage(true),
        ];
    }

    /**
     * @return array{wall_ms: float, ok: int, fail: int, aggregate_bps: float, mem_peak_abs: int}
     */
    private function benchMaterializeConcurrent($disk, string $arquivo, int $concurrency): array
    {
        $dir = storage_path('app/accel-export-bench');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $size = (int) $disk->size($arquivo);
        $ok = 0;
        $fail = 0;

        $t0 = hrtime(true);

        // Concorrência real via processos (pcntl) quando disponível; senão sequencial marcado.
        if (function_exists('pcntl_fork')) {
            $children = [];
            for ($i = 0; $i < $concurrency; $i++) {
                $pid = pcntl_fork();
                if ($pid === -1) {
                    $fail++;
                    continue;
                }
                if ($pid === 0) {
                    try {
                        $target = $dir . '/bench_c_' . getmypid() . '.bin';
                        $source = $disk->readStream($arquivo);
                        $out = fopen($target, 'wb');
                        stream_copy_to_stream($source, $out);
                        fclose($source);
                        fclose($out);
                        @unlink($target);
                        exit(0);
                    } catch (\Throwable) {
                        exit(1);
                    }
                }
                $children[] = $pid;
            }
            foreach ($children as $pid) {
                $status = 0;
                pcntl_waitpid($pid, $status);
                if (pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0) {
                    $ok++;
                } else {
                    $fail++;
                }
            }
        } else {
            $this->warn('pcntl_fork indisponível — rodando concorrência simulada (sequencial).');
            for ($i = 0; $i < $concurrency; $i++) {
                try {
                    $target = $dir . '/bench_s_' . $i . '.bin';
                    $source = $disk->readStream($arquivo);
                    $out = fopen($target, 'wb');
                    stream_copy_to_stream($source, $out);
                    fclose($source);
                    fclose($out);
                    @unlink($target);
                    $ok++;
                } catch (\Throwable) {
                    $fail++;
                }
            }
        }

        $wallMs = (hrtime(true) - $t0) / 1e6;
        $aggregateBps = $wallMs > 0 ? (($size * $ok) / ($wallMs / 1000)) : 0;

        return [
            'wall_ms' => $wallMs,
            'ok' => $ok,
            'fail' => $fail,
            'aggregate_bps' => $aggregateBps,
            'mem_peak_abs' => memory_get_peak_usage(true),
        ];
    }

    /**
     * @return array{status:int,total_ms:float,bytes:int,accel:bool}|null
     */
    private function benchHttp(Exportacao $exportacao): ?array
    {
        $userId = $exportacao->user_id;
        $url = URL::temporarySignedRoute(
            'g.downloadArquivo',
            now()->addMinutes(10),
            ['arquivo' => $exportacao->arquivo]
        );

        // Login via session cookie é complexo aqui; usa HTTP kernel interno.
        auth()->loginUsingId($userId);
        $request = \Illuminate\Http\Request::create($url, 'GET');
        $request->setUserResolver(fn () => auth()->user());

        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $t0 = hrtime(true);
        $response = $kernel->handle($request);
        $elapsedMs = (hrtime(true) - $t0) / 1e6;

        $accel = $response->headers->has('X-Accel-Redirect');
        $bytes = 0;
        if ($accel) {
            $rel = basename((string) $response->headers->get('X-Accel-Redirect'));
            $path = storage_path('app/accel-export/' . rawurldecode($rel));
            if (is_file($path)) {
                $bytes = (int) filesize($path);
            }
        } else {
            $bytes = strlen((string) $response->getContent());
        }

        $kernel->terminate($request, $response);

        return [
            'status' => $response->getStatusCode(),
            'total_ms' => $elapsedMs,
            'bytes' => $bytes,
            'accel' => $accel,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        $abs = abs($bytes);
        if ($abs < 1024) {
            return $bytes . ' B';
        }
        if ($abs < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
