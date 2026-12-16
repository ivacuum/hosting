<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Action\FillEmptyPhotoMetadataAction;
use App\Domain\Life\Models\Photo;
use App\Domain\Life\PhotoMetadataField;
use App\Domain\Spatial\Point;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-photo-metadata')]
#[Title('Update Photo Metadata')]
#[Description('Fills empty EXIF metadata of photos. A field that already has a value is never overwritten, so repeating a call changes nothing. Omitted and null fields are skipped. Field names and units match list-photos.')]
#[IsIdempotent]
#[IsDestructive(false)]
class UpdatePhotoMetadataTool extends Tool
{
    private const int MAX_PHOTOS = 200;

    public function __construct(private FillEmptyPhotoMetadataAction $fillEmptyPhotoMetadata) {}

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:' . self::MAX_PHOTOS],
            'photos.*.id' => ['required', 'integer', 'distinct'],
            'photos.*.point' => ['nullable', 'array:lat,lon'],
            'photos.*.point.lat' => ['required_with:photos.*.point', 'numeric', 'between:-90,90'],
            'photos.*.point.lon' => ['required_with:photos.*.point', 'numeric', 'between:-180,180'],
            'photos.*.taken_at' => ['nullable', 'date_format:Y-m-d\TH:i:s'],
            'photos.*.altitude_cm' => ['nullable', 'integer', 'between:-100000,1500000'],
            'photos.*.speed_meters_per_hour' => ['nullable', 'integer', 'between:0,1500000'],
            'photos.*.direction_degrees' => ['nullable', 'integer', 'between:0,359'],
        ]);

        $inputs = $request->array('photos');

        $photos = Photo::query()
            ->whereIn('id', array_column($inputs, 'id'))
            ->get()
            ->keyBy('id');

        $updated = [];
        $notFound = [];

        foreach ($inputs as $input) {
            $photo = $photos->get($input['id']);

            if ($photo === null) {
                $notFound[] = $input['id'];

                continue;
            }

            $filled = $this->fillEmptyPhotoMetadata->execute($photo, [
                ...$input,
                PhotoMetadataField::Point->value => isset($input['point'])
                    ? new Point((string) $input['point']['lat'], (string) $input['point']['lon'])
                    : null,
            ]);

            if ($filled === []) {
                continue;
            }

            logs()->info('mcp.photo_metadata_filled', [
                'photo_id' => $photo->id,
                'fields' => array_intersect_key($input, $filled),
            ]);

            $updated[] = ['id' => $photo->id, 'filled' => array_keys($filled)];
        }

        return Response::structured([
            'updated' => $updated,
            'not_found' => $notFound,
        ]);
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'updated' => $schema->array()
                ->description('Photos where at least one empty field was filled. Photos with nothing to fill are omitted.')
                ->items($schema->object([
                    'id' => $schema->integer()->required(),
                    'filled' => $schema->array()->items($schema->string()->enum(array_column(PhotoMetadataField::cases(), 'value')))->required(),
                ]))
                ->required(),
            'not_found' => $schema->array()->items($schema->integer())->required(),
        ];
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'photos' => $schema->array()
                ->description('Up to ' . self::MAX_PHOTOS . ' photos.')
                ->items($schema->object([
                    'id' => $schema->integer()->required(),
                    'point' => $schema->object([
                        'lat' => $schema->number()->required(),
                        'lon' => $schema->number()->required(),
                    ])->nullable(),
                    'taken_at' => $schema->string()->description('Local time without timezone, e.g. 2019-07-14T16:20:05')->nullable(),
                    'altitude_cm' => $schema->integer()->nullable(),
                    'speed_meters_per_hour' => $schema->integer()->nullable(),
                    'direction_degrees' => $schema->integer()->description('0–359')->nullable(),
                ]))
                ->required(),
        ];
    }
}
