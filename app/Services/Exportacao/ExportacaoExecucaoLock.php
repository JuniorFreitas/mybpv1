<?php

namespace App\Services\Exportacao;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\Repository;

/**
 * Impede que a mesma exportação rode em paralelo (redelivery da fila ou execução duplicada).
 *
 * O TTL deve ser igual ao timeout do job: um job vivo termina (ou é morto) dentro dele,
 * e o lock expira antes de a fila liberar a tentativa seguinte (retry_after).
 */
final class ExportacaoExecucaoLock
{
    public function __construct(private readonly Repository $cache)
    {
    }

    /**
     * Retorna o lock se conseguiu adquiri-lo; null se outra execução já o detém.
     */
    public function tentar(string $chave, int $ttlSegundos): ?Lock
    {
        $lock = $this->cache->lock('exportacao_execucao:' . $chave, $ttlSegundos);

        return $lock->get() ? $lock : null;
    }
}
