<?php

namespace App\Domain\Telegram\Action;

use App\Domain\Config;
use App\Domain\Telegram\Job\SendTelegramMessageJob;

class NotifyAdminViaTelegramAction
{
    public function execute(string $text): void
    {
        $chatId = Config::TelegramAdminId->get();

        if (!$chatId) {
            return;
        }

        if (app()->isLocal()) {
            $text = "\xF0\x9F\x9A\xA7 local\n{$text}";
        }

        SendTelegramMessageJob::dispatch($chatId, $text, true);
    }
}
