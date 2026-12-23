<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\ValueObjects;

use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;

final readonly class IdentificadorDocumentoAssinatura
{
    private function __construct(
        private ?int $idNumerico,
        private ?string $tokenValor,
    ) {}

    public static function fromMixed(int|string|null $idOrToken): self
    {
        if ($idOrToken === null) {
            throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
        }

        $valor = trim((string) $idOrToken);
        if ($valor === '') {
            throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
        }

        if (ctype_digit($valor)) {
            $id = (int) $valor;
            if ($id <= 0) {
                throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
            }

            return new self($id, null);
        }

        return new self(null, $valor);
    }

    public function isIdNumerico(): bool
    {
        return $this->idNumerico !== null;
    }

    public function id(): ?int
    {
        return $this->idNumerico;
    }

    public function token(): ?string
    {
        return $this->tokenValor;
    }
}
