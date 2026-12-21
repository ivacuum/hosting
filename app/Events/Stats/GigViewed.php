<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class GigViewed
{
    public ViewableTable $table = ViewableTable::Gigs;

    public function __construct(public int $id) {}
}
