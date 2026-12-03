<?php

namespace App\Domain\IntegrationHub\Contracts;

interface OutboxPublisherInterface
{
    /**
     * Publica payload mínimo de execução (schema_version=1, sem credenciais/PII) na fila assíncrona.
     *
     * @param  array<string, mixed>  $payload
     * @return string Identificador da mensagem publicada (MessageId)
     */
    public function publish(array $payload): string;
}
