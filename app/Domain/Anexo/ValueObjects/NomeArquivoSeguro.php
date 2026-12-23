<?php

declare(strict_types=1);

namespace App\Domain\Anexo\ValueObjects;

use App\Domain\Anexo\Exceptions\NomeArquivoInvalidoException;

/**
 * Nome/path sanitizado de anexo em storage, protegido contra path traversal e null bytes.
 */
final readonly class NomeArquivoSeguro
{
    private function __construct(private string $valor) {}

    public static function fromString(string $bruto): self
    {
        if (str_contains($bruto, "\0")) {
            throw new NomeArquivoInvalidoException('Nome de arquivo inválido.');
        }

        $normalizado = ltrim(str_replace('\\', '/', $bruto), '/');

        if (
            $normalizado === ''
            || str_contains($normalizado, '..')
            || preg_match('/[\x00-\x1F\x7F]/', $normalizado) === 1
        ) {
            throw new NomeArquivoInvalidoException('Nome de arquivo inválido.');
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
