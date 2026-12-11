<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\GigOutput;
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
#[Description('Returns all gigs (concerts) ordered by start time. Every gig belongs to one artist (artist_id matches id from list-artists) and one city (city_id matches id from list-cities). Photos reference gigs by id. Published gigs link to their page. Inactive gigs are listed publicly without a link.')]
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
                ->description('Total number of gigs.')
                ->required(),
        ];
    }
}
