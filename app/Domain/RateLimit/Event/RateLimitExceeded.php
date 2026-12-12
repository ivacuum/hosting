<?php

namespace App\Domain\RateLimit\Event;

readonly class RateLimitExceeded
{
    public function __construct(
        public string $key,
        public int $maxAttempts,
    ) {}
}
