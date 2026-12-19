<?php

namespace Tests\Unit;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\PhotoViewsAggregator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhotoViewsAggregatorTest extends TestCase
{
    use DatabaseTransactions;

    public function testExport(): void
    {
        $tripPhoto = PhotoFactory::new()->withTrip()->withViews(0)->create();
        $gigPhoto = PhotoFactory::new()->withGig()->withViews(0)->create();
        $untouchedPhoto = PhotoFactory::new()->withTrip()->withViews(0)->create();

        $aggregator = $this->app->make(PhotoViewsAggregator::class);
        $aggregator->push($tripPhoto->slug);
        $aggregator->push($tripPhoto->slug);
        $aggregator->push($gigPhoto->slug);
        $aggregator->export();

        $tripPhoto->refresh();
        $gigPhoto->refresh();
        $untouchedPhoto->refresh();

        $this->assertSame([], $aggregator->data());
        $this->assertSame(2, $tripPhoto->views);
        $this->assertSame(1, $gigPhoto->views);
        $this->assertSame(0, $untouchedPhoto->views);
    }

    public function testPush(): void
    {
        $aggregator = $this->app->make(PhotoViewsAggregator::class);
        $aggregator->push('kaluga.2020/IMG_0001.jpg');
        $aggregator->push('kaluga.2020/IMG_0001.jpg');
        $aggregator->push('msk.2022/IMG_9999.jpg');

        $this->assertSame([
            'kaluga.2020/IMG_0001.jpg' => 2,
            'msk.2022/IMG_9999.jpg' => 1,
        ], $aggregator->data());
    }
}
