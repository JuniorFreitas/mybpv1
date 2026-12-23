<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Enums;

use App\Domain\SaudeOcupacional\Exceptions\PeriodicidadeAsoInvalidaException;

enum UnidadePeriodicidadeAso: string
{
    case ANOS = 'anos';
    case DIAS = 'dias';

    public static function fromInput(string $valor): self
    {
        $normalizado = strtolower(trim($valor));

        return self::tryFrom($normalizado)
            ?? throw new PeriodicidadeAsoInvalidaException('Unidade de periodicidade ASO inválida.');
    }
}
