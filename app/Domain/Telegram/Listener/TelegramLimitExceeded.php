<?php

namespace App\Domain\Telegram\Listener;

use App\Domain\RateLimit\Event\RateLimitExceeded;
use App\Domain\Telegram\Action\NotifyAdminViaTelegramAction;

class TelegramLimitExceeded
{
    public function __construct(private NotifyAdminViaTelegramAction $notifyAdminViaTelegram) {}

    public function handle(RateLimitExceeded $event): void
    {
        $text = "\xE2\x9A\xA0\xEF\xB8\x8F Превышен лимит {$event->maxAttempts}, {$event->key}";

        $this->notifyAdminViaTelegram->execute($text);
    }
}
