<?php

namespace App\Rules;

use Carbon\CarbonInterval;
use Illuminate\Contracts\Validation\ValidationRule;

class CarbonIntervalRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        try {
            if (is_string($value) && CarbonInterval::make($value) !== null) {
                return;
            }
        } catch (\Throwable) {
        }

        $fail('validation.regex')->translate();
    }
}
