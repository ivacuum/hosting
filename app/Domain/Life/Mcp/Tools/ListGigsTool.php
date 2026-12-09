<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\GigStatus;
use App\Domain\Life\Models\Gig;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-gigs')]
#[Title('List Gigs')]
#[Description('Returns all gigs (concerts) ordered by date. Every gig belongs to one artist (artist_id matches id from list-artists) and one city (city_id matches id from list-cities). Photos reference gigs by id. Only published gigs are public.')]
#[IsReadOnly]
class ListGigsTool extends Tool
{
    public function handle()
    {
        $gigs = Gig::query()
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
            ->map(fn (Gig $gig) => [
                'id' => $gig->id,
                'artist_id' => $gig->artist_id,
                'city_id' => $gig->city_id,
                'slug' => $gig->slug,
                'title_ru' => $gig->title_ru,
                'title_en' => $gig->title_en,
                'date' => $gig->date->toDateString(),
                'status' => mb_strtolower($gig->status->name),
                'meta_description_ru' => $gig->meta_description_ru,
                'meta_description_en' => $gig->meta_description_en,
                'meta_image' => $gig->meta_image,
            ]);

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
                ->items($schema->object([
                    'artist_id' => $schema->integer()->required(),
                    'city_id' => $schema->integer()->required(),
                    'date' => $schema->string()->description('e.g. 2019-07-14')->required(),
                    'id' => $schema->integer()->required(),
                    'meta_description_en' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
                    'meta_description_ru' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
                    'meta_image' => $schema->string()->description('Link preview image URL. Empty when not set.')->required(),
                    'slug' => $schema->string()->required(),
                    'status' => $schema->string()
                        ->enum(array_map(fn (GigStatus $status) => mb_strtolower($status->name), GigStatus::cases()))
                        ->required(),
                    'title_en' => $schema->string()->required(),
                    'title_ru' => $schema->string()->required(),
                ]))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of gigs.')
                ->required(),
        ];
    }
}
