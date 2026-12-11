<?php

namespace App\Domain\Life;

enum GigStatus: int
{
    case Inactive = 0;
    case Published = 1;

    public function i18n(): string
    {
        return match ($this) {
            self::Inactive => __('Неактивен'),
            self::Published => __('Опубликован'),
        };
    }

    public function isInactive(): bool
    {
        return $this === self::Inactive;
    }

    public function isPublished(): bool
    {
        return $this === self::Published;
    }

    public static function labels(): array
    {
        return collect(self::cases())
            ->mapWithKeys(static fn (self $case) => [$case->value => $case->i18n()])
            ->all();
    }
}
