<?php

namespace App\Models;

use App\Domain\ExternalIdentityProvider;
use App\Domain\HasBreadcrumb;
use App\Policies\ExternalIdentityPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Учетная запись внешнего сервиса
 *
 * @property int $id
 * @property int $user_id
 * @property ExternalIdentityProvider $provider
 * @property string $uid
 * @property string $email
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property \App\Models\User $user
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ExternalIdentityPolicy::class)]
class ExternalIdentity extends Model implements HasBreadcrumb
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breadcrumb(): string
    {
        return $this->email ?: $this->user->email;
    }

    public function externalLink(): string
    {
        return $this->provider->externalLink($this->uid);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'provider' => ExternalIdentityProvider::class,
        ];
    }
}
