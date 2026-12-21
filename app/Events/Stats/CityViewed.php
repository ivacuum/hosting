<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class CityViewed
{
    public ViewableTable $table = ViewableTable::Cities;

    public function __construct(public int $id) {}
}
