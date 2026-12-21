<?php

namespace App\Action\Acp;

use Illuminate\Support\Stringable;

class GetSortKeyAction
{
    public function execute(string $defaultSortKey): string
    {
        return request()
            ->string('sk', $defaultSortKey)
            ->whenStartsWith('-', static fn (Stringable $string) => $string->after('-'))
            ->toString();
    }
}
