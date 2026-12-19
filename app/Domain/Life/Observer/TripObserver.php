<?php

namespace App\Domain\Life\Observer;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\PhotoStatus;
use App\Utilities\CacheHelper;
use Illuminate\Support\Str;

class TripObserver
{
    public function __construct(private CacheHelper $cache) {}

    public function deleting(Trip $trip): void
    {
        if ($trip->photos()->exists()) {
            throw new \DomainException('Trip with photos cannot be deleted.');
        }

        \DB::transaction(static function () use ($trip) {
            $trip->comments->each->delete();
        });
    }

    public function deleted(): void
    {
        $this->cache->forgetTrips();
        $this->cache->forgetPhotoPoints();
    }

    public function saved(): void
    {
        $this->cache->forgetTrips();
    }

    public function saving(Trip $trip): void
    {
        $this->maintainConsistency($trip);
    }

    public function updated(Trip $trip): void
    {
        $this->updateTripPhotosSlugPrefix($trip);
        $this->toggleTripPhotosStatus($trip);

        if ($trip->wasChanged(['slug', 'title_ru', 'title_en', 'date_start', 'date_end'])) {
            $this->cache->forgetPhotoPoints();
        }
    }

    // Публикация фотографий вслед за публикацией поездки (и наоборот)
    protected function toggleTripPhotosStatus(Trip $trip)
    {
        if (!$trip->wasChanged('status')) {
            return;
        }

        $status = $trip->status->isPublished()
            ? PhotoStatus::Published
            : PhotoStatus::Hidden;

        foreach ($trip->photos as $photo) {
            $photo->status = $status;
            $photo->save();
        }
    }

    protected function updateTripPhotosSlugPrefix(Trip $trip)
    {
        if (!$trip->wasChanged('slug')) {
            return;
        }

        foreach ($trip->photos as $photo) {
            $photo->newSlugPrefix($trip->slug);
            $photo->save();
        }
    }

    private function maintainConsistency(Trip $trip): void
    {
        if ($trip->date_end->isBefore($trip->date_start)) {
            throw new \InvalidArgumentException('Trip end date must be on or after its start date.');
        }

        $trip->slug = Str::trim($trip->slug);
        $trip->markdown = Str::trim($trip->markdown);
        $trip->title_en = Str::trim($trip->title_en);
        $trip->title_ru = Str::trim($trip->title_ru);
        $trip->meta_image = Str::trim($trip->meta_image);
        $trip->meta_title_en = Str::trim($trip->meta_title_en);
        $trip->meta_title_ru = Str::trim($trip->meta_title_ru);
        $trip->meta_description_en = Str::trim($trip->meta_description_en);
        $trip->meta_description_ru = Str::trim($trip->meta_description_ru);
    }
}
