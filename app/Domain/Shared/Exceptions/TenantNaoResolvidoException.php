<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Lançada quando não é possível determinar o tenant ativo no contexto de execução.
 */
final class TenantNaoResolvidoException extends RuntimeException {}
