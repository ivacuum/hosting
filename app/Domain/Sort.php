<?php

namespace App\Domain;

readonly class Sort
{
    public function __construct(
        public string $key,
        public SortDirection $direction,
    ) {}

    public static function asc(string $key): self
    {
        return new self($key, SortDirection::Asc);
    }

    public static function desc(string $key): self
    {
        return new self($key, SortDirection::Desc);
    }

    public static function fromString(string $value): self
    {
        if (str_starts_with($value, '-')) {
            return self::desc(substr($value, 1));
        }

        return self::asc($value);
    }

    public function toString(): string
    {
        return $this->direction === SortDirection::Asc
            ? $this->key
            : "-{$this->key}";
    }
}
