<?php

namespace App\Models;

use App\Domain\ChatMessageStatus;
use App\Domain\HasBreadcrumb;
use App\Observers\ChatMessageObserver;
use App\Policies\ChatMessagePolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use League\CommonMark\CommonMarkConverter;

/**
 * @property int $id
 * @property int $user_id
 * @property ChatMessageStatus $status
 * @property string $text
 * @property string $html
 * @property string $ip
 * @property-read \Carbon\CarbonImmutable $created_at
 * @property-write \DateTimeInterface|string|null $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property User $user
 *
 * @mixin \Eloquent
 */
#[ObservedBy(ChatMessageObserver::class)]
#[UsePolicy(ChatMessagePolicy::class)]
class ChatMessage extends Model implements HasBreadcrumb
{
    use Notifiable;

    // Relations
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
            'status' => ChatMessageStatus::class,
            'user_id' => 'int',
        ];
    }

    protected function text(): Attribute
    {
        return Attribute::make(
            set: static function ($value) {
                $converter = new CommonMarkConverter([
                    'html_input' => 'escape',
                    'max_nesting_level' => 15,
                    'allow_unsafe_links' => false,
                ]);

                return [
                    'text' => $value,
                    'html' => $converter->convert($value)->getContent(),
                ];
            }
        );
    }
}
