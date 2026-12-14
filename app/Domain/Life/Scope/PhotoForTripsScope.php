<?php

namespace App\Domain\Life\Scope;

use App\Domain\Life\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class PhotoForTripsScope
{
    public function __construct(private array $ids = []) {}

    public function __invoke(Builder $query): void
    {
        if (empty($this->ids)) {
            return;
        }

        $query->where('rel_type', Relation::getMorphAlias(Trip::class))
            ->whereIn('rel_id', $this->ids);
    }
}
