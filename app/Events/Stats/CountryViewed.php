<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class CountryViewed
{
    public ViewableTable $table = ViewableTable::Countries;

    public function __construct(public int $id) {}
}
