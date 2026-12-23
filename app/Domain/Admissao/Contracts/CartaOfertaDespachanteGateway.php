<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Contracts;

use App\Domain\Shared\ValueObjects\TenantId;

interface CartaOfertaDespachanteGateway
{
    public function despacharEnvioAssinatura(TenantId $tenantId, int $cartaOfertaId, int $usuarioId): void;

    public function sincronizarSgiSeNecessario(mixed $payloadSgi): void;

    public function notificarPosAceiteRh(TenantId $tenantId, int $cartaOfertaId, int $usuarioId): void;
}
