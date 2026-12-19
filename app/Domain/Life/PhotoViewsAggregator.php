<?php

namespace App\Domain\Life;

use Illuminate\Support\Facades\DB;

class PhotoViewsAggregator
{
    private const int CHUNK_SIZE = 200;

    /** @var array<string, int> */
    private array $views = [];

    public function data(): array
    {
        return $this->views;
    }

    public function export(): void
    {
        if ($this->views === []) {
            return;
        }

        ksort($this->views, SORT_STRING);

        foreach (array_chunk($this->views, self::CHUNK_SIZE, true) as $chunk) {
            $bindings = [];

            foreach ($chunk as $slug => $views) {
                $bindings[] = $slug;
                $bindings[] = $views;
            }

            $rows = implode(', ', array_fill(0, count($chunk), 'ROW(?, ?)'));

            DB::update(
                "UPDATE photos JOIN (VALUES {$rows}) AS v(slug, views) ON photos.slug = v.slug SET photos.views = photos.views + v.views",
                $bindings,
            );
        }

        $this->views = [];
    }

    public function push(string $slug): void
    {
        $this->views[$slug] = ($this->views[$slug] ?? 0) + 1;
    }
}
