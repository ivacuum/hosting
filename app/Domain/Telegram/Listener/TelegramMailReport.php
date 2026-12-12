<?php

namespace App\Domain\Telegram\Listener;

use App\Domain\Telegram\Action\NotifyAdminViaTelegramAction;
use App\Events\MailReported;

class TelegramMailReport
{
    public function __construct(private NotifyAdminViaTelegramAction $notifyAdminViaTelegram) {}

    public function handle(MailReported $event): void
    {
        $email = $event->email;

        $text = "Жалоба на письмо {$email->id} от {$email->to}";

        $this->notifyAdminViaTelegram->execute($text);
    }
}
