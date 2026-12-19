<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $email
 * @property string $token
 * @property \Carbon\CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
#[Table(key: 'email', keyType: 'string', incrementing: false)]
class PasswordResetToken extends Model
{
    use MassPrunable;

    public const string|null UPDATED_AT = null;

    public function prunable()
    {
        return self::query()
            ->where('created_at', '<', now()->subMinutes(config('auth.passwords.users.expire')));
    }
}
