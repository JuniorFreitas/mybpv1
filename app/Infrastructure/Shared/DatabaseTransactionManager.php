<?php

declare(strict_types=1);

namespace App\Infrastructure\Shared;

use App\Domain\Shared\Contracts\TransactionManager;
use Illuminate\Support\Facades\DB;

/**
 * Implementação Eloquent/DB para transações atômicas.
 */
final class DatabaseTransactionManager implements TransactionManager
{
    public function executar(callable $callback): mixed
    {
        return DB::transaction(static fn () => $callback());
    }
}
