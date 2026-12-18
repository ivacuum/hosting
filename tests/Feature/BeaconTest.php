<?php

namespace Tests\Feature;

use App\Events\Stats;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BeaconTest extends TestCase
{
    use DatabaseTransactions;

    public function testBrowserPayloadWithCsrfTokenIsAccepted(): void
    {
        Event::fake(Stats\YoutubeOpened::class);

        $payload = $this->payload([['event' => 'YoutubeOpened']]);
        $payload['_token'] = csrf_token();

        $this->post('js/beacon', $payload)
            ->assertNoContent();

        Event::assertDispatched(Stats\YoutubeOpened::class);
    }

    public function testEmptyEvent(): void
    {
        $this->post('js/beacon', $this->payload([['event' => '']]))
            ->assertInvalid(['events.0.event' => 'обязательно для заполнения']);
    }

    public function testEveryPayload(): void
    {
        Event::fake([
            Stats\YoutubeOpened::class,
            Stats\NewsViewed::class,
            Stats\TorrentViewed::class,
            Stats\Photo2000Viewed::class,
        ]);

        $payload = $this->payload([
            ['event' => 'YoutubeOpened'],
            ['event' => 'NewsViewed', 'id' => 123],
            ['event' => 'TorrentViewed', 'id' => 456],
            ['event' => 'Photo2000Viewed', 'slug' => '/prague.2017.05/IMG_0128.jpg'],
        ]);

        $this->post('js/beacon', $payload)
            ->assertNoContent();

        Event::assertDispatched(Stats\YoutubeOpened::class);
        Event::assertDispatched(Stats\NewsViewed::class, static fn (Stats\NewsViewed $event) => $event->id === 123);
        Event::assertDispatched(Stats\TorrentViewed::class, static fn (Stats\TorrentViewed $event) => $event->id === 456);
        Event::assertDispatched(Stats\Photo2000Viewed::class, static fn (Stats\Photo2000Viewed $event) => $event->slug === 'prague.2017.05/IMG_0128.jpg');
    }

    public function testInvalidPayload(): void
    {
        $this->post('js/beacon', $this->payload(['bogus' => 'is real']))
            ->assertInvalid(['events.bogus.event' => 'обязательно для заполнения']);
    }

    public function testInvalidPayloadNoEvents(): void
    {
        $this->post('js/beacon', ['bogus' => 'is real'])
            ->assertInvalid(['events' => 'обязательно для заполнения']);
    }

    public function testInvalidPayloadEventsNotJson(): void
    {
        $this->post('js/beacon', ['events' => 'not json'])
            ->assertInvalid(['events' => 'обязательно для заполнения']);
    }

    #[TestWith([Stats\Photo500Viewed::class, '/-/500x375/prague.2017.05/IMG_0128.jpg', 'prague.2017.05/IMG_0128.jpg'])]
    #[TestWith([Stats\Photo1000Viewed::class, '/-/1000x750/prague.2017.05/IMG_0128.jpg', 'prague.2017.05/IMG_0128.jpg'])]
    #[TestWith([Stats\Photo2000Viewed::class, '/prague.2017.05/IMG_0128.jpg', 'prague.2017.05/IMG_0128.jpg'])]
    public function testPhotoViewCounters(string $event, string $rawSlug, string $processedSlug): void
    {
        Event::fake($event);

        $payload = $this->payload([
            [
                'event' => class_basename($event),
                'slug' => $rawSlug,
            ],
        ]);

        $this->post('js/beacon', $payload)
            ->assertNoContent();

        Event::assertDispatched($event, static fn ($e) => $e->slug === $processedSlug);
    }

    #[TestWith([Stats\HiraganaAnswered::class])]
    #[TestWith([Stats\HiraganaSelected::class])]
    #[TestWith([Stats\HiraganaStarted::class])]
    #[TestWith([Stats\HiraganaAnswerRevealed::class])]
    #[TestWith([Stats\KatakanaAnswered::class])]
    #[TestWith([Stats\KatakanaSelected::class])]
    #[TestWith([Stats\KatakanaStarted::class])]
    #[TestWith([Stats\KatakanaAnswerRevealed::class])]
    #[TestWith([Stats\KanaAnswered::class])]
    #[TestWith([Stats\KanaSelected::class])]
    #[TestWith([Stats\KanaStarted::class])]
    #[TestWith([Stats\KanaAnswerRevealed::class])]
    #[TestWith([Stats\NumberSpoken::class])]
    #[TestWith([Stats\NumberSpeakPressed::class])]
    #[TestWith([Stats\NumberVoiceSelected::class])]
    #[TestWith([Stats\YoutubeOpened::class])]
    #[TestWith([Stats\YoutubeClosed::class])]
    public function testSimpleCounters(string $event): void
    {
        Event::fake($event);

        $payload = $this->payload([['event' => class_basename($event)]]);

        $this->post('js/beacon', $payload)
            ->assertNoContent();

        Event::assertDispatched($event);
    }

    public function testUnknownEvent(): void
    {
        $this->post('js/beacon', $this->payload([['event' => 'unknown thing']]))
            ->assertNoContent();
    }

    private function payload(array $data): array
    {
        return ['events' => json_encode($data, \JSON_THROW_ON_ERROR)];
    }
}
