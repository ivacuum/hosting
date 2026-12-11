<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\GigStatus;
use App\Domain\Life\Models\Gig;
use App\Domain\Mcp\McpEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class GigOutput
{
    public static function fromModel(Gig $gig): array
    {
        return [
            'id' => $gig->id,
            'artist_id' => $gig->artist_id,
            'city_id' => $gig->city_id,
            'slug' => $gig->slug,
            'title_ru' => $gig->title_ru,
            'title_en' => $gig->title_en,
            'date' => $gig->date->toDateTimeLocalString(),
            'status' => McpEnum::value($gig->status),
            'meta_description_ru' => $gig->meta_description_ru,
            'meta_description_en' => $gig->meta_description_en,
            'meta_image' => $gig->meta_image,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'artist_id' => $schema->integer()->required(),
            'city_id' => $schema->integer()->required(),
            'date' => $schema->string()->description('When the gig starts. Local time without timezone, e.g. 2019-07-14T20:00:00')->required(),
            'id' => $schema->integer()->required(),
            'meta_description_en' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
            'meta_description_ru' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
            'meta_image' => $schema->string()->description('Link preview image URL. Empty when not set.')->required(),
            'slug' => $schema->string()->required(),
            'status' => $schema->string()->enum(McpEnum::values(GigStatus::class))->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
