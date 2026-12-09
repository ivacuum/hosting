<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\Artist;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-artists')]
#[Title('List Artists')]
#[Description('Returns all artists. Every gig belongs to one artist. Artist titles are not translated. slug is the URL part of the public artist page.')]
#[IsReadOnly]
class ListArtistsTool extends Tool
{
    public function handle()
    {
        $artists = Artist::query()
            ->orderBy('title')
            ->get(['id', 'slug', 'title'])
            ->map(fn (Artist $artist) => [
                'id' => $artist->id,
                'slug' => $artist->slug,
                'title' => $artist->title,
            ]);

        return Response::structured([
            'artists' => $artists->all(),
            'total' => $artists->count(),
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'artists' => $schema->array()
                ->description('List of artists.')
                ->items($schema->object([
                    'id' => $schema->integer()->required(),
                    'slug' => $schema->string()->required(),
                    'title' => $schema->string()->required(),
                ]))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of artists.')
                ->required(),
        ];
    }
}
