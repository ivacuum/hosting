<?php

namespace App\Domain\Telegram\Webhook;

readonly class CallbackQuery
{
    public function __construct(
        public string $id,
        public string $data,
        public User $from,
        public Message $message,
    ) {}

    public static function fromArray(array $payload): self
    {
        return new self(
            $payload['id'],
            $payload['data'],
            User::fromArray($payload['from']),
            Message::fromArray($payload['message']),
        );
    }
}
