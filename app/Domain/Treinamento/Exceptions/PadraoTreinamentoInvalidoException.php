<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\Exceptions;

use DomainException;

final class PadraoTreinamentoInvalidoException extends DomainException
{
    public function __construct(string $mensagem, public readonly string $campo)
    {
        parent::__construct($mensagem);
    }
}
