<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\GigStatus;
use App\Domain\Life\Mcp\Output\GigOutput;
use App\Domain\Life\Models\Gig;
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

#[Name('list-gigs')]
#[Title('List Gigs')]
#[Description('Lists gigs (concerts) ordered by start time with optional filters. Every gig belongs to one artist (artist_id matches id from list-artists) and one city (city_id matches id from list-cities). Photos reference gigs by id. Published gigs link to their page. Inactive gigs are listed publicly without a link.')]
#[IsReadOnly]
class ListGigsTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'artist_id' => ['sometimes', 'integer'],
            'city_id' => ['sometimes', 'integer'],
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'status' => ['sometimes', Rule::in(McpEnum::values(GigStatus::class))],
            'search' => ['sometimes', 'string', 'min:1', 'max:255'],
        ]);

        $gigs = Gig::query()
            ->when($request->filled('artist_id'), static fn (Builder $query) => $query->where('artist_id', $request->integer('artist_id')))
            ->when($request->filled('city_id'), static fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('year'), static function (Builder $query) use ($request) {
                $year = $request->integer('year');

                $query->whereBetween('date', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"]);
            })
            ->when($request->filled('status'), static fn (Builder $query) => $query->where('status', McpEnum::from(GigStatus::class, $request->get('status'))))
            ->when($request->filled('search'), static fn (Builder $query) => $query->whereAny(
                ['slug', 'title_ru', 'title_en'],
                'like',
                '%' . addcslashes($request->get('search'), '\\%_') . '%',
            ))
            ->orderBy('date')
            ->get([
                'id',
                'artist_id',
                'city_id',
                'slug',
                'title_ru',
                'title_en',
                'date',
                'status',
                'meta_description_ru',
                'meta_description_en',
                'meta_image',
            ])
            ->map(GigOutput::fromModel(...));

        return Response::structured([
            'gigs' => $gigs->all(),
            'total' => $gigs->count(),
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'gigs' => $schema->array()
                ->description('List of gigs.')
                ->items($schema->object(GigOutput::schema($schema)))
                ->required(),
            'total' => $schema->integer()
                ->description('Number of matching gigs.')
                ->required(),
        ];
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'artist_id' => $schema->integer()
                ->description('Only gigs of this artist, id from list-artists.'),
            'city_id' => $schema->integer()
                ->description('Only gigs in this city, id from list-cities.'),
            'year' => $schema->integer()
                ->description('Only gigs in this calendar year, e.g. 2019.'),
            'status' => $schema->string()
                ->enum(McpEnum::values(GigStatus::class))
                ->description('Only gigs with this status. Omit to get both.'),
            'search' => $schema->string()
                ->description('Substring match against slug, title_ru, and title_en.'),
        ];
    }
}
