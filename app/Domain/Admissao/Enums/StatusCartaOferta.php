<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Enums;

enum StatusCartaOferta: string
{
    case PENDENTE_ANEXO = 'Pendente Anexo';
    case AGUARDANDO_RH = 'Aguardando RH';
    case ACEITO_RH = 'Aceito pelo RH';
    case RECUSADO_RH = 'Recusado pelo RH';
    case RECUSADO_CANDIDATO = 'Recusado pelo candidato';
    case EXPIRADO = 'Expirado';
}
