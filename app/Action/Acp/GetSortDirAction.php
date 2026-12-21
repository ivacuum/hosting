<?php

namespace App\Action\Acp;

class GetSortDirAction
{
    /** @return 'asc'|'desc' */
    public function execute(string $defaultSort): string
    {
        $sort = request()->input('sk', $defaultSort);

        if (str_starts_with($sort, '-')) {
            return 'desc';
        }

        return 'asc';
    }
}
