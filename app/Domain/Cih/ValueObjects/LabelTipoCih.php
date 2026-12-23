<?php

declare(strict_types=1);

namespace App\Domain\Cih\ValueObjects;

use App\Domain\Cih\Exceptions\LabelTipoCihInvalidoException;

final readonly class LabelTipoCih
{
    private const MAX_LENGTH = 250;

    private function __construct(private string $valor) {}

    public static function fromString(string $valor): self
    {
        $normalizado = trim($valor);

        if ($normalizado === '') {
            throw new LabelTipoCihInvalidoException('O rótulo do tipo de CIH não pode ser vazio.');
        }

        if (mb_strlen($normalizado) > self::MAX_LENGTH) {
            throw new LabelTipoCihInvalidoException(
                sprintf('O rótulo do tipo de CIH deve ter no máximo %d caracteres.', self::MAX_LENGTH)
            );
        }

        return new self($normalizado);
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function equals(self $outro): bool
    {
        return $this->valor === $outro->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
