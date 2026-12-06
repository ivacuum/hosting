<?php

namespace App\Domain\Exif;

class GetSpeedInMetersPerHourFromGpsDataAction
{
    public function __construct(private DivideExifValueAction $divideExifValue) {}

    public function execute(array $exifData): int|null
    {
        if (!isset($exifData['GPSSpeed'], $exifData['GPSSpeedRef'])) {
            return null;
        }

        if ($exifData['GPSSpeedRef'] !== 'K') {
            return null;
        }

        $speed = $this->divideExifValue->execute($exifData['GPSSpeed'], precision: 3);

        if ($speed === null) {
            return null;
        }

        // iPhone пишет скорость в м/с, хотя GPSSpeedRef = K обозначает км/ч
        $metersPerHourInUnit = ($exifData['Make'] ?? null) === 'Apple' ? 3600 : 1000;

        return (int) round($speed * $metersPerHourInUnit);
    }
}
