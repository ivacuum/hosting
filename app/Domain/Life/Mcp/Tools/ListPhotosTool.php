<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\Gig;
use App\Domain\Life\Models\Photo;
use App\Domain\Life\Models\Trip;
use App\Domain\Life\PhotoMetadataField;
use App\Domain\Life\PhotoStatus;
use App\Domain\Life\Scope\PhotoForGigScope;
use App\Domain\Life\Scope\PhotoForTagScope;
use App\Domain\Life\Scope\PhotoForTripScope;
use App\Domain\Life\Scope\PhotoNearScope;
use App\Domain\Mcp\McpEnum;
use App\Domain\Spatial\Point;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-photos')]
#[Title('List Photos')]
#[Description('Lists photos ordered by id with optional filters. Without status, both published and hidden photos are returned. near finds photos taken within radius_km of a place, whichever trip or gig they belong to. Page with after_id: pass next_after_id from the previous response until it is null. taken_at is the local wall-clock time from EXIF, without a timezone. Use original_url to download the photo.')]
#[IsReadOnly]
class ListPhotosTool extends Tool
{
    private const int DEFAULT_LIMIT = 100;
    private const int MAX_LIMIT = 500;
    private const int MAX_RADIUS_KM = 50;

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(McpEnum::values(PhotoStatus::class))],
            'trip_id' => ['sometimes', 'integer'],
            'gig_id' => ['sometimes', 'integer'],
            'tag_id' => ['sometimes', 'integer'],
            'untagged' => ['sometimes', 'boolean'],
            'missing' => ['sometimes', 'array'],
            'missing.*' => [Rule::enum(PhotoMetadataField::class)],
            'near' => ['sometimes', 'array:lat,lon,radius_km'],
            'near.lat' => ['required_with:near', 'numeric', 'between:-90,90'],
            'near.lon' => ['required_with:near', 'numeric', 'between:-180,180'],
            'near.radius_km' => ['required_with:near', 'numeric', 'gt:0', 'max:' . self::MAX_RADIUS_KM],
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:' . self::MAX_LIMIT],
        ]);

        $limit = $request->integer('limit', self::DEFAULT_LIMIT);
        $nearCenter = $request->filled('near')
            ? new Point((string) $request->get('near.lat'), (string) $request->get('near.lon'))
            : null;
        $missingColumns = array_map(fn (string $field) => PhotoMetadataField::from($field)->column(), $request->array('missing'));

        $photos = Photo::query()
            ->with([
                // Ограничиваем колонки: в поездках лежат тяжелые markdown и html
                'rel' => fn (MorphTo $morphTo) => $morphTo->constrain([
                    Gig::class => fn (Builder $query) => $query->select(['id', 'slug', 'city_id', 'date']),
                    Trip::class => fn (Builder $query) => $query->select(['id', 'slug', 'city_id', 'date_start', 'date_end']),
                ]),
                'tags' => fn ($query) => $query->select('tags.id'),
            ])
            ->where('id', '>', $request->integer('after_id'))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', McpEnum::from(PhotoStatus::class, $request->get('status'))))
            ->tap(new PhotoForTripScope($request->filled('trip_id') ? $request->integer('trip_id') : null))
            ->tap(new PhotoForGigScope($request->filled('gig_id') ? $request->integer('gig_id') : null))
            ->tap(new PhotoForTagScope($request->filled('tag_id') ? $request->integer('tag_id') : null))
            ->when($request->boolean('untagged'), fn (Builder $query) => $query->whereDoesntHave('tags'))
            ->when($missingColumns !== [], fn (Builder $query) => $query->where(function (Builder $query) use ($missingColumns) {
                foreach ($missingColumns as $column) {
                    $query->orWhereNull($column);
                }
            }))
            ->tap(new PhotoNearScope($nearCenter, $request->float('near.radius_km')))
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $photos->count() > $limit;
        $photos = $photos->take($limit);

        return Response::structured([
            'photos' => $photos->map($this->photo(...))->values()->all(),
            'next_after_id' => $hasMore ? $photos->last()->id : null,
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'photos' => $schema->array()
                ->items($schema->object([
                    'id' => $schema->integer()->required(),
                    'slug' => $schema->string()->required(),
                    'status' => $schema->string()->enum(McpEnum::values(PhotoStatus::class))->required(),
                    'rel' => $schema->object([
                        'type' => $schema->string()->enum([Relation::getMorphAlias(Trip::class), Relation::getMorphAlias(Gig::class)])->required(),
                        'id' => $schema->integer()->required(),
                        'slug' => $schema->string()->required(),
                        'city_id' => $schema->integer()->required(),
                        'date_start' => $schema->string()->description('Local time without timezone, e.g. 2019-07-14T09:15:00. For a gig, both dates are the gig date.')->required(),
                        'date_end' => $schema->string()->description('Local time without timezone, e.g. 2019-07-16T21:40:00.')->required(),
                    ])->required(),
                    'point' => $schema->object([
                        'lat' => $schema->number()->required(),
                        'lon' => $schema->number()->required(),
                    ])->nullable()->required(),
                    'taken_at' => $schema->string()->description('Local time without timezone, e.g. 2019-07-14T16:20:05')->nullable()->required(),
                    'altitude_cm' => $schema->integer()->nullable()->required(),
                    'speed_meters_per_hour' => $schema->integer()->nullable()->required(),
                    'direction_degrees' => $schema->integer()->nullable()->required(),
                    'tag_ids' => $schema->array()->items($schema->integer())->required(),
                    'original_url' => $schema->string()->required(),
                ]))
                ->required(),
            'next_after_id' => $schema->integer()
                ->description('Pass as after_id to get the next page. Null on the last page.')
                ->nullable()
                ->required(),
        ];
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->enum(McpEnum::values(PhotoStatus::class))
                ->description('Only photos with this status. Omit to get both.'),
            'trip_id' => $schema->integer()
                ->description('Only photos of this trip, id from list-trips.'),
            'gig_id' => $schema->integer()
                ->description('Only photos of this gig, id from list-gigs.'),
            'tag_id' => $schema->integer()
                ->description('Only photos with this tag, id from list-tags.'),
            'untagged' => $schema->boolean()
                ->description('Only photos without tags.'),
            'missing' => $schema->array()
                ->items($schema->string()->enum(array_column(PhotoMetadataField::cases(), 'value')))
                ->description('Only photos where at least one of these fields is empty.'),
            'near' => $schema->object([
                'lat' => $schema->number()->required(),
                'lon' => $schema->number()->required(),
                'radius_km' => $schema->number()->description('Max ' . self::MAX_RADIUS_KM . '.')->required(),
            ])->description('Only photos taken within radius_km of this place.'),
            'after_id' => $schema->integer()
                ->description('Only photos with a greater id. Use next_after_id from the previous page.')
                ->default(0),
            'limit' => $schema->integer()
                ->description('Photos per page. Max ' . self::MAX_LIMIT . '.')
                ->default(self::DEFAULT_LIMIT),
        ];
    }

    private function photo(Photo $photo): array
    {
        $rel = $photo->rel;

        return [
            'id' => $photo->id,
            'slug' => $photo->slug,
            'status' => McpEnum::value($photo->status),
            'rel' => [
                'type' => $photo->rel_type,
                'id' => $rel->id,
                'slug' => $rel->slug,
                'city_id' => $rel->city_id,
                'date_start' => ($rel instanceof Gig ? $rel->date : $rel->date_start)->toDateTimeLocalString(),
                'date_end' => ($rel instanceof Gig ? $rel->date : $rel->date_end)->toDateTimeLocalString(),
            ],
            'point' => $photo->point === null
                ? null
                : ['lat' => (float) $photo->point->lat, 'lon' => (float) $photo->point->lon],
            'taken_at' => $photo->taken_at?->toDateTimeLocalString(),
            'altitude_cm' => $photo->altitude,
            'speed_meters_per_hour' => $photo->speed,
            'direction_degrees' => $photo->direction,
            'tag_ids' => $photo->tags->pluck('id')->all(),
            'original_url' => $photo->originalUrl(),
        ];
    }
}
