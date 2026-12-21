<?php

namespace App\Domain;

use Illuminate\Support\Facades\DB;

class ViewsAggregator
{
    private const int CHUNK_SIZE = 200;

    /** @var array<string, array<int, int>> */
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
        $grammar = DB::getQueryGrammar();

        foreach ($this->views as $table => $views) {
            if ($views === []) {
                continue;
            }

            ksort($views, SORT_NUMERIC);
            $quotedTable = $grammar->wrapTable($table);

            foreach (array_chunk($views, self::CHUNK_SIZE, true) as $chunk) {
                $bindings = [];

                foreach ($chunk as $id => $count) {
                    $bindings[] = $id;
                    $bindings[] = $count;
                }

                $rows = implode(', ', array_fill(0, count($chunk), 'ROW(?, ?)'));

                DB::update(
                    "UPDATE {$quotedTable} JOIN (VALUES {$rows}) AS v(id, views) ON {$quotedTable}.id = v.id SET {$quotedTable}.views = {$quotedTable}.views + v.views",
                    $bindings,
                );
            }
        }

        $this->views = [];
    }

    public function push(ViewableTable $table, int $id): void
    {
        $this->views[$table->value][$id] = ($this->views[$table->value][$id] ?? 0) + 1;
    }
}
