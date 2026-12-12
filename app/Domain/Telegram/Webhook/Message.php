<?php

namespace App\Domain\Telegram\Webhook;

use Carbon\CarbonImmutable;

readonly class Message
{
    public function __construct(
        public int $id,
        public User $from,
        public CarbonImmutable $date,
        public string|null $text,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            $payload['message_id'],
            User::fromArray($payload['from']),
            CarbonImmutable::createFromTimestamp($payload['date']),
            $payload['text'] ?? null,
        );
    }

    public function hasStartParameter(): bool
    {
        return $this->text !== null
            && str_starts_with($this->text, '/start ');
    }

    public function startParameter(): string|null
    {
        if (!$this->hasStartParameter()) {
            return null;
        }

        return mb_substr($this->text, 7);
    }
}
