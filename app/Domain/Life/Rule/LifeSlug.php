<?php

namespace App\Domain\Life\Rule;

use App\Domain\Life\Models\Artist;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Gig;
use App\Domain\Life\Models\Trip;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class LifeSlug
{
    public const string PATTERN = '/^[a-z0-9._-]+$/';

    public static function rules(Artist|City|Gig|Trip $model): array
    {
        return [
            'bail',
            'required',
            'string',
            'max:255',
            'regex:' . self::PATTERN,
            Rule::unique(Artist::class, 'slug')
                ->when($model instanceof Artist, static fn (Unique $rule) => $rule->ignoreModel($model)),
            Rule::unique(City::class, 'slug')
                ->when($model instanceof City, static fn (Unique $rule) => $rule->ignoreModel($model)),
            Rule::unique(Gig::class, 'slug')
                ->when($model instanceof Gig, static fn (Unique $rule) => $rule->ignoreModel($model)),
            Rule::unique(Trip::class, 'slug')
                ->where('user_id', 1)
                ->when($model instanceof Trip, static fn (Unique $rule) => $rule->ignoreModel($model)),
        ];
    }
}
