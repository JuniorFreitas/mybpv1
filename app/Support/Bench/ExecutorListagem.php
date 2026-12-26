<?php

namespace App\Support\Bench;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Dispara a listagem pelo HTTP kernel autenticado e coleta tempo, queries, SQL e memória.
 */
final class ExecutorListagem
{
    public function __construct(private readonly Kernel $kernel)
    {
    }

    public function autenticar(User $user): void
    {
        $session = app('session.store');
        if (!$session->isStarted()) {
            $session->start();
        }

        Auth::guard('web')->login($user);
        $session->put(Auth::guard('web')->getName(), $user->getAuthIdentifier());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: int, ms: float, queries: int, sql_ms: float, mem_kb: float, bytes: int, total: int|null}
     */
    public function executar(string $uri, array $payload): array
    {
        if (app()->bound('debugbar')) {
            config(['debugbar.enabled' => false]);
        }

        $session = app('session.store');
        $token = $session->token();
        $payload['_token'] = $token;

        $request = Request::create($uri, 'POST', $payload, [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            'HTTP_X_CSRF_TOKEN' => $token,
        ]);
        $request->setLaravelSession($session);
        $request->headers->set('X-CSRF-TOKEN', $token);

        gc_collect_cycles();
        if (function_exists('memory_reset_peak_usage')) {
            memory_reset_peak_usage();
        }
        $memAntes = memory_get_usage(true);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $inicio = hrtime(true);
        $response = $this->kernel->handle($request);
        $ms = (hrtime(true) - $inicio) / 1e6;
        $this->kernel->terminate($request, $response);

        $log = DB::getQueryLog();
        DB::disableQueryLog();
        DB::flushQueryLog();

        $sqlMs = 0.0;
        foreach ($log as $query) {
            $sqlMs += (float) ($query['time'] ?? 0);
        }

        $conteudo = (string) $response->getContent();
        $json = json_decode($conteudo, true);
        $pico = memory_get_peak_usage(true);

        return [
            'status' => $response->getStatusCode(),
            'ms' => $ms,
            'queries' => count($log),
            'sql_ms' => $sqlMs,
            'mem_kb' => max(0, $pico - $memAntes) / 1024,
            'bytes' => strlen($conteudo),
            'total' => is_array($json) && isset($json['total']) ? (int) $json['total'] : null,
        ];
    }
}
