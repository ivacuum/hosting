<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class TripViewed
{
    public ViewableTable $table = ViewableTable::Trips;

    public function __construct(public int $id) {}
}
