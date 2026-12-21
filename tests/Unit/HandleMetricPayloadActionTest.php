<?php

namespace Tests\Unit;

use App\Domain\Life\PhotoViewsAggregator;
use App\Domain\Metrics\Action\HandleMetricPayloadAction;
use App\Domain\Metrics\MetricsAggregator;
use App\Domain\ViewableTable;
use App\Domain\ViewsAggregator;
use App\Events\Stats\Photo1000Viewed;
use App\Events\Stats\Photo2000Viewed;
use App\Events\Stats\Photo500Viewed;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

class HandleMetricPayloadActionTest extends TestCase
{
    use DatabaseTransactions;

    public function testIgnoresMissingOrUnknownViewTable(): void
    {
        Exceptions::fake();

        $metricsAggregator = \Mockery::mock(MetricsAggregator::class);
        $metricsAggregator->expects('push')->with('TripViewed')->times(3);

        $viewsAggregator = new ViewsAggregator;
        $photoViewsAggregator = new PhotoViewsAggregator;

        $this->app->make(HandleMetricPayloadAction::class)->execute([
            ['event' => 'TripViewed', 'data' => ['id' => 11]],
            ['event' => 'TripViewed', 'data' => ['id' => 11, 'table' => ['trips']]],
            ['event' => 'TripViewed', 'data' => ['id' => 11, 'table' => 'unknown_table']],
        ], $metricsAggregator, $viewsAggregator, $photoViewsAggregator);

        $this->assertSame([], $viewsAggregator->data());
        Exceptions::assertNothingReported();
    }

    public function testRoutesEachPayloadToTheCorrectAggregator(): void
    {
        $event1 = 'PayloadEvent1';
        $event2 = 'PayloadEvent1Viewed';
        $event3 = class_basename(Photo500Viewed::class);
        $event4 = class_basename(Photo1000Viewed::class);
        $event5 = class_basename(Photo2000Viewed::class);

        $viewsAggregator = \Mockery::mock(ViewsAggregator::class);
        $viewsAggregator->expects('push')->with(ViewableTable::Trips, 11);

        $metricsAggregator = \Mockery::mock(MetricsAggregator::class);
        foreach ([$event1, $event2, $event3, $event4, $event5] as $event) {
            $metricsAggregator->expects('push')->with($event);
        }

        $photoViewsAggregator = \Mockery::mock(PhotoViewsAggregator::class);
        $photoViewsAggregator->expects('push')->with('kaluga.2020/IMG_1000.jpg');
        $photoViewsAggregator->expects('push')->with('kaluga.2020/IMG_2000.jpg');

        $this->app->make(HandleMetricPayloadAction::class)->execute([
            ['event' => $event1],
            ['event' => $event2, 'data' => ['id' => 11, 'table' => ViewableTable::Trips->value]],
            ['event' => $event3, 'data' => ['slug' => 'kaluga.2020/IMG_0500.jpg']],
            ['event' => $event4, 'data' => ['slug' => 'kaluga.2020/IMG_1000.jpg']],
            ['event' => $event5, 'data' => ['slug' => 'kaluga.2020/IMG_2000.jpg']],
        ], $metricsAggregator, $viewsAggregator, $photoViewsAggregator);
    }
}
