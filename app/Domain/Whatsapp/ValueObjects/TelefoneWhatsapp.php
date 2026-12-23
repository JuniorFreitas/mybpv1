<?php

declare(strict_types=1);

namespace App\Domain\Whatsapp\ValueObjects;

final readonly class TelefoneWhatsapp
{
    private function __construct(private string $digitos) {}

    public static function fromRaw(string $numero): self
    {
        $digitos = preg_replace('/\D+/', '', $numero) ?? '';

        return new self($digitos);
    }

    public function soDigitos(): string
    {
        return $this->digitos;
    }

    public function ehValido(): bool
    {
        return strlen($this->digitos) >= 10;
    }

    public function mascarar(): string
    {
        if (strlen($this->digitos) < 4) {
            return $this->digitos;
        }

        return str_repeat('*', max(0, strlen($this->digitos) - 4)).substr($this->digitos, -4);
    }
}
