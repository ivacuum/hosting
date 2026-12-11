<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\Models\City;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class CityOutput
{
    public static function fromModel(City $city): array
    {
        return [
            'id' => $city->id,
            'country_id' => $city->country_id,
            'slug' => $city->slug,
            'iata' => $city->iata,
            'title_ru' => $city->title_ru,
            'title_en' => $city->title_en,
            'point' => $city->point === null
                ? null
                : ['lat' => (float) $city->point->lat, 'lon' => (float) $city->point->lon],
            'hashtags' => $city->hashtags,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'country_id' => $schema->integer()->required(),
            'hashtags' => $schema->string()->description('Opens social media captions, followed by the country hashtags. Empty when not set.')->required(),
            'iata' => $schema->string()->description('Airport IATA code, empty when unknown.')->required(),
            'id' => $schema->integer()->required(),
            'point' => $schema->object([
                'lat' => $schema->number()->required(),
                'lon' => $schema->number()->required(),
            ])->nullable()->required(),
            'slug' => $schema->string()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
