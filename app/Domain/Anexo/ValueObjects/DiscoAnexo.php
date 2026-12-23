<?php

declare(strict_types=1);

namespace App\Domain\Anexo\ValueObjects;

use InvalidArgumentException;

/**
 * Identificador de disco de armazenamento de anexos.
 */
final readonly class DiscoAnexo
{
    private const DISCO_PUBLICO = 'public';

    private function __construct(private string $valor) {}

    public static function fromString(string $disco): self
    {
        $normalizado = trim($disco);

        if ($normalizado === '' || preg_match('/^[a-z0-9][a-z0-9._-]*$/i', $normalizado) !== 1) {
            throw new InvalidArgumentException('Disco de anexo inválido.');
        }

        return new self($normalizado);
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function ehDiscoPublico(): bool
    {
        return $this->valor === self::DISCO_PUBLICO;
    }

    public function equals(self $outro): bool
    {
        return $this->valor === $outro->valor;
    }
}
