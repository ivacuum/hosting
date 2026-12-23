<?php

namespace Tests\Unit;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\PHPStan\NoRawRequestInputInControllersRule;

/** @extends RuleTestCase<NoRawRequestInputInControllersRule> */
class NoRawRequestInputInControllersRuleTest extends RuleTestCase
{
    public function testReportsRawInputFromPlainAndFormRequests(): void
    {
        $fixture = tempnam(sys_get_temp_dir(), 'phpstan-raw-input-rule-');
        $this->assertIsString($fixture);

        file_put_contents($fixture, <<<'PHP'
<?php

namespace App\Http\Controllers\Fixtures;

use App\Http\Requests\AcpGigIndexForm;
use Illuminate\Http\Request;

class FixtureController
{
    public function __invoke(Request $request, AcpGigIndexForm $form): void
    {
        $request->input('artist_id');
        $form->input('artist_id');
        $form->safe();
        $form->validated();
        $form->artistId;
        $form->user();
    }
}
PHP);

        $tip = 'Validate HTTP input in a dedicated FormRequest class and read its typed properties in the controller.';

        try {
            $this->analyse([$fixture], [
                ['Controller App\Http\Controllers\Fixtures\FixtureController must not read raw HTTP input via input().', 12, $tip],
                ['Controller App\Http\Controllers\Fixtures\FixtureController must not read raw HTTP input via input().', 13, $tip],
                ['Controller App\Http\Controllers\Fixtures\FixtureController must not read raw HTTP input via safe().', 14, $tip],
                ['Controller App\Http\Controllers\Fixtures\FixtureController must not read raw HTTP input via validated().', 15, $tip],
            ]);
        } finally {
            @unlink($fixture);
        }
    }

    protected function getRule(): Rule
    {
        return new NoRawRequestInputInControllersRule;
    }
}
