<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class TagViewed
{
    public ViewableTable $table = ViewableTable::Tags;

    public function __construct(public int $id) {}
}
