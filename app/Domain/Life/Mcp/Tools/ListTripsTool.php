<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\TripOutput;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripOfAdminScope;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-trips')]
#[Title('List Trips')]
#[Description('Returns all trips of the site owner ordered by start time. Every trip belongs to one city (city_id matches id from list-cities). Photos reference trips by id. Published trips link to their page. Inactive trips are plans, listed publicly without a link. Hidden trips are private and not shown anywhere.')]
#[IsReadOnly]
class ListTripsTool extends Tool
{
    public function handle()
    {
        $trips = Trip::query()
            ->tap(new TripOfAdminScope)
            ->orderBy('date_start')
            ->get([
                'id',
                'city_id',
                'slug',
                'title_ru',
                'title_en',
                'date_start',
                'date_end',
                'status',
                'meta_description_ru',
                'meta_description_en',
                'meta_image',
            ])
            ->map(TripOutput::fromModel(...));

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
                ->items($schema->object(TripOutput::schema($schema)))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of trips.')
                ->required(),
        ];
    }
}
