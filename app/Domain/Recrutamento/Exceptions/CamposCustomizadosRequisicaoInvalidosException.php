<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Exceptions;

use DomainException;

class CamposCustomizadosRequisicaoInvalidosException extends DomainException
{
    /**
     * @param  array<string, list<string>>  $erros
     */
    public function __construct(
        private readonly array $erros,
        string $message = 'Erro ao Solicitar Vaga',
    ) {
        parent::__construct($message);
    }

    /**
     * @return array<string, list<string>>
     */
    public function erros(): array
    {
        return $this->erros;
    }
}
