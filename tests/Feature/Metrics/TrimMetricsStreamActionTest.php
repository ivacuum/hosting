<?php

namespace Tests\Feature\Metrics;

use App\Domain\Metrics\Action\TrimMetricsStreamAction;
use Illuminate\Support\Facades\Redis;
use Predis\Command\RawCommand;
use Tests\TestCase;

class TrimMetricsStreamActionTest extends TestCase
{
    public function testOk(): void
    {
        Redis::expects('client->executeCommand')
            ->with(\Mockery::isEqual(new RawCommand('XTRIM', ['vacuum:metrics', 'MAXLEN', '~', '50000'])))
            ->andReturn(42);

        $this->assertSame(42, app(TrimMetricsStreamAction::class)->execute());
    }
}
