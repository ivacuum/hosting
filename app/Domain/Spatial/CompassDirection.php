<?php

namespace App\Domain\Spatial;

enum CompassDirection
{
    case North;
    case NorthEast;
    case East;
    case SouthEast;
    case South;
    case SouthWest;
    case West;
    case NorthWest;

    public static function fromDegrees(int $degrees): self
    {
        return self::cases()[(int) round($degrees / 45) % 8];
    }

    public function cameraFacing(): string
    {
        return match ($this) {
            self::North => __('Камера смотрела на север'),
            self::NorthEast => __('Камера смотрела на северо-восток'),
            self::East => __('Камера смотрела на восток'),
            self::SouthEast => __('Камера смотрела на юго-восток'),
            self::South => __('Камера смотрела на юг'),
            self::SouthWest => __('Камера смотрела на юго-запад'),
            self::West => __('Камера смотрела на запад'),
            self::NorthWest => __('Камера смотрела на северо-запад'),
        };
    }
}
