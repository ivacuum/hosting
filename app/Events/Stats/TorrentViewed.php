<?php

namespace App\Events\Stats;

use App\Domain\ViewableTable;

class TorrentViewed
{
    public ViewableTable $table = ViewableTable::Magnets;

    public function __construct(public int $id) {}
}
