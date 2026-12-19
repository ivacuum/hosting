<?php

namespace App\Domain\Metrics;

use App\Domain\Metrics\Action\IfMetricExistsAction;
use Illuminate\Support\Facades\DB;

class MetricsAggregator
{
    /** @var array<string, int> */
    private array $metrics = [];

    public function __construct(private IfMetricExistsAction $ifMetricExists) {}

    public function data(): array
    {
        return $this->metrics;
    }

    public function export(): void
    {
        if ($this->metrics === []) {
            return;
        }

        ksort($this->metrics, SORT_STRING);

        $date = now()->toDateString();
        $bindings = [];

        foreach ($this->metrics as $event => $count) {
            $bindings[] = $date;
            $bindings[] = $event;
            $bindings[] = $count;
        }

        $placeholders = implode(', ', array_fill(0, count($this->metrics), '(?, ?, ?)'));

        DB::insert(
            "INSERT INTO metrics (date, event, count) VALUES {$placeholders} AS new ON DUPLICATE KEY UPDATE count = metrics.count + new.count",
            $bindings,
        );

        $this->metrics = [];
    }

    public function push(string $event): void
    {
        if ($this->ifMetricExists->execute($event)) {
            $this->metrics[$event] = ($this->metrics[$event] ?? 0) + 1;
        }
    }
}
