<?php

namespace App\Domain\Metrics\Action;

use App\Domain\ImageViewsAggregator;
use App\Domain\Life\PhotoViewsAggregator;
use App\Domain\Metrics\MetricsAggregator;
use App\Domain\ViewsAggregator;
use App\Events\Stats\GalleryImageViewed;
use App\Events\Stats\Photo1000Viewed;
use App\Events\Stats\Photo2000Viewed;
use App\Events\Stats\Photo500Viewed;

class HandleMetricPayloadAction
{
    public function execute(
        array $json,
        MetricsAggregator $metricsAggregator,
        ViewsAggregator $viewsAggregator,
        ImageViewsAggregator $imageViewsAggregator,
        PhotoViewsAggregator $photoViewsAggregator,
    ): void {
        foreach ($json as $payload) {
            try {
                if (empty($payload['event'])) {
                    logs()->warning('metrics.payload_rejected', [
                        'reason' => 'missing_event',
                        'payload' => $payload,
                    ]);

                    continue;
                }

                $event = $payload['event'];

                $metricsAggregator->push($event);

                if (empty($payload['data'])) {
                    continue;
                }

                if ($event === class_basename(GalleryImageViewed::class)) {
                    $imageViewsAggregator->push(GalleryImageViewed::fromArray($payload['data'])->dateAndSlug);

                    continue;
                }

                if ($event === class_basename(Photo500Viewed::class)) {
                    continue;
                }

                if (
                    $event === class_basename(Photo1000Viewed::class)
                    || $event === class_basename(Photo2000Viewed::class)
                ) {
                    $photoViewsAggregator->push($payload['data']['slug']);

                    continue;
                }

                if (str_ends_with($event, 'Viewed')) {
                    $id = intval($payload['data']['id'] ?? 0);
                    $table = $payload['data']['table'] ?? null;

                    if ($id > 0 && preg_match('/^[a-z_]+$/', $table)) {
                        $viewsAggregator->push($table, $id);
                    }
                }
            } catch (\Throwable $e) {
                report($e);

                logs()->warning('metrics.payload_rejected', [
                    'reason' => 'malformed_payload',
                    'payload' => $payload,
                ]);
            }
        }
    }
}
