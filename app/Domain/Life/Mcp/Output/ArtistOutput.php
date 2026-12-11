<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\Models\Artist;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class ArtistOutput
{
    public static function fromModel(Artist $artist): array
    {
        return [
            'id' => $artist->id,
            'slug' => $artist->slug,
            'title' => $artist->title,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'slug' => $schema->string()->required(),
            'title' => $schema->string()->required(),
        ];
    }
}
