<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\ArtistOutput;
use App\Domain\Life\Models\Artist;
use App\Domain\Life\Rule\LifeSlug;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-artist')]
#[Title('Create Artist')]
#[Description('Creates a new artist. Call list-artists first: use this only when the artist is missing. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created artist.')]
#[IsDestructive(false)]
class CreateArtistTool extends Tool
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'slug' => LifeSlug::rules(new Artist),
            'title' => ['required', 'string', 'max:255'],
        ], [
            'slug.unique' => 'This slug is already used by a city, trip, gig, or artist. Call list-artists to check whether the artist exists.',
        ]);

        $artist = new Artist;
        $artist->slug = $validated['slug'];
        $artist->title = $validated['title'];
        $artist->save();

        logs()->info('mcp.artist_created', [
            'artist_id' => $artist->id,
            'slug' => $artist->slug,
        ]);

        return Response::structured(ArtistOutput::fromModel($artist));
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()
                ->description('Lowercase latin URL slug, for example "rammstein".')
                ->required(),
            'title' => $schema->string()
                ->description('Artist name as the artist writes it, for example "Rammstein".')
                ->required(),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return ArtistOutput::schema($schema);
    }
}
