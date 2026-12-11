<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\Models\Tag;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class TagOutput
{
    public static function fromModel(Tag $tag): array
    {
        return [
            'id' => $tag->id,
            'title_ru' => $tag->title_ru,
            'title_en' => $tag->title_en,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
