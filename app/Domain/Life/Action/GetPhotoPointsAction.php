<?php

namespace App\Domain\Life\Action;

use App\Domain\CacheKey;
use App\Domain\Life\Models\Photo;
use App\Domain\Life\Scope\PhotoForTripScope;
use App\Domain\Life\Scope\PhotoOnMapScope;
use App\Domain\Life\Scope\PhotoPublishedScope;
use App\Http\Response\PhotoPointCollectionResponse;
use Illuminate\Cache\Repository;

class GetPhotoPointsAction
{
    public function __construct(private Repository $cache) {}

    public function execute(int|null $tripId): string
    {
        if ($tripId !== null) {
            return $this->photoPoints($tripId);
        }

        $key = CacheKey::PhotosPoints;

        return $this->cache->remember(
            $key->key(app()->getLocale()),
            $key->ttl(),
            fn (): string => $this->photoPoints(null),
        );
    }

    private function photoPoints(int|null $tripId): string
    {
        $photos = Photo::query()
            ->tap(new PhotoForTripScope($tripId))
            ->tap(new PhotoPublishedScope)
            ->tap(new PhotoOnMapScope)
            ->orderBy('id')
            ->get();

        return json_encode(new PhotoPointCollectionResponse($photos), JSON_THROW_ON_ERROR);
    }
}
