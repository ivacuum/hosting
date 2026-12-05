<?php

namespace App\Domain\Life;

enum PhotoMetadataField: string
{
    case Point = 'point';
    case TakenAt = 'taken_at';
    case AltitudeCm = 'altitude_cm';
    case SpeedMetersPerHour = 'speed_meters_per_hour';
    case DirectionDegrees = 'direction_degrees';

    public function column(): string
    {
        return match ($this) {
            self::Point => 'point',
            self::TakenAt => 'taken_at',
            self::AltitudeCm => 'altitude',
            self::SpeedMetersPerHour => 'speed',
            self::DirectionDegrees => 'direction',
        };
    }
}
