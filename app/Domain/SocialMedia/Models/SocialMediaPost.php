<?php

namespace App\Domain\SocialMedia\Models;

use App\Domain\HasBreadcrumb;
use App\Domain\Life\Models\Photo;
use App\Domain\SocialMedia\Observer\SocialMediaPostObserver;
use App\Domain\SocialMedia\Policy\SocialMediaPostPolicy;
use App\Domain\SocialMedia\SocialMediaPostStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $photo_id
 * @property string $caption
 * @property SocialMediaPostStatus $status
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property-read \Carbon\CarbonImmutable|null $published_at
 * @property-write \DateTimeInterface|string|null $published_at
 * @property \Carbon\CarbonImmutable|null $excluded_at
 * @property Photo $photo
 * @property User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(SocialMediaPostObserver::class)]
#[UsePolicy(SocialMediaPostPolicy::class)]
class SocialMediaPost extends Model implements HasBreadcrumb
{
    // Relations
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function breadcrumb(): string
    {
        return "#{$this->id}";
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'status' => SocialMediaPostStatus::class,
            'excluded_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
