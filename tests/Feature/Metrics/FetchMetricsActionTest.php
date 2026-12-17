<?php

namespace Tests\Feature\Metrics;

use App\Domain\Metrics\Action\FetchMetricsAction;
use Illuminate\Support\Facades\Redis;
use Predis\Command\RawCommand;
use Tests\TestCase;

class FetchMetricsActionTest extends TestCase
{
    public function testOk(): void
    {
        Redis::expects('client->executeCommand')
            ->with(\Mockery::isEqual(new RawCommand('XREAD', ['COUNT', '999', 'STREAMS', 'vacuum:metrics', '123'])))
            ->andReturn([['vacuum:metrics', [['123-0', ['json', '[{"event":"TripViewed"}]']]]]]);

        $this->assertSame(
            ['123-0' => '[{"event":"TripViewed"}]'],
            app(FetchMetricsAction::class)->execute('123')->all(),
        );
    }
}
