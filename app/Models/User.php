<?php

namespace App\Models;

use App\Domain\Avatar\Avatar;
use App\Domain\HasBreadcrumb;
use App\Domain\Life\Models\Trip;
use App\Domain\Locale;
use App\Domain\Magnet\Models\Magnet;
use App\Domain\NotificationDeliveryMethod;
use App\Domain\SocialMedia\Models\SocialMediaToken;
use App\Domain\UserStatus;
use App\Mail\ResetPasswordMail;
use App\Observers\UserObserver;
use App\Policies\UserPolicy;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $email
 * @property string|null $login
 * @property string $password
 * @property string $salt
 * @property UserStatus $status
 * @property Locale $locale
 * @property int $magnet_short_title
 * @property NotificationDeliveryMethod $notification_delivery_method
 * @property string $avatar
 * @property int $telegram_id
 * @property string $ip
 * @property string $activation_token
 * @property string $remember_token
 * @property bool $root
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property-read \Carbon\CarbonImmutable|null $last_login_at
 * @property-write \DateTimeInterface|string|null $last_login_at
 * @property \Carbon\CarbonImmutable $password_changed_at
 * @property \Carbon\CarbonImmutable $email_verified_at
 * @property \Carbon\CarbonImmutable|null $telegram_linked_at
 * @property \Illuminate\Database\Eloquent\Collection<int, ChatMessage> $chatMessages
 * @property \Illuminate\Database\Eloquent\Collection<int, Comment> $comments
 * @property \Illuminate\Database\Eloquent\Collection<int, Email> $emails
 * @property \Illuminate\Database\Eloquent\Collection<int, Email> $receivedEmails
 * @property \Illuminate\Database\Eloquent\Collection<int, ExternalIdentity> $externalIdentities
 * @property \Illuminate\Database\Eloquent\Collection<int, Image> $images
 * @property \Illuminate\Database\Eloquent\Collection<int, Magnet> $magnets
 * @property \Illuminate\Database\Eloquent\Collection<int, News> $news
 * @property \Illuminate\Database\Eloquent\Collection<int, SocialMediaToken> $socialMediaTokens
 * @property \Illuminate\Database\Eloquent\Collection<int, Trip> $trips
 * @property-read int $chat_messages_count
 * @property-read int $comments_count
 * @property-read int $emails_count
 * @property-read int $images_count
 * @property-read int $issues_count
 * @property-read int $magnets_count
 * @property-read int $trips_count
 *
 * @mixin \Eloquent
 */
#[ObservedBy(UserObserver::class)]
#[UsePolicy(UserPolicy::class)]
#[Hidden(['password', 'salt', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends \Illuminate\Foundation\Auth\User implements HasBreadcrumb, HasLocalePreference
{
    use Notifiable;

    #[\Override]
    protected $attributes = [
        'ip' => '',
        'salt' => '',
        'login' => null,
        'avatar' => '',
        'password' => '',
        'remember_token' => null,
        'notification_delivery_method' => NotificationDeliveryMethod::Disabled,
    ];

    // Relations
    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->chaperone();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->chaperone();
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(Email::class, 'rel')->chaperone();
    }

    public function externalIdentities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class)->chaperone();
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class)->chaperone();
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class)->chaperone();
    }

    public function magnets(): HasMany
    {
        return $this->hasMany(Magnet::class)->chaperone();
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class)->chaperone();
    }

    public function receivedEmails(): HasMany
    {
        return $this->hasMany(Email::class)->chaperone();
    }

    public function socialMediaTokens(): HasMany
    {
        return $this->hasMany(SocialMediaToken::class)->chaperone();
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class)->chaperone();
    }

    // Methods
    public function activate(): bool
    {
        if ($this->status === UserStatus::Inactive) {
            $this->status = UserStatus::Active;
            $this->activation_token = '';
            $this->save();

            return true;
        }

        return false;
    }

    public function avatarName(): string
    {
        return mb_strtoupper(mb_substr($this->login ?: $this->email, 0, 1));
    }

    public function avatarUrl(): string
    {
        return $this->avatar
            ? app(Avatar::class)->url($this->avatar)
            : '';
    }

    public function breadcrumb(): string
    {
        return $this->email ?? '';
    }

    public function displayName(): string
    {
        return $this->login ?: $this->email;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isAdmin(): bool
    {
        return $this->isRoot();
    }

    public function isOldPasswordCorrect(#[\SensitiveParameter] $password): bool
    {
        if ($this->salt && $this->password === md5($password . $this->salt)) {
            return true;
        }

        if (!$this->salt && $this->password === md5($password)) {
            return true;
        }

        return false;
    }

    public function isPasswordOld(): bool
    {
        return strlen($this->password) === 32;
    }

    public function isRoot(): bool
    {
        return $this->root;
    }

    #[\Override]
    public function preferredLocale(): string|null
    {
        return $this->locale->value;
    }

    public function publicName(): string
    {
        return $this->login ?: "user #{$this->id}";
    }

    #[\Override]
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        \Mail::to($this)->send(new ResetPasswordMail($token));
    }

    public function uploadAvatar(UploadedFile $file): string
    {
        $avatar = app(Avatar::class);

        $filename = $avatar->upload($file, $this->id);

        $this->avatar = $filename;
        $this->save();

        return $avatar->url($filename);
    }

    public function www(): string
    {
        return to('users/{user}', $this->id);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'root' => 'bool',
            'locale' => Locale::class,
            'status' => UserStatus::class,
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'magnet_short_title' => 'int',
            'telegram_linked_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'notification_delivery_method' => NotificationDeliveryMethod::class,
        ];
    }

    protected function password(): Attribute
    {
        return Attribute::make(
            set: static fn ($value) => $value
                ? \Hash::make($value)
                : '',
        );
    }
}
