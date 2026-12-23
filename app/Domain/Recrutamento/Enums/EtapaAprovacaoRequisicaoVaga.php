<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Enums;

enum EtapaAprovacaoRequisicaoVaga: string
{
    case GESTOR = 'gestor';
    case EXTRA = 'extra';
    case RH = 'rh';
}
