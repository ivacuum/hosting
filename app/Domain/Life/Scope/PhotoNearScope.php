<?php

namespace App\Domain\Life\Scope;

use App\Domain\Spatial\Point;
use Illuminate\Database\Eloquent\Builder;

class PhotoNearScope
{
    public function __construct(
        private Point|null $center = null,
        private float $radiusKm = 0,
    ) {}

    public function __invoke(Builder $query): void
    {
        if ($this->center === null) {
            return;
        }

        $query->whereRaw(
            "ST_Distance_Sphere(point, ST_GeomFromText(?, ?, 'axis-order=long-lat')) <= ?",
            [$this->center->toWkt(), $this->center->srid, $this->radiusKm * 1000],
        );
    }
}
