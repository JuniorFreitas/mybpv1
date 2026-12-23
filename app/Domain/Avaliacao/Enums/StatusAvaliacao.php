<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao\Enums;

enum StatusAvaliacao: string
{
    case AGUARDANDO_INICIO = 'Aguardando Inicio';
    case ABERTA = 'Aberta';
    case ENCERRADA = 'Encerrada';

    public function podeSerReaberta(): bool
    {
        return match ($this) {
            self::ENCERRADA, self::AGUARDANDO_INICIO => true,
            self::ABERTA => false,
        };
    }
}
