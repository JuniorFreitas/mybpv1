<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\ValueObjects;

use App\Domain\SaudeOcupacional\Exceptions\DataExameInvalidaException;
use DateTimeImmutable;

final readonly class DataExame
{
    private function __construct(private DateTimeImmutable $data) {}

    public static function fromString(string $valor): self
    {
        $normalizado = trim($valor);

        foreach (['!d/m/Y', '!Y-m-d'] as $formato) {
            $parsed = DateTimeImmutable::createFromFormat($formato, $normalizado);
            $erros = DateTimeImmutable::getLastErrors();
            $semErros = $erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0);

            if ($parsed instanceof DateTimeImmutable && $semErros) {
                return new self($parsed);
            }
        }

        throw new DataExameInvalidaException('Data de realização do exame inválida.');
    }

    public function toImmutable(): DateTimeImmutable
    {
        return $this->data;
    }

    public function formatoBr(): string
    {
        return $this->data->format('d/m/Y');
    }

    public function formatoIso(): string
    {
        return $this->data->format('Y-m-d');
    }
}
