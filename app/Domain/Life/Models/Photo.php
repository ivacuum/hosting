<?php

namespace App\Domain\Life\Models;

use App\Cast;
use App\Domain\Life\Observer\PhotoObserver;
use App\Domain\Life\PhotoStatus;
use App\Domain\Life\Policy\PhotoPolicy;
use App\Domain\SocialMedia\Models\SocialMediaPost;
use App\Domain\Spatial;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $rel_id
 * @property string $rel_type
 * @property string $slug
 * @property Spatial\Point|null $point
 * @property PhotoStatus $status
 * @property int $views
 * @property int|null $altitude
 * @property int|null $direction
 * @property int|null $speed
 * @property-read \Carbon\CarbonImmutable|null $taken_at
 * @property-write \DateTimeInterface|string|null $taken_at
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property Gig|Trip $rel
 * @property SocialMediaPost $socialMediaPost
 * @property \Illuminate\Database\Eloquent\Collection<int, Tag> $tags
 * @property User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(PhotoObserver::class)]
#[UsePolicy(PhotoPolicy::class)]
class Photo extends Model
{
    // Relations
    public function rel(): MorphTo
    {
        return $this->morphTo();
    }

    public function socialMediaPost(): HasOne
    {
        return $this->hasOne(SocialMediaPost::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'rel', 'taggable')
            ->orderBy(Tag::titleField());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function altitudeInMeters(): int|null
    {
        return $this->altitude === null
            ? null
            : (int) round($this->altitude / 100);
    }

    public function breadcrumb(): string
    {
        return str_replace('/', ' / ', $this->slug);
    }

    public function deleteFiles(): bool
    {
        return \Storage::disk('photos')->delete($this->isGig() ? "gigs/{$this->slug}" : $this->slug);
    }

    public function filename(): string
    {
        return explode('/', $this->slug)[1];
    }

    public function folder(): string
    {
        return explode('/', $this->slug)[0];
    }

    public function isGig(): bool
    {
        return $this->rel_type === (new Gig)->getMorphClass();
    }

    public function isOnMap(): bool
    {
        return $this->point !== null;
    }

    public function isPublished(): bool
    {
        return $this->status === PhotoStatus::Published;
    }

    public function mobileUrl(): string
    {
        return $this->isGig()
            ? "https://life.ivacuum.org/-/1000x750/gigs/{$this->slug}"
            : "https://life.ivacuum.org/-/1000x750/{$this->slug}";
    }

    public function newSlugPrefix(string $newPrefix): void
    {
        [, $filename] = explode('/', $this->slug);

        $this->slug = "{$newPrefix}/{$filename}";
    }

    public function originalR2Url(): string
    {
        return $this->isGig()
            ? "https://life-r2.ivacuum.org/gigs/{$this->slug}"
            : "https://life-r2.ivacuum.org/{$this->slug}";
    }

    public function originalUrl(): string
    {
        return $this->isGig()
            ? "https://life.ivacuum.org/gigs/{$this->slug}"
            : "https://life.ivacuum.org/{$this->slug}";
    }

    public function speedInKmPerHour(): int|null
    {
        return $this->speed === null
            ? null
            : (int) round($this->speed / 1000 * 3.6);
    }

    public function thumbnailUrl(): string
    {
        return $this->isGig()
            ? "https://life.ivacuum.org/-/500x375/gigs/{$this->slug}"
            : "https://life.ivacuum.org/-/500x375/{$this->slug}";
    }

    public function www(): string
    {
        return to('photos/{photo}', $this->id);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'point' => Cast\PointCast::class,
            'views' => 'int',
            'rel_id' => 'int',
            'status' => PhotoStatus::class,
            'taken_at' => 'datetime',
            'user_id' => 'int',
        ];
    }
}
