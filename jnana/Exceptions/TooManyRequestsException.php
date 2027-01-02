<?php

declare(strict_types=1);

namespace Jnana\Exceptions;

class TooManyRequestsException extends HttpException
{
    protected int $statusCode = 429;

    public function __construct(
        string $message = 'Too many requests. Please wait before trying again.',
        private readonly int $retryAfter = 60
    ) {
        parent::__construct($message);
    }

    /** Seconds until the next try is allowed. */
    public function getRetryAfter(): int
    {
        return max(1, $this->retryAfter);
    }
}
