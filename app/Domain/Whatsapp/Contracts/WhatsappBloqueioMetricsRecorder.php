<?php

declare(strict_types=1);

namespace App\Domain\Whatsapp\Contracts;

interface WhatsappBloqueioMetricsRecorder
{
    /**
     * @param  array<string, mixed>  $contexto
     */
    public function registrar(string $motivo, ?int $empresaId = null, array $contexto = []): void;
}
