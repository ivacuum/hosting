<?php

namespace App\Http\Controllers;

use App\Domain\BeaconEvent;
use App\Events\Stats;
use App\Http\Requests\BeaconStoreForm;

class BeaconController
{
    private const array METRICS = [
        Stats\HiraganaAnswered::class,
        Stats\HiraganaSelected::class,
        Stats\HiraganaStarted::class,
        Stats\HiraganaAnswerRevealed::class,

        Stats\KatakanaAnswered::class,
        Stats\KatakanaSelected::class,
        Stats\KatakanaStarted::class,
        Stats\KatakanaAnswerRevealed::class,

        Stats\KanaAnswered::class,
        Stats\KanaSelected::class,
        Stats\KanaStarted::class,
        Stats\KanaAnswerRevealed::class,

        Stats\NumberSpoken::class,
        Stats\NumberSpeakPressed::class,
        Stats\NumberVoiceSelected::class,

        Stats\YoutubeOpened::class,
        Stats\YoutubeClosed::class,
    ];

    public function __invoke(BeaconStoreForm $request)
    {
        $metrics = $this->metrics();

        foreach ($request->events as $event) {
            if (isset($metrics[$event->event])) {
                event(new $metrics[$event->event]);

                continue;
            }

            match ($event->event) {
                class_basename(Stats\NewsViewed::class) => $this->processNewsViewedEvent($event),
                class_basename(Stats\TorrentViewed::class) => $this->processTorrentViewedEvent($event),
                'PhotoViewed' => $this->processPhotoViewed($event),
                default => null,
            };
        }

        return response()->noContent();
    }

    private function metrics()
    {
        return collect(self::METRICS)
            ->mapWithKeys(static fn ($metric) => [class_basename($metric) => $metric])
            ->toArray();
    }

    private function processNewsViewedEvent(BeaconEvent $event)
    {
        event(new Stats\NewsViewed($event->id));
    }

    private function processPhotoViewed(BeaconEvent $event): void
    {
        if (
            $event->slug === null
            || !preg_match('#^/(?:-/(500x375|1000x750)/)?(?:gigs/)?([^/\s]+)/([^/\s]+)\z#', $event->slug, $matches)
            || $matches[2] === 'gigs'
            || $matches[2] === '-'
        ) {
            return;
        }

        $eventClass = match ($matches[1]) {
            '500x375' => Stats\Photo500Viewed::class,
            '1000x750' => Stats\Photo1000Viewed::class,
            default => Stats\Photo2000Viewed::class,
        };

        event(new $eventClass("{$matches[2]}/{$matches[3]}"));
    }

    private function processTorrentViewedEvent(BeaconEvent $event)
    {
        event(new Stats\TorrentViewed($event->id));
    }
}
