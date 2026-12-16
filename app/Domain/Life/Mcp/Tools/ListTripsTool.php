<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\TripOutput;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripOfAdminScope;
use App\Domain\Life\TripStatus;
use App\Domain\Mcp\McpEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-trips')]
#[Title('List Trips')]
#[Description('Lists trips of the site owner ordered by start time with optional filters. Every trip belongs to one city (city_id matches id from list-cities). Photos reference trips by id. Published trips link to their page. Inactive trips are plans, listed publicly without a link. Hidden trips are private and not shown anywhere.')]
#[IsReadOnly]
class ListTripsTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'city_id' => ['sometimes', 'integer'],
            'country_id' => ['sometimes', 'integer'],
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'status' => ['sometimes', Rule::in(McpEnum::values(TripStatus::class))],
            'search' => ['sometimes', 'string', 'min:1', 'max:255'],
        ]);

        $trips = Trip::query()
            ->tap(new TripOfAdminScope)
            ->when($request->filled('city_id'), static fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('country_id'), static fn (Builder $query) => $query->whereRelation('city', 'country_id', $request->integer('country_id')))
            ->when($request->filled('year'), static function (Builder $query) use ($request) {
                $year = $request->integer('year');

                $query->where('date_start', '<=', "{$year}-12-31 23:59:59")
                    ->where('date_end', '>=', "{$year}-01-01 00:00:00");
            })
            ->when($request->filled('status'), static fn (Builder $query) => $query->where('status', McpEnum::from(TripStatus::class, $request->get('status'))))
            ->when($request->filled('search'), static fn (Builder $query) => $query->whereAny(
                ['slug', 'title_ru', 'title_en'],
                'like',
                '%' . addcslashes($request->get('search'), '\\%_') . '%',
            ))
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
                ->description('Number of matching trips.')
                ->required(),
        ];
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'city_id' => $schema->integer()
                ->description('Only trips to this city, id from list-cities.'),
            'country_id' => $schema->integer()
                ->description('Only trips to cities in this country, id from list-countries.'),
            'year' => $schema->integer()
                ->description('Only trips overlapping this calendar year, e.g. 2024.'),
            'status' => $schema->string()
                ->enum(McpEnum::values(TripStatus::class))
                ->description('Only trips with this status. Omit to get all.'),
            'search' => $schema->string()
                ->description('Substring match against slug, title_ru, and title_en.'),
        ];
    }
}
