<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao\ValueObjects;

use App\Domain\Avaliacao\Exceptions\MotivoProrrogacaoInvalidoException;

final readonly class MotivoProrrogacaoAvaliacao
{
    public const MIN_CARACTERES = 10;

    private function __construct(private string $valor) {}

    public static function fromString(string $motivo): self
    {
        $limpo = trim($motivo);

        if ($limpo === '') {
            throw new MotivoProrrogacaoInvalidoException('Informe o motivo da reabertura/prorrogação.');
        }

        if (mb_strlen($limpo) < self::MIN_CARACTERES) {
            throw new MotivoProrrogacaoInvalidoException('O motivo deve ter pelo menos 10 caracteres.');
        }

        return new self($limpo);
    }

    public function valor(): string
    {
        return $this->valor;
    }
}
