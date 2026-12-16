<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\CityOutput;
use App\Domain\Life\Models\City;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-cities')]
#[Title('List Cities')]
#[Description('Lists cities with optional filters. Every trip and gig belongs to one city, every city to one country (country_id matches id from list-countries). The list is bilingual (title_ru / title_en). slug is the URL part of the public city page.')]
#[IsReadOnly]
class ListCitiesTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'country_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'string', 'min:1', 'max:255'],
        ]);

        $cities = City::query()
            ->when($request->filled('country_id'), static fn (Builder $query) => $query->where('country_id', $request->integer('country_id')))
            ->when($request->filled('search'), static fn (Builder $query) => $query->whereAny(
                ['slug', 'title_ru', 'title_en', 'iata'],
                'like',
                '%' . addcslashes($request->get('search'), '\\%_') . '%',
            ))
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
                ->description('Number of matching cities.')
                ->required(),
        ];
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'country_id' => $schema->integer()
                ->description('Only cities in this country, id from list-countries.'),
            'search' => $schema->string()
                ->description('Substring match against slug, title_ru, title_en, and iata.'),
        ];
    }
}
