<?php

namespace App\Domain\Wanikani\Action;

use App\Domain\Wanikani\Models\Burnable;
use Illuminate\Database\Eloquent\Relations\Relation;

class GetBurnedIdsAction
{
    /**
     * @param  class-string  $modelClass
     * @param  array<int, mixed>  $ids
     * @return array<int, true>
     */
    public function execute(int|null $userId, string $modelClass, array $ids): array
    {
        if ($userId === null || $ids === []) {
            return [];
        }

        return array_fill_keys(
            Burnable::query()
                ->where('user_id', $userId)
                ->where('rel_type', Relation::getMorphAlias($modelClass))
                ->whereIn('rel_id', $ids)
                ->pluck('rel_id')
                ->all(),
            true,
        );
    }
}
