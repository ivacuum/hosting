<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\City;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-cities')]
#[Title('List Cities')]
#[Description('Returns all cities. Every trip and gig belongs to one city, every city to one country (country_id matches id from list-countries). The list is bilingual (title_ru / title_en). slug is the URL part of the public city page.')]
#[IsReadOnly]
class ListCitiesTool extends Tool
{
    public function handle()
    {
        $cities = City::query()
            ->orderBy(City::titleField())
            ->get(['id', 'country_id', 'slug', 'iata', 'title_ru', 'title_en', 'point'])
            ->map(fn (City $city) => [
                'id' => $city->id,
                'country_id' => $city->country_id,
                'slug' => $city->slug,
                'iata' => $city->iata,
                'title_ru' => $city->title_ru,
                'title_en' => $city->title_en,
                'point' => $city->point === null
                    ? null
                    : ['lat' => (float) $city->point->lat, 'lon' => (float) $city->point->lon],
            ]);

        return Response::structured([
            'cities' => $cities->all(),
            'total' => $cities->count(),
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'cities' => $schema->array()
                ->description('List of cities.')
                ->items($schema->object([
                    'country_id' => $schema->integer()->required(),
                    'iata' => $schema->string()->description('Airport IATA code, empty when unknown.')->required(),
                    'id' => $schema->integer()->required(),
                    'point' => $schema->object([
                        'lat' => $schema->number()->required(),
                        'lon' => $schema->number()->required(),
                    ])->nullable()->required(),
                    'slug' => $schema->string()->required(),
                    'title_en' => $schema->string()->required(),
                    'title_ru' => $schema->string()->required(),
                ]))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of cities.')
                ->required(),
        ];
    }
}
