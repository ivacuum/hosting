<?php

namespace Tests\Feature;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Telegram\Api\TelegramApiFake;
use App\Domain\Telegram\Factory\LinkRequestFactory;
use App\Domain\Telegram\TelegramUpdateCallbackQueryFactory;
use App\Domain\Telegram\TelegramUpdateFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use DatabaseTransactions;

    public function testCallbackQueryPhotoOnMap(): void
    {
        \Http::fake(TelegramApiFake::answerCallbackQuery());

        $photo = PhotoFactory::new()
            ->withPoint(10, 20)
            ->withTrip()
            ->create();

        $response = $this->postWebhook(
            TelegramUpdateCallbackQueryFactory::new()
                ->withData("photoOnMap:{$photo->id}")
                ->make()
        );

        $response->assertOk();

        $this->assertSame(1, $response->json('chat_id'));
        $this->assertSame('10', $response->json('latitude'));
        $this->assertSame('20', $response->json('longitude'));
        $this->assertSame(1, $response->json('reply_to_message_id'));
        $this->assertSame('sendLocation', $response->json('method'));

        \Http::assertSentCount(1);
    }

    public function testCallbackQueryPhotoOnMapDeletedPhoto(): void
    {
        \Http::fake(TelegramApiFake::answerCallbackQuery());
        \Storage::fake('photos');

        $photo = PhotoFactory::new()
            ->withPoint(10, 20)
            ->withTrip()
            ->withUser()
            ->create();

        $photo->delete();

        $this
            ->postWebhook(
                TelegramUpdateCallbackQueryFactory::new()
                    ->withData("photoOnMap:{$photo->id}")
                    ->make()
            )
            ->assertOk()
            ->assertExactJson([
                'method' => 'answerCallbackQuery',
                'callback_query_id' => 'callback-query-1',
                'text' => 'Местоположение этой фотографии больше недоступно.',
            ]);

        \Http::assertNothingSent();
    }

    public function testCallbackQueryPhotoOnMapUnpublishedPhoto(): void
    {
        \Http::fake(TelegramApiFake::answerCallbackQuery());

        $photo = PhotoFactory::new()
            ->hidden()
            ->withPoint(10, 20)
            ->withTrip()
            ->withUser()
            ->create();

        $this
            ->postWebhook(
                TelegramUpdateCallbackQueryFactory::new()
                    ->withData("photoOnMap:{$photo->id}")
                    ->make()
            )
            ->assertOk()
            ->assertExactJson([
                'method' => 'answerCallbackQuery',
                'callback_query_id' => 'callback-query-1',
                'text' => 'Местоположение этой фотографии больше недоступно.',
            ]);

        \Http::assertNothingSent();
    }

    public function testCallbackQueryPhotoOnMapWithoutCoordinates(): void
    {
        \Http::fake(TelegramApiFake::answerCallbackQuery());

        $photo = PhotoFactory::new()
            ->withPoint('', '')
            ->withTrip()
            ->withUser()
            ->create();

        $this
            ->postWebhook(
                TelegramUpdateCallbackQueryFactory::new()
                    ->withData("photoOnMap:{$photo->id}")
                    ->make()
            )
            ->assertOk()
            ->assertExactJson([
                'method' => 'answerCallbackQuery',
                'callback_query_id' => 'callback-query-1',
                'text' => 'Местоположение этой фотографии больше недоступно.',
            ]);

        \Http::assertNothingSent();
    }

    public function testMessageWithoutTextIsIgnored(): void
    {
        $payload = TelegramUpdateFactory::new()->make();
        unset($payload['message']['text']);

        $this->postWebhook($payload)
            ->assertOk()
            ->assertExactJson([]);
    }

    public function testPhotoCommand(): void
    {
        PhotoFactory::new()
            ->withPoint(10, 20)
            ->withTrip()
            ->create();

        $response = $this->postWebhook(
            TelegramUpdateFactory::new()
                ->photo()
                ->make()
        );

        $this->assertArrayHasKey('photo', $response->json());
        $this->assertSame(1, $response->json('chat_id'));
        $this->assertSame('sendPhoto', $response->json('method'));
    }

    public function testStartCommand(): void
    {
        $response = $this->postWebhook(
            TelegramUpdateFactory::new()
                ->start()
                ->make()
        );

        $this->assertSame('Рановато вы на огонек, потому что инструкций по боту еще нет. Предлагаю в качестве развлечения посмотреть случайную фотографию /photo.', $response->json('text'));
        $this->assertSame(1, $response->json('chat_id'));
        $this->assertSame('sendMessage', $response->json('method'));
    }

    public function testStartCommandWithParameter(): void
    {
        Event::fake(\App\Events\Stats\TelegramAccountLinked::class);

        $linkRequest = LinkRequestFactory::new()
            ->withToken('test')
            ->withUser()
            ->create();

        $response = $this->postWebhook(
            TelegramUpdateFactory::new()
                ->deeplink('test')
                ->make()
        );

        Event::assertDispatched(\App\Events\Stats\TelegramAccountLinked::class);

        $this->assertSame('Запомнили ваш аккаунт. Теперь вы можете получать уведомления от сайта прямо в этот диалог.', $response->json('text'));
        $this->assertSame(1, $response->json('chat_id'));
        $this->assertSame('sendMessage', $response->json('method'));

        $this->assertSame(1, $linkRequest->user->telegram_id);
        $this->assertNotNull($linkRequest->user->telegram_linked_at);
        $this->assertModelMissing($linkRequest);
    }

    public function testStartCommandWithParameterLinkRequestNotFound(): void
    {
        $response = $this->postWebhook(
            TelegramUpdateFactory::new()
                ->deeplink('test')
                ->make()
        );

        $this->assertSame('Не удалось найти ваш запрос на привязку аккаунта. Пожалуйста, повторите попытку на сайте.', $response->json('text'));
        $this->assertSame(1, $response->json('chat_id'));
        $this->assertSame('sendMessage', $response->json('method'));
    }

    public function testStartCommandWithSecret(): void
    {
        config(['services.telegram.webhook_secret_token' => 'webhook-secret']);

        $this
            ->postJson(
                'telegram/webhook',
                TelegramUpdateFactory::new()
                    ->start()
                    ->make(),
                ['X-Telegram-Bot-Api-Secret-Token' => 'webhook-secret']
            )
            ->assertOk()
            ->assertJsonPath('method', 'sendMessage');
    }

    #[TestWith(['webhook-secret', 'wrong-secret'], 'Mismatched secret')]
    #[TestWith(['webhook-secret', null], 'Missing header')]
    #[TestWith([null, null], 'Unconfigured secret')]
    #[TestWith(['', ''], 'Empty secret')]
    public function testUnauthorizedWebhookRejectedBeforePayloadParsing(string|null $expectedToken, string|null $providedToken): void
    {
        config(['services.telegram.webhook_secret_token' => $expectedToken]);

        if ($providedToken !== null) {
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', $providedToken);
        }

        $this
            ->postJson('telegram/webhook', ['message' => ['chat' => ['id' => 'invalid']]])
            ->assertForbidden();
    }

    public function testUnhandledCallbackQueryAcknowledged(): void
    {
        \Http::fake(TelegramApiFake::answerCallbackQuery());

        $this
            ->postWebhook(
                TelegramUpdateCallbackQueryFactory::new()
                    ->withData('unknown:1')
                    ->make()
            )
            ->assertOk()
            ->assertExactJson([
                'method' => 'answerCallbackQuery',
                'callback_query_id' => 'callback-query-1',
            ]);

        \Http::assertNothingSent();
    }

    private function postWebhook(array $payload): TestResponse
    {
        return $this->postJson(
            'telegram/webhook',
            $payload,
            ['X-Telegram-Bot-Api-Secret-Token' => 'test-telegram-webhook-secret'],
        );
    }
}
