<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Enums;

use App\Domain\Movimentacao\Exceptions\StatusAprovacaoInvalidoException;

enum StatusAprovacao: string
{
    case APROVADO = 'aprovado';
    case REPROVADO = 'reprovado';

    public static function tryFromInput(?string $valor): ?self
    {
        if ($valor === null) {
            return null;
        }

        $normalizado = mb_strtolower(trim($valor));

        return self::tryFrom($normalizado);
    }

    public static function fromInput(?string $valor): self
    {
        $status = self::tryFromInput($valor);

        if ($status === null) {
            throw new StatusAprovacaoInvalidoException('Status de aprovação inválido.');
        }

        return $status;
    }
}
