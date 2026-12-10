<?php

namespace App\Http\Controllers;

use App\Models\Exportacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    private const ACCEL_DIR = 'accel-export';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        return view('home');
    }

    public function dashboard()
    {
        $empresa = auth()->user()->empresa_id;
        return view('g.dashboard.index', compact('empresa'));
    }

    public function concordarTermos()
    {
        auth()->user()->update(['termos' => true]);
        return response()->json([], 201);
    }

    public function saveToken(Request $request)
    {
        auth()->user()->update(['device_token' => $request->token]);

        return response()->json(['token saved successfully.']);
    }

    public function downloads()
    {
        $ttlMinutos = $this->ttlDownloadAssinadoMinutos();

        $downloads = auth()->user()->Exportacoes()->get()->map(function (Exportacao $item) use ($ttlMinutos) {
            $item->setAttribute(
                'url_download',
                URL::temporarySignedRoute(
                    'g.downloadArquivo',
                    now()->addMinutes($ttlMinutos),
                    ['arquivo' => $item->arquivo]
                )
            );

            return $item;
        });

        return response()->json($downloads);
    }

    public function downloadArquivo($arquivo)
    {
        $userId = auth()->id();
        $dono = Exportacao::whereArquivo($arquivo)->whereUserId($userId)->first();
        if (!$dono) {
            abort(404);
        }

        $disco = 'disco-exportacao';
        $disk = Storage::disk($disco);
        $nomeArquivo = basename((string) $arquivo);
        $contentType = $this->contentTypeExportacao($nomeArquivo) ?? 'application/octet-stream';
        $disposition = 'attachment; filename="' . str_replace('"', '', $nomeArquivo) . '"';

        try {
            // Local: stream direto pelo PHP (dev sem S3).
            if (config("filesystems.disks.{$disco}.driver") === 'local') {
                return $disk->download($arquivo, $nomeArquivo, [
                    'Content-Type' => $contentType,
                ]);
            }

            // S3 + X-Accel: materializa em disco via stream (baixa RAM) e Nginx entrega.
            // FPM não fica preso na velocidade do browser do cliente.
            $this->purgeAccelAntigos();

            $token = Str::random(40);
            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $nomeArquivo) ?: 'download.bin';
            $localRel = $token . '_' . $safeName;
            $localAbs = storage_path('app/' . self::ACCEL_DIR . '/' . $localRel);

            if (!is_dir(dirname($localAbs))) {
                mkdir(dirname($localAbs), 0755, true);
            }

            $source = $disk->readStream($arquivo);
            if ($source === false || $source === null) {
                throw new \RuntimeException('Falha ao abrir stream do arquivo no storage');
            }

            $target = fopen($localAbs, 'wb');
            if ($target === false) {
                if (is_resource($source)) {
                    fclose($source);
                }
                throw new \RuntimeException('Falha ao criar arquivo temporário para X-Accel');
            }

            try {
                stream_copy_to_stream($source, $target);
            } finally {
                if (is_resource($source)) {
                    fclose($source);
                }
                if (is_resource($target)) {
                    fclose($target);
                }
            }

            if (!is_file($localAbs) || filesize($localAbs) === 0) {
                @unlink($localAbs);
                throw new \RuntimeException('Arquivo temporário de exportação vazio ou ausente');
            }

            return response('', 200, [
                'Content-Type' => $contentType,
                'Content-Disposition' => $disposition,
                'Content-Length' => (string) filesize($localAbs),
                'X-Accel-Redirect' => '/internal-export-files/' . rawurlencode($localRel),
                'X-Accel-Buffering' => 'no',
            ]);
        } catch (\Throwable $e) {
            Log::error('DOWNLOAD_EXPORT_FAILED', [
                'user_id' => $userId,
                'arquivo' => $arquivo,
                'bucket' => config("filesystems.disks.{$disco}.bucket"),
                'driver' => config("filesystems.disks.{$disco}.driver"),
                'error' => $e->getMessage(),
            ]);
            abort(404);
        }
    }

    /**
     * Remove arquivos X-Accel com mais de 15 minutos (best-effort).
     */
    private function purgeAccelAntigos(): void
    {
        $dir = storage_path('app/' . self::ACCEL_DIR);
        if (!is_dir($dir)) {
            return;
        }

        $limite = time() - 900;
        foreach (glob($dir . '/*') ?: [] as $path) {
            if (is_file($path) && filemtime($path) < $limite) {
                @unlink($path);
            }
        }
    }

    private function ttlDownloadAssinadoMinutos(): int
    {
        return max(5, (int) config('filesystems.s3_temporary_url_ttl_minutes', 60));
    }

    private function contentTypeExportacao(string $nomeArquivo): ?string
    {
        $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv' => 'text/csv; charset=UTF-8',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain; charset=UTF-8',
            default => null,
        };
    }

}
