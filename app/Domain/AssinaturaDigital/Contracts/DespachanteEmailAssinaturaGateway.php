<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Contracts;

interface DespachanteEmailAssinaturaGateway
{
    public function despacharReenvio(int $documentoId): void;
}
