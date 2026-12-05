<?php

namespace App\Domain\Life\Action;

use App\Domain\Life\Models\Photo;

class AssignTagsToPhotoAction
{
    public function __construct(private FindExistingTagIdsAction $findExistingTagIds) {}

    /** @return array{attached: list<int>, skipped: int} */
    public function execute(Photo $photo, array $tagIds): array
    {
        $tagIds = array_map(intval(...), $tagIds)
            |> array_unique(...)
            |> array_values(...);

        if ($tagIds === []) {
            return ['attached' => [], 'skipped' => 0];
        }

        $existingTagIds = $this->findExistingTagIds->execute($tagIds);
        $attached = array_map(intval(...), $photo->tags()->syncWithoutDetaching($existingTagIds)['attached']);

        return [
            'attached' => $attached,
            'skipped' => count($existingTagIds) - count($attached),
        ];
    }
}
