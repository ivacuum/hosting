<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Country;
use App\Domain\Life\Rule\LifeSlug;
use App\Domain\Spatial\Point;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('create-city')]
#[Title('Create City')]
#[Description('Creates a new city in an existing country. Call list-cities first: use this only when the city is missing. Call list-countries for country_id, or create-country when the country is missing too. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created city.')]
class CreateCityTool extends Tool
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'country_id' => ['required', 'integer', Rule::exists(Country::class, 'id')],
            'slug' => [...LifeSlug::rules(new City), 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'title_ru' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'iata' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'hashtags' => ['nullable', 'string', 'max:255'],
            'point' => ['nullable', 'array:lat,lon'],
            'point.lat' => ['required_with:point', 'numeric', 'between:-90,90'],
            'point.lon' => ['required_with:point', 'numeric', 'between:-180,180'],
        ], [
            'slug.unique' => 'This slug is already used by a city, trip, gig, or artist. Call list-cities to check whether the city exists.',
        ]);

        $city = new City;
        $city->country_id = $validated['country_id'];
        $city->slug = $validated['slug'];
        $city->iata = $validated['iata'] ?? '';
        $city->title_en = $validated['title_en'];
        $city->title_ru = $validated['title_ru'];
        $city->hashtags = $validated['hashtags'] ?? '';
        $city->point = isset($validated['point'])
            ? new Point((string) $validated['point']['lat'], (string) $validated['point']['lon'])
            : null;
        $city->save();

        logs()->info('mcp.city_created', [
            'city_id' => $city->id,
            'country_id' => $city->country_id,
            'slug' => $city->slug,
        ]);

        return Response::structured([
            'id' => $city->id,
            'country_id' => $city->country_id,
            'slug' => $city->slug,
            'iata' => $city->iata,
            'title_en' => $city->title_en,
            'title_ru' => $city->title_ru,
        ]);
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'country_id' => $schema->integer()
                ->description('id from list-countries.')
                ->required(),
            'hashtags' => $schema->string()
                ->description('Space-separated hashtags with #, for example "#moscow #москва".'),
            'iata' => $schema->string()
                ->description('Uppercase three-letter airport IATA code, for example "BEG".'),
            'point' => $schema->object([
                'lat' => $schema->number()->required(),
                'lon' => $schema->number()->required(),
            ])->description('City center coordinates. Shown on the map.'),
            'slug' => $schema->string()
                ->description('Lowercase latin URL slug, for example "belgrade".')
                ->required(),
            'title_en' => $schema->string()
                ->description('English city title.')
                ->required(),
            'title_ru' => $schema->string()
                ->description('Russian city title.')
                ->required(),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'country_id' => $schema->integer()->required(),
            'iata' => $schema->string()->required(),
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
