<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\Country;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('create-country')]
#[Title('Create Country')]
#[Description('Creates a new country with bilingual titles. Call list-countries first: use this only when the country is missing. Rejects a duplicate slug. Returns the created country.')]
class CreateCountryTool extends Tool
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique(Country::class, 'slug')],
            'title_ru' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'emoji' => ['nullable', 'string', 'max:20'],
            'hashtags' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.unique' => 'A country with this slug already exists. Call list-countries to find its id.',
        ]);

        $country = new Country;
        $country->slug = $validated['slug'];
        $country->emoji = $validated['emoji'] ?? '';
        $country->title_en = $validated['title_en'];
        $country->title_ru = $validated['title_ru'];
        $country->hashtags = $validated['hashtags'] ?? '';
        $country->save();

        logs()->info('mcp.country_created', [
            'country_id' => $country->id,
            'slug' => $country->slug,
        ]);

        return Response::structured([
            'id' => $country->id,
            'slug' => $country->slug,
            'emoji' => $country->emoji,
            'title_en' => $country->title_en,
            'title_ru' => $country->title_ru,
        ]);
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'emoji' => $schema->string()
                ->description('Flag emoji, for example 🇷🇸.'),
            'hashtags' => $schema->string()
                ->description('Space-separated hashtags with #, for example "#serbia".'),
            'slug' => $schema->string()
                ->description('Lowercase latin URL slug, for example "serbia". Must be unique.')
                ->required(),
            'title_en' => $schema->string()
                ->description('English country title.')
                ->required(),
            'title_ru' => $schema->string()
                ->description('Russian country title.')
                ->required(),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'emoji' => $schema->string()->required(),
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
