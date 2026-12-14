<?php

namespace App\Scope;

use App\Domain\Life\Models\Trip;
use App\Domain\Magnet\Models\Magnet;
use App\Models\Issue;
use App\Models\News;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class CommentRelationScope
{
    /** @param class-string<Issue|Magnet|News|Trip> $relation */
    public function __construct(
        private string $relation,
        private int|null $relationId = null,
    ) {}

    public function __invoke(Builder $query): void
    {
        $query->where('rel_type', Relation::getMorphAlias($this->relation))
            ->when($this->relationId, fn (Builder $query) => $query->where('rel_id', $this->relationId));
    }
}
