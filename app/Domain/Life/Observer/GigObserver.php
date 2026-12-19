<?php

namespace App\Domain\Life\Observer;

use App\Domain\Life\Models\Gig;
use App\Utilities\CacheHelper;
use Illuminate\Support\Str;

class GigObserver
{
    public function __construct(private CacheHelper $cache) {}

    public function deleted(): void
    {
        $this->cache->forgetGigs();
        $this->cache->forgetPhotoPoints();
    }

    public function deleting(Gig $gig): void
    {
        if ($gig->photos()->exists()) {
            throw new \DomainException('Gig with photos cannot be deleted.');
        }
    }

    public function saved(Gig $gig): void
    {
        $this->cache->forgetGigs();

        if ($gig->wasChanged(['slug', 'title_ru', 'title_en', 'date'])) {
            $this->cache->forgetPhotoPoints();
        }
    }

    public function saving(Gig $gig): void
    {
        $this->maintainConsistency($gig);
    }

    private function maintainConsistency(Gig $gig): void
    {
        $gig->slug = Str::trim($gig->slug);
        $gig->title_en = Str::trim($gig->title_en);
        $gig->title_ru = Str::trim($gig->title_ru);
        $gig->meta_image = Str::trim($gig->meta_image);
        $gig->meta_description_en = Str::trim($gig->meta_description_en);
        $gig->meta_description_ru = Str::trim($gig->meta_description_ru);
    }
}
