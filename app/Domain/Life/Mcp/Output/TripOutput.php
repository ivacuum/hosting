<?php

namespace App\Domain\Life\Mcp\Output;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\TripStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;

class TripOutput
{
    public static function fromModel(Trip $trip): array
    {
        return [
            'id' => $trip->id,
            'city_id' => $trip->city_id,
            'slug' => $trip->slug,
            'title_ru' => $trip->title_ru,
            'title_en' => $trip->title_en,
            'date_start' => $trip->date_start->toDateTimeLocalString(),
            'date_end' => $trip->date_end->toDateTimeLocalString(),
            'status' => mb_strtolower($trip->status->name),
            'meta_description_ru' => $trip->meta_description_ru,
            'meta_description_en' => $trip->meta_description_en,
            'meta_image' => $trip->meta_image,
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'city_id' => $schema->integer()->required(),
            'date_end' => $schema->string()->description('Local time without timezone, e.g. 2019-07-16T21:40:00')->required(),
            'date_start' => $schema->string()->description('Local time without timezone, e.g. 2019-07-14T09:15:00. Orders trips that start on the same day.')->required(),
            'id' => $schema->integer()->required(),
            'meta_description_en' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
            'meta_description_ru' => $schema->string()->description('Search engine and link preview description. Empty when not written yet.')->required(),
            'meta_image' => $schema->string()->description('Link preview image: a photo file name like IMG_1234.jpg within the trip, or a full URL. Empty when not set.')->required(),
            'slug' => $schema->string()->required(),
            'status' => $schema->string()
                ->enum(array_map(fn (TripStatus $status) => mb_strtolower($status->name), TripStatus::cases()))
                ->required(),
            'title_en' => $schema->string()->required(),
            'title_ru' => $schema->string()->required(),
        ];
    }
}
