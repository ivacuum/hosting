<?php

namespace App\Domain\Life\Scope;

use App\Domain\Life\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class PhotoForTripScope
{
    public function __construct(private int|null $id = null) {}

    public function __invoke(Builder $query): void
    {
        if ($this->id === null) {
            return;
        }

        $query->where('rel_type', Relation::getMorphAlias(Trip::class))
            ->where('rel_id', $this->id);
    }
}
