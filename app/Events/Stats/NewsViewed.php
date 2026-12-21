<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class NewsViewed
{
    public ViewableTable $table = ViewableTable::News;

    public function __construct(public int $id) {}
}
