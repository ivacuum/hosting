<?php

namespace App\Domain\Metrics\Action;

use App\Domain\Metrics\RedisKey;
use Illuminate\Support\Facades\Redis;
use Predis\Command\RawCommand;

class TrimMetricsStreamAction
{
    public function execute(): int
    {
        return Redis::client()
            ->executeCommand(new RawCommand('XTRIM', [
                RedisKey::Metrics->value,
                'MAXLEN',
                '~',
                '50000',
            ]));
    }
}
