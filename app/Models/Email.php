<?php

namespace App\Models;

use App\Domain\HasBreadcrumb;
use App\Domain\Locale;
use App\Http\Controllers\MailController;
use App\Observers\EmailObserver;
use App\Policies\EmailPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $rel_type
 * @property int $rel_id
 * @property string $to
 * @property string $template
 * @property Locale $locale
 * @property int $clicks
 * @property int $views
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property \App\Models\User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(EmailObserver::class)]
#[UsePolicy(EmailPolicy::class)]
class Email extends Model implements HasBreadcrumb
{
    private const string TIMESTAMP_FORMAT = 'YmdHis';

    // Relations
    public function rel(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Methods
    public function breadcrumb(): string
    {
        return "Письмо #{$this->id}";
    }

    public function getTimestamp(): string
    {
        return $this->created_at->format(self::TIMESTAMP_FORMAT);
    }

    public function hasValidTimestamp(string $timestamp): bool
    {
        return $timestamp === $this->getTimestamp();
    }

    public function incrementClicks(): void
    {
        $this->increment('clicks');
    }

    public function reportLink(): string
    {
        return path([MailController::class, 'report'], [
            $this->getTimestamp(),
            $this->id,
        ]);
    }

    public function signedLink(string $goto, $expiration = null): string
    {
        return \URL::signedRoute('mail.click', [
            'id' => $this->id,
            'goto' => $goto,
            'timestamp' => $this->getTimestamp(),
        ], $expiration);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'user_id' => 'int',
        ];
    }
}
