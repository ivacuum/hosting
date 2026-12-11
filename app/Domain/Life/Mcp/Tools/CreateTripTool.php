<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\TripOutput;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Rule\LifeSlug;
use App\Domain\Life\TripStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-trip')]
#[Title('Create Trip')]
#[Description('Creates a new trip of the site owner to an existing city. Call list-trips first: use this only when the trip is missing. Call list-cities for city_id, or create-city when the city is missing too. The trip is created inactive, as a plan: it appears in public lists right away with its city and dates but no link, and gets its own page when the owner publishes it. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created trip.')]
#[IsDestructive(false)]
class CreateTripTool extends Tool
{
    private const int OWNER_ID = 1;

    public function handle(Request $request)
    {
        $validated = $request->validate([
            'city_id' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'slug' => LifeSlug::rules(new Trip),
            'date_start' => ['required', 'date_format:Y-m-d\TH:i:s'],
            'date_end' => ['required', 'date_format:Y-m-d\TH:i:s', 'after_or_equal:date_start'],
            'title_ru' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.unique' => 'This slug is already used by a city, trip, gig, or artist. Call list-trips to check whether the trip exists.',
        ]);

        $city = City::query()->findOrFail($validated['city_id']);

        $trip = new Trip;
        $trip->user_id = self::OWNER_ID;
        $trip->city_id = $city->id;
        $trip->slug = $validated['slug'];
        $trip->status = TripStatus::Inactive;
        $trip->date_start = $validated['date_start'];
        $trip->date_end = $validated['date_end'];
        $trip->title_en = filled($validated['title_en'] ?? null) ? $validated['title_en'] : $city->title_en;
        $trip->title_ru = filled($validated['title_ru'] ?? null) ? $validated['title_ru'] : $city->title_ru;
        $trip->save();

        logs()->info('mcp.trip_created', [
            'trip_id' => $trip->id,
            'city_id' => $trip->city_id,
            'slug' => $trip->slug,
        ]);

        return Response::structured(TripOutput::fromModel($trip));
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'city_id' => $schema->integer()
                ->description('id from list-cities.')
                ->required(),
            'date_end' => $schema->string()
                ->description('When the trip ends, usually the departure time of the plane, train or bus. Local time without timezone, e.g. 2024-05-21T21:40:00.')
                ->required(),
            'date_start' => $schema->string()
                ->description('When the trip starts, usually the arrival time of the plane, train or bus. Local time without timezone, e.g. 2024-05-18T09:15:00. Orders trips that start on the same day.')
                ->required(),
            'slug' => $schema->string()
                ->description('Lowercase city slug and dot-separated date, for example "belgrade.2024" or "belgrade.2024.05.18" when the city already has a trip that year.')
                ->required(),
            'title_en' => $schema->string()
                ->description('English trip title. Defaults to the English city title.'),
            'title_ru' => $schema->string()
                ->description('Russian trip title. Defaults to the Russian city title.'),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return TripOutput::schema($schema);
    }
}
