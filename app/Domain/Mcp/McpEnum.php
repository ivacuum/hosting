<?php

namespace App\Domain\Mcp;

use Illuminate\Support\Str;

class McpEnum
{
    /**
     * @template T of \UnitEnum
     *
     * @param  class-string<T>  $enum
     * @return T
     */
    public static function from(string $enum, string $value): \UnitEnum
    {
        return array_find($enum::cases(), static fn (\UnitEnum $case) => self::value($case) === $value)
            ?? throw new \ValueError("\"{$value}\" is not a valid case of {$enum}");
    }

    public static function value(\UnitEnum $case): string
    {
        return Str::snake($case->name);
    }

    /**
     * @param  class-string<\UnitEnum>  $enum
     * @return list<string>
     */
    public static function values(string $enum): array
    {
        return array_map(self::value(...), $enum::cases());
    }
}
