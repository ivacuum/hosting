<?php

namespace App\Domain\Magnet\Models;

use App\Domain\CommentStatus;
use App\Domain\Config;
use App\Domain\HasBreadcrumb;
use App\Domain\Magnet\Action\FindRelatedMagnetsAction;
use App\Domain\Magnet\Action\FindTagsInMagnetTitleAction;
use App\Domain\Magnet\Action\FormatMagnetDateAction;
use App\Domain\Magnet\MagnetCategory;
use App\Domain\Magnet\MagnetStatus;
use App\Domain\Magnet\Observer\MagnetObserver;
use App\Domain\Magnet\Policy\MagnetPolicy;
use App\Domain\Magnet\Scope\MagnetPublishedScope;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property int $user_id
 * @property-read MagnetCategory $category_id
 * @property-write MagnetCategory|int $category_id
 * @property int $rto_id
 * @property string $title
 * @property string $html
 * @property string $related_query
 * @property int $size
 * @property string $info_hash
 * @property string $announcer
 * @property MagnetStatus $status
 * @property int $clicks
 * @property int $views
 * @property-read \Carbon\CarbonImmutable|null $registered_at
 * @property-write \DateTimeInterface|string|null $registered_at
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property \Illuminate\Database\Eloquent\Collection<int, Comment> $comments
 * @property \Illuminate\Database\Eloquent\Collection<int, Comment> $commentsPublished
 * @property \App\Models\User $user
 * @property-read int $comments_count
 *
 * @mixin \Eloquent
 */
#[ObservedBy(MagnetObserver::class)]
#[UsePolicy(MagnetPolicy::class)]
#[Hidden(['html'])]
class Magnet extends Model implements HasBreadcrumb
{
    use Notifiable;
    use Searchable;

    public const array LIST_COLUMNS = [
        'id',
        'category_id',
        'rto_id',
        'title',
        'size',
        'info_hash',
        'announcer',
        'clicks',
        'views',
        'registered_at',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function breadcrumb(): string
    {
        return $this->shortTitle();
    }

    public function canBeCommented(): bool
    {
        return $this->status === MagnetStatus::Published;
    }

    public function externalLink(): string
    {
        return "https://rutracker.org/forum/viewtopic.php?t={$this->rto_id}";
    }

    public static function externalSearchLink(string $query): string
    {
        return 'https://rutracker.org/forum/tracker.php?nm=' . rawurlencode($query);
    }

    public function fullDate(): string
    {
        return resolve(FormatMagnetDateAction::class)
            ->execute($this->registered_at);
    }

    public function incrementClicks(): void
    {
        Model::withoutTimestamps(fn () => $this->increment('clicks'));

        event(new \App\Events\Stats\TorrentMagnetClicked);
    }

    public function isAnonymous(): bool
    {
        return $this->user_id === Config::MagnetAnonymousReleaser->get();
    }

    public function magnet(): string
    {
        return "magnet:?xt=urn:btih:{$this->info_hash}&tr=" . urlencode($this->announcer) . '&dn=' . rawurlencode(\Str::limit($this->title, 100, ''));
    }

    public function relatedIds(): array
    {
        return resolve(FindRelatedMagnetsAction::class)
            ->execute($this);
    }

    public function relatedMagnets()
    {
        if (!count($ids = $this->relatedIds())) {
            return collect();
        }

        return $this->whereIn('id', $ids)
            ->tap(new MagnetPublishedScope)
            ->get(static::LIST_COLUMNS);
    }

    public function searchableAs(): string
    {
        return 'vac_torrents_v1';
    }

    // Заголовок без скобок
    public function shortTitle(): string
    {
        return str_replace('  ', ' ', preg_replace('/\([^)]+\)|\[[^\]]+\]/', '', $this->title));
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status->isPublished();
    }

    public function titleTags(): array
    {
        return resolve(FindTagsInMagnetTitleAction::class)
            ->execute($this->title);
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'text' => strip_tags($this->html),
            'title' => $this->title,
            'category_id' => $this->category_id->value,
        ];
    }

    public function www(string|null $anchor = null): string
    {
        return to('magnets/{magnet}', $this->id) . $anchor;
    }

    public function wwwAcp(): string
    {
        return to('acp/magnets/{magnet}', $this->id);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'size' => 'int',
            'views' => 'int',
            'clicks' => 'int',
            'rto_id' => 'int',
            'status' => MagnetStatus::class,
            'user_id' => 'int',
            'category_id' => MagnetCategory::class,
            'registered_at' => 'datetime',
        ];
    }
}
