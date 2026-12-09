<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Models\Country;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-countries')]
#[Title('List Countries')]
#[Description('Returns all countries. Every city, and through it every trip, belongs to one country. The list is bilingual (title_ru / title_en). slug is the URL part of the public country page.')]
#[IsReadOnly]
class ListCountriesTool extends Tool
{
    public function handle()
    {
        $countries = Country::query()
            ->orderBy(Country::titleField())
            ->get(['id', 'slug', 'emoji', 'title_ru', 'title_en'])
            ->map(fn (Country $country) => [
                'id' => $country->id,
                'slug' => $country->slug,
                'emoji' => $country->emoji,
                'title_ru' => $country->title_ru,
                'title_en' => $country->title_en,
            ]);

        return Response::structured([
            'countries' => $countries->all(),
            'total' => $countries->count(),
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'countries' => $schema->array()
                ->description('List of countries.')
                ->items($schema->object([
                    'emoji' => $schema->string()->required(),
                    'id' => $schema->integer()->required(),
                    'slug' => $schema->string()->required(),
                    'title_en' => $schema->string()->required(),
                    'title_ru' => $schema->string()->required(),
                ]))
                ->required(),
            'total' => $schema->integer()
                ->description('Total number of countries.')
                ->required(),
        ];
    }
}
