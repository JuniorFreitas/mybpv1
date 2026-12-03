<?php

namespace App\Domain\IntegrationHub\Exceptions;

use RuntimeException;

class IntegrationHubException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'INTEGRATION_HUB_ERROR',
        public readonly int $httpStatus = 422,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }
}
