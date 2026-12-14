<?php

namespace App\Domain\Life\Action;

use App\Domain\Life\Models\Trip;
use App\Domain\Life\Scope\TripVisibleScope;
use App\Domain\Life\TripStatus;
use Illuminate\Database\Eloquent\Builder;

class GetTripCountByCitiesAction
{
    /** @return array<int, array{published: int, total: int}> */
    public function execute(int $userId = 0): array
    {
        $tripCount = [];

        $rows = Trip::query()
            ->when($userId > 0, static fn (Builder $query) => $query->where('user_id', $userId))
            ->tap(new TripVisibleScope)
            ->toBase()
            ->select('city_id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS published', [TripStatus::Published->value])
            ->groupBy('city_id')
            ->get();

        foreach ($rows as $row) {
            $tripCount[(int) $row->city_id] = [
                'published' => (int) $row->published,
                'total' => (int) $row->total,
            ];
        }

        return $tripCount;
    }
}
