<?php

namespace App\Infrastructure\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\OutboxPublisherInterface;
use Illuminate\Support\Str;

/**
 * Publicador local em memória para desenvolvimento e testes sem AWS SQS.
 */
final class InMemoryOutboxPublisher implements OutboxPublisherInterface
{
    /** @var array<int, array{message_id: string, payload: array<string, mixed>}> */
    public array $published = [];

    public function publish(array $payload): string
    {
        $messageId = (string) Str::uuid();
        $this->published[] = [
            'message_id' => $messageId,
            'payload' => $payload,
        ];

        return $messageId;
    }

    public function reset(): void
    {
        $this->published = [];
    }
}
