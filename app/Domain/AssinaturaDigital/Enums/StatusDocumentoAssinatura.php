<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Enums;

enum StatusDocumentoAssinatura: string
{
    case RASCUNHO = 'rascunho';
    case ENVIADO = 'enviado';
    case EM_ASSINATURA = 'em_assinatura';
    case CONCLUIDO = 'concluido';
    case EXPIRADO = 'expirado';
    case CANCELADO = 'cancelado';

    public function podeSerCancelado(): bool
    {
        return match ($this) {
            self::RASCUNHO, self::EM_ASSINATURA => true,
            self::ENVIADO, self::CONCLUIDO, self::EXPIRADO, self::CANCELADO => false,
        };
    }

    public function podeReenviarEmail(): bool
    {
        return $this === self::EM_ASSINATURA;
    }

    public function podeBaixarAssinado(): bool
    {
        return $this === self::CONCLUIDO;
    }
}
