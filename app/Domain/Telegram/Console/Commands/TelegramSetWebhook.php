<?php

namespace App\Domain\Telegram\Console\Commands;

use App\Console\Commands\Command;
use App\Domain\Config;
use App\Domain\Telegram\Api\TelegramClient;
use App\Domain\Telegram\Api\TelegramResponse;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Signature('telegram:set-webhook {host?}')]
#[Description('Set webhook address')]
class TelegramSetWebhook extends Command
{
    public function handle(TelegramClient $telegram): int
    {
        $secretToken = Config::TelegramWebhookSecretToken->get();

        if (!is_string($secretToken) || $secretToken === '') {
            $this->error('TELEGRAM_WEBHOOK_SECRET_TOKEN is not set.');

            return self::FAILURE;
        }

        $endpoint = $this->endpoint($this->argument('host'));
        $response = $telegram->setWebhook($endpoint, $secretToken);

        if ($response instanceof TelegramResponse && $response->successful) {
            $this->info("Webhook set: {$endpoint}");

            return self::SUCCESS;
        }

        $this->error('Failed to set webhook.');

        return self::FAILURE;
    }

    private function endpoint(string|null $host): string
    {
        if ($host === null) {
            return action(TelegramWebhookController::class);
        }

        return $host . action(TelegramWebhookController::class, absolute: false);
    }
}
