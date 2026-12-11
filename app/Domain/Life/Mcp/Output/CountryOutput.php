<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\Models\Country;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class CountryOutput
{
    public static function fromModel(Country $country): array
    {
        return [
            'id' => $country->id,
            'slug' => $country->slug,
            'emoji' => $country->emoji,
            'title_ru' => $country->title_ru,
            'title_en' => $country->title_en,
            'hashtags' => $country->hashtags,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'emoji' => $schema->string()->required(),
            'hashtags' => $schema->string()->description('Appended after the city hashtags in social media captions. Empty when not set.')->required(),
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
