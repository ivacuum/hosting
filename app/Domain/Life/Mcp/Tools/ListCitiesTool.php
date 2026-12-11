<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\CityOutput;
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
            ->get(['id', 'country_id', 'slug', 'iata', 'title_ru', 'title_en', 'point', 'hashtags'])
            ->map(CityOutput::fromModel(...));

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
                ->items($schema->object(CityOutput::schema($schema)))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of cities.')
                ->required(),
        ];
    }
}
