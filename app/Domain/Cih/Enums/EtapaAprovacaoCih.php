<?php

declare(strict_types=1);

namespace App\Domain\Cih\Enums;

enum EtapaAprovacaoCih: string
{
    case GESTOR = 'gestor';
    case RH = 'rh';
}
