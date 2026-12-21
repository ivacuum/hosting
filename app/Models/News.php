<?php

namespace App\Models;

use App\Domain\CommentStatus;
use App\Domain\HasBreadcrumb;
use App\Domain\Locale;
use App\Domain\NewsStatus;
use App\Http\Controllers\NewsController;
use App\Observers\NewsObserver;
use App\Policies\NewsPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use League\CommonMark\CommonMarkConverter;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $markdown
 * @property string $html
 * @property-read Locale $locale
 * @property-write Locale|string $locale
 * @property NewsStatus $status
 * @property int $views
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property \Illuminate\Support\Collection<int, Comment> $comments
 * @property \Illuminate\Support\Collection<int, Comment> $commentsPublished
 * @property \Illuminate\Support\Collection<int, Email> $emails
 * @property User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(NewsObserver::class)]
#[UsePolicy(NewsPolicy::class)]
class News extends Model implements HasBreadcrumb
{
    #[\Override]
    protected $attributes = [
        'status' => NewsStatus::Hidden,
        'markdown' => '',
    ];

    // Relations
    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'rel');
    }

    /** @return MorphMany<Comment, $this> */
    public function commentsPublished(): MorphMany
    {
        return $this->comments()->where('status', CommentStatus::Published);
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(Email::class, 'rel');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function breadcrumb(): string
    {
        return $this->title;
    }

    public function canBeCommented(): bool
    {
        return $this->status === NewsStatus::Published;
    }

    public function www(string|null $anchor = null): string
    {
        return path([NewsController::class, 'show'], $this->id) . $anchor;
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'views' => 'int',
            'locale' => Locale::class,
            'status' => NewsStatus::class,
            'user_id' => 'int',
        ];
    }

    protected function markdown(): Attribute
    {
        return Attribute::make(
            set: static fn ($value) => [
                'markdown' => $value,
                'html' => new CommonMarkConverter()
                    ->convert($value)
                    ->getContent(),
            ],
        );
    }
}
