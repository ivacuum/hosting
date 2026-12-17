<?php

namespace App\Domain\Metrics;

use Illuminate\Support\Collection;
use Predis\Command\RawCommand;

class RedisReadStreamCommandFactory
{
    /** @var array<\App\Domain\Metrics\RedisStream> */
    private array $streams = [];
    private int|null $count = null;

    public function make(): RawCommand
    {
        $arguments = collect()
            ->when($this->count !== null, fn (Collection $collect) => $collect->push('COUNT', (string) $this->count))
            ->push('STREAMS');

        foreach ($this->streams as $stream) {
            $arguments->push($stream->stream);
        }

        foreach ($this->streams as $stream) {
            $arguments->push($stream->startId);
        }

        return new RawCommand('XREAD', $arguments->all());
    }

    public static function new(): self
    {
        return new self;
    }

    public function withCount(int $count): static
    {
        return clone ($this, ['count' => $count]);
    }

    public function withStreams(RedisStream ...$streams): static
    {
        return clone ($this, ['streams' => $streams]);
    }
}
