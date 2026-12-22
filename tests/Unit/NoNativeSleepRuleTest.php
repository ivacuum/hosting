<?php

namespace Tests\Unit;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\PHPStan\NoNativeSleepRule;

/** @extends RuleTestCase<NoNativeSleepRule> */
class NoNativeSleepRuleTest extends RuleTestCase
{
    public function testReportsNativeSleepCalls(): void
    {
        $fixture = tempnam(sys_get_temp_dir(), 'phpstan-sleep-rule-');
        $this->assertIsString($fixture);

        file_put_contents($fixture, <<<'PHP'
<?php

namespace App\Fixtures;

use Illuminate\Support\Sleep;

class WaitingAction
{
    public function execute(): void
    {
        sleep(1);
        \usleep(1_000);
        Sleep::for(1)->seconds();
    }
}
PHP);

        try {
            $this->analyse([$fixture], [
                ['Native sleep() cannot be faked in tests.', 11, 'Use Illuminate\Support\Sleep, e.g. Sleep::for(5)->seconds().'],
                ['Native usleep() cannot be faked in tests.', 12, 'Use Illuminate\Support\Sleep, e.g. Sleep::for(5)->seconds().'],
            ]);
        } finally {
            @unlink($fixture);
        }
    }

    protected function getRule(): Rule
    {
        return new NoNativeSleepRule($this->createReflectionProvider());
    }
}
