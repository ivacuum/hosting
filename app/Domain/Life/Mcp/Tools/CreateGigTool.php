<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\GigStatus;
use App\Domain\Life\Models\Artist;
use App\Domain\Life\Models\City;
use App\Domain\Life\Models\Gig;
use App\Domain\Life\Rule\LifeSlug;
use App\Domain\Mcp\McpEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('create-gig')]
#[Title('Create Gig')]
#[Description('Creates a new gig (concert) of an existing artist in an existing city. Call list-gigs first: use this only when the gig is missing. Call list-artists and list-cities for the ids, or create-artist and create-city when they are missing too. The gig is created hidden, so it is not public until the owner publishes it. The slug must be unique across cities, trips, gigs, and artists because they share one URL space. Returns the created gig.')]
class CreateGigTool extends Tool
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'artist_id' => ['required', 'integer', Rule::exists(Artist::class, 'id')],
            'city_id' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'slug' => [...LifeSlug::rules(new Gig), 'max:255', 'regex:/^[a-z0-9._-]+$/'],
            'date' => ['required', 'date_format:Y-m-d'],
            'title_ru' => ['nullable', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.unique' => 'This slug is already used by a city, trip, gig, or artist. Call list-gigs to check whether the gig exists.',
        ]);

        $artist = Artist::query()->findOrFail($validated['artist_id']);

        $gig = new Gig;
        $gig->artist_id = $artist->id;
        $gig->city_id = $validated['city_id'];
        $gig->slug = $validated['slug'];
        $gig->status = GigStatus::Hidden;
        $gig->date = $validated['date'];
        $gig->title_en = $validated['title_en'] ?? $artist->title;
        $gig->title_ru = $validated['title_ru'] ?? $artist->title;
        $gig->save();

        logs()->info('mcp.gig_created', [
            'gig_id' => $gig->id,
            'artist_id' => $gig->artist_id,
            'city_id' => $gig->city_id,
            'slug' => $gig->slug,
        ]);

        return Response::structured([
            'id' => $gig->id,
            'artist_id' => $gig->artist_id,
            'city_id' => $gig->city_id,
            'slug' => $gig->slug,
            'title_ru' => $gig->title_ru,
            'title_en' => $gig->title_en,
            'date' => $gig->date->toDateString(),
            'status' => McpEnum::value($gig->status),
        ]);
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'artist_id' => $schema->integer()
                ->description('id from list-artists.')
                ->required(),
            'city_id' => $schema->integer()
                ->description('id from list-cities.')
                ->required(),
            'date' => $schema->string()
                ->description('Concert day, e.g. 2024-05-18.')
                ->required(),
            'slug' => $schema->string()
                ->description('Lowercase artist slug and dot-separated year, for example "rammstein.2019". When the artist already has a gig that year, add the month or the city slug: "rammstein.2016.07", "rammstein.2019.spb".')
                ->required(),
            'title_en' => $schema->string()
                ->description('English gig title. Defaults to the artist title.'),
            'title_ru' => $schema->string()
                ->description('Russian gig title. Defaults to the artist title.'),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'artist_id' => $schema->integer()->required(),
            'city_id' => $schema->integer()->required(),
            'date' => $schema->string()->required(),
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'status' => $schema->string()->enum(McpEnum::values(GigStatus::class))->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
