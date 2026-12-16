<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\CityOutput;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-city')]
#[Title('Create City')]
#[Description('Creates a new city in an existing country. Call list-cities first: use this only when the city is missing. Call list-countries for country_id, or create-country when the country is missing too. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created city.')]
#[IsDestructive(false)]
class CreateCityTool extends Tool
{
    public function handle(Request $request)
    {
        $request->validate([
            'country_id' => ['required', 'integer', Rule::exists(Country::class, 'id')],
            'slug' => LifeSlug::rules(new City),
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
        $city->country_id = $request->integer('country_id');
        $city->slug = $request->get('slug');
        $city->iata = $request->get('iata') ?? '';
        $city->title_en = $request->get('title_en');
        $city->title_ru = $request->get('title_ru');
        $city->hashtags = $request->get('hashtags') ?? '';
        $city->point = $request->filled('point')
            ? new Point((string) $request->get('point.lat'), (string) $request->get('point.lon'))
            : null;
        $city->save();

        logs()->info('mcp.city_created', [
            'city_id' => $city->id,
            'country_id' => $city->country_id,
            'slug' => $city->slug,
        ]);

        return Response::structured(CityOutput::fromModel($city));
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
        return CityOutput::schema($schema);
    }
}
