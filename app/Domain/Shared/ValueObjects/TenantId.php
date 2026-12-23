<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObjects;

use InvalidArgumentException;

/**
 * Identificador imutável de tenant (empresa_id).
 */
final readonly class TenantId
{
    private function __construct(private int $valor) {}

    public static function fromInt(int $valor): self
    {
        if ($valor <= 0) {
            throw new InvalidArgumentException('TenantId deve ser um inteiro positivo.');
        }

        return new self($valor);
    }

    public function valor(): int
    {
        return $this->valor;
    }

    public function equals(self $outro): bool
    {
        return $this->valor === $outro->valor;
    }

    public function __toString(): string
    {
        return (string) $this->valor;
    }
}
