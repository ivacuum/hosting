<?php

namespace App\Domain\Life\Observer;

use App\Domain\Life\Models\Photo;
use App\Utilities\CacheHelper;
use Illuminate\Support\Str;

class PhotoObserver
{
    public function __construct(private CacheHelper $cache) {}

    public function deleted(Photo $photo): void
    {
        \DB::afterCommit(static fn () => $photo->deleteFiles());

        $this->cache->forgetMyVisibleTrips();
        $this->cache->forgetPhotoPoints();
    }

    public function deleting(Photo $photo): void
    {
        \DB::transaction(static function () use ($photo) {
            $photo->socialMediaPost()->delete();
            $photo->tags()->detach();
        });
    }

    public function saved(Photo $photo): void
    {
        if ($photo->wasRecentlyCreated || $photo->wasChanged(['rel_type', 'rel_id'])) {
            $this->cache->forgetMyVisibleTrips();
        }

        if ($photo->wasRecentlyCreated || $photo->wasChanged(['point', 'direction', 'status', 'rel_type', 'rel_id', 'slug'])) {
            $this->cache->forgetPhotoPoints();
        }
    }

    public function saving(Photo $photo): void
    {
        $this->maintainConsistency($photo);
    }

    private function maintainConsistency(Photo $photo): void
    {
        $photo->slug = Str::trim($photo->slug);
    }
}
