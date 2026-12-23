<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Exceptions;

use DomainException;

/**
 * Um fluxo de processo seletivo tentou alterar ou duplicar o vínculo (feedback + admissão)
 * de quem já está em admissão ou admitido.
 */
final class VinculoAtivoException extends DomainException
{
    /** @param  list<string>  $camposBloqueados */
    public function __construct(
        string $mensagem,
        public readonly int $feedbackId,
        public readonly string $statusAdmissao,
        public readonly array $camposBloqueados = [],
    ) {
        parent::__construct($mensagem);
    }
}
