<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\ValueObjects;

use App\Domain\SaudeOcupacional\Enums\UnidadePeriodicidadeAso;
use App\Domain\SaudeOcupacional\Exceptions\PeriodicidadeAsoInvalidaException;
use DateTimeImmutable;

final readonly class PeriodicidadeAso
{
    private function __construct(
        private UnidadePeriodicidadeAso $unidade,
        private int $valor,
    ) {}

    public static function from(UnidadePeriodicidadeAso $unidade, int $valor): self
    {
        if ($valor < 1) {
            throw new PeriodicidadeAsoInvalidaException('O valor da periodicidade ASO deve ser maior ou igual a 1.');
        }

        return new self($unidade, $valor);
    }

    public static function padrao(): self
    {
        return new self(UnidadePeriodicidadeAso::ANOS, 1);
    }

    public function calcularDataVencimento(DateTimeImmutable $dataRealizacao): DateTimeImmutable
    {
        if ($this->unidade === UnidadePeriodicidadeAso::DIAS) {
            return $dataRealizacao->modify("+{$this->valor} days");
        }

        return $dataRealizacao->modify("+{$this->valor} years")->modify('-1 day');
    }

    public function unidade(): UnidadePeriodicidadeAso
    {
        return $this->unidade;
    }

    public function valor(): int
    {
        return $this->valor;
    }
}
