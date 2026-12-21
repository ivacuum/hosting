<?php

namespace Tests\Unit;

use App\Domain\Life\Factory\TripFactory;
use App\Domain\ViewableTable;
use App\Domain\ViewsAggregator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ViewsAggregatorTest extends TestCase
{
    use DatabaseTransactions;

    public function testExportTripViews(): void
    {
        $trip1 = TripFactory::new()->withViews(0)->create();
        $trip2 = TripFactory::new()->withViews(0)->create();
        $untouchedTrip = TripFactory::new()->withViews(0)->create();

        $aggregator = $this->app->make(ViewsAggregator::class);
        $aggregator->push(ViewableTable::Trips, $trip1->id);
        $aggregator->push(ViewableTable::Trips, $trip1->id);
        $aggregator->push(ViewableTable::Trips, $trip2->id);
        $aggregator->export();

        $trip1->refresh();
        $trip2->refresh();
        $untouchedTrip->refresh();

        $this->assertSame([], $aggregator->data());
        $this->assertSame(2, $trip1->views);
        $this->assertSame(1, $trip2->views);
        $this->assertSame(0, $untouchedTrip->views);
    }

    public function testPush(): void
    {
        $aggregator = $this->app->make(ViewsAggregator::class);
        $aggregator->push(ViewableTable::Trips, 10);
        $aggregator->push(ViewableTable::Trips, 10);

        $this->assertSame([
            ViewableTable::Trips->value => [10 => 2],
        ], $aggregator->data());
    }
}
