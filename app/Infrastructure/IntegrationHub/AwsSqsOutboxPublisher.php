<?php

namespace App\Infrastructure\IntegrationHub;

use App\Domain\IntegrationHub\Contracts\OutboxPublisherInterface;
use Aws\Sqs\SqsClient;
use RuntimeException;

final class AwsSqsOutboxPublisher implements OutboxPublisherInterface
{
    private ?SqsClient $client;

    public function __construct(?SqsClient $client = null)
    {
        $this->client = $client;
    }

    public function publish(array $payload): string
    {
        $queueUrl = (string) config('integration_hub.aws.sqs_queue_url', '');
        if ($queueUrl === '') {
            throw new RuntimeException('INTEGRATION_HUB_SQS_QUEUE_URL não configurada.');
        }

        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        $result = $this->sqs()->sendMessage([
            'QueueUrl' => $queueUrl,
            'MessageBody' => $body,
            'MessageAttributes' => [
                'schema_version' => [
                    'DataType' => 'Number',
                    'StringValue' => (string) ($payload['schema_version'] ?? 1),
                ],
                'provider' => [
                    'DataType' => 'String',
                    'StringValue' => (string) ($payload['provider'] ?? ''),
                ],
                'operation' => [
                    'DataType' => 'String',
                    'StringValue' => (string) ($payload['operation'] ?? ''),
                ],
            ],
        ]);

        return (string) ($result->get('MessageId') ?? '');
    }

    private function sqs(): SqsClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $options = [
            'version' => 'latest',
            'region' => (string) config('integration_hub.aws.region', 'us-east-1'),
        ];

        $endpoint = config('integration_hub.aws.endpoint');
        if (is_string($endpoint) && trim($endpoint) !== '') {
            $options['endpoint'] = $endpoint;
        }

        return $this->client = new SqsClient($options);
    }
}
