<?php

namespace App\Domain\Life\Mcp\Tools;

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

#[Name('create-trip')]
#[Title('Create Trip')]
#[Description('Creates a new trip of the site owner to an existing city. Call list-trips first: use this only when the trip is missing. Call list-cities for city_id, or create-city when the city is missing too. The trip is created inactive, so it is not public until the owner publishes it. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created trip.')]
class CreateTripTool extends Tool
{
    private const int OWNER_ID = 1;

    public function handle(Request $request)
    {
        $validated = $request->validate([
            'city_id' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'slug' => [...LifeSlug::rules(new Trip), 'max:255', 'regex:/^[a-z0-9.-]+$/'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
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
        $trip->date_start = $validated['starts_on'];
        $trip->date_end = $validated['ends_on'];
        $trip->title_en = $validated['title_en'] ?? $city->title_en;
        $trip->title_ru = $validated['title_ru'] ?? $city->title_ru;
        $trip->save();

        logs()->info('mcp.trip_created', [
            'trip_id' => $trip->id,
            'city_id' => $trip->city_id,
            'slug' => $trip->slug,
        ]);

        return Response::structured([
            'id' => $trip->id,
            'city_id' => $trip->city_id,
            'slug' => $trip->slug,
            'title_ru' => $trip->title_ru,
            'title_en' => $trip->title_en,
            'starts_on' => $trip->date_start->toDateString(),
            'ends_on' => $trip->date_end->toDateString(),
            'status' => mb_strtolower($trip->status->name),
        ]);
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'city_id' => $schema->integer()
                ->description('id from list-cities.')
                ->required(),
            'ends_on' => $schema->string()
                ->description('Last day of the trip, e.g. 2024-05-21.')
                ->required(),
            'slug' => $schema->string()
                ->description('Lowercase city slug and dot-separated date, for example "belgrade.2024" or "belgrade.2024.05.18" when the city already has a trip that year.')
                ->required(),
            'starts_on' => $schema->string()
                ->description('First day of the trip, e.g. 2024-05-18.')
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
        return [
            'city_id' => $schema->integer()->required(),
            'ends_on' => $schema->string()->required(),
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'starts_on' => $schema->string()->required(),
            'status' => $schema->string()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
