<?php

namespace App\Domain\Life\Scope;

use App\Domain\Life\GigStatus;
use Illuminate\Database\Eloquent\Builder;

class GigPublishedScope
{
    public function __invoke(Builder $query): void
    {
        $query->where('status', GigStatus::Published);
    }
}
