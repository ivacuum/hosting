<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripOfAdminScope;
use App\Domain\Life\TripStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-trips')]
#[Title('List Trips')]
#[Description('Returns all trips of the site owner ordered by start date. Every trip belongs to one city (city_id matches id from list-cities). Photos reference trips by id. Only published trips are public; inactive and hidden trips are drafts or private.')]
#[IsReadOnly]
class ListTripsTool extends Tool
{
    public function handle()
    {
        $trips = Trip::query()
            ->tap(new TripOfAdminScope)
            ->orderBy('date_start')
            ->get(['id', 'city_id', 'slug', 'title_ru', 'title_en', 'date_start', 'date_end', 'status'])
            ->map(fn (Trip $trip) => [
                'id' => $trip->id,
                'city_id' => $trip->city_id,
                'slug' => $trip->slug,
                'title_ru' => $trip->title_ru,
                'title_en' => $trip->title_en,
                'starts_on' => $trip->date_start->toDateString(),
                'ends_on' => $trip->date_end->toDateString(),
                'status' => mb_strtolower($trip->status->name),
            ]);

        return Response::structured([
            'trips' => $trips->all(),
            'total' => $trips->count(),
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'trips' => $schema->array()
                ->description('List of trips.')
                ->items($schema->object([
                    'city_id' => $schema->integer()->required(),
                    'ends_on' => $schema->string()->description('e.g. 2019-07-14')->required(),
                    'id' => $schema->integer()->required(),
                    'slug' => $schema->string()->required(),
                    'starts_on' => $schema->string()->description('e.g. 2019-07-14')->required(),
                    'status' => $schema->string()
                        ->enum(array_map(fn (TripStatus $status) => mb_strtolower($status->name), TripStatus::cases()))
                        ->required(),
                    'title_en' => $schema->string()->required(),
                    'title_ru' => $schema->string()->required(),
                ]))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of trips.')
                ->required(),
        ];
    }
}
