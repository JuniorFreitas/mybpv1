<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Enums;

use App\Domain\Recrutamento\Exceptions\DecisaoRequisicaoVagaInvalidaException;

enum DecisaoRequisicaoVaga: string
{
    case APROVADO = 'aprovado';
    case REPROVADO = 'reprovado';

    public static function fromInput(?string $valor): self
    {
        $normalizado = strtolower(trim((string) $valor));

        return self::tryFrom($normalizado)
            ?? throw new DecisaoRequisicaoVagaInvalidaException('Selecione Aprovar ou Reprovar.');
    }
}
