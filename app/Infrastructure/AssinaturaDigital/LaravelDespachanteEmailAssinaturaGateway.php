<?php

declare(strict_types=1);

namespace App\Infrastructure\AssinaturaDigital;

use App\Domain\AssinaturaDigital\Contracts\DespachanteEmailAssinaturaGateway;
use App\Jobs\AssinaturaDigital\JobEnvioEmailAssinatura;

final class LaravelDespachanteEmailAssinaturaGateway implements DespachanteEmailAssinaturaGateway
{
    public function despacharReenvio(int $documentoId): void
    {
        JobEnvioEmailAssinatura::dispatch($documentoId);
    }
}
