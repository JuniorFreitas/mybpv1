<?php

namespace App\Infrastructure\Shared\Queue;

use App\Domain\Shared\Contracts\TenantContext;
use Closure;

/**
 * E2-07 (etapa 6) — roda o job na empresa dele: o escopo de empresa filtra e o observer grava essa
 * empresa, sem `auth()->login()` e sem `withoutGlobalScopes()` + filtro à mão.
 *
 *     public function middleware(): array
 *     {
 *         return [new NaEmpresa($this->empresaId)];
 *     }
 */
final class NaEmpresa
{
    public function __construct(private readonly int $empresaId) {}

    public function handle(object $job, Closure $next): mixed
    {
        return app(TenantContext::class)->executarNaEmpresa($this->empresaId, fn () => $next($job));
    }
}
