<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Enums;

use App\Domain\Admissao\Exceptions\DecisaoCartaOfertaInvalidaException;

enum DecisaoRhCartaOferta: string
{
    case ACEITO_RH = 'Aceito pelo RH';
    case RECUSADO_RH = 'Recusado pelo RH';

    public static function fromInput(?string $valor): self
    {
        $normalizado = trim((string) $valor);

        return self::tryFrom($normalizado)
            ?? throw new DecisaoCartaOfertaInvalidaException('Decisão do RH inválida para a carta oferta.');
    }
}
