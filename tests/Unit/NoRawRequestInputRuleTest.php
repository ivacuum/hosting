<?php

namespace Tests\Unit;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\PHPStan\NoRawRequestInputRule;

/** @extends RuleTestCase<NoRawRequestInputRule> */
class NoRawRequestInputRuleTest extends RuleTestCase
{
    public function testReportsRawInputOutsideFormRequests(): void
    {
        $fixture = tempnam(sys_get_temp_dir(), 'phpstan-raw-input-rule-');
        $this->assertIsString($fixture);

        file_put_contents($fixture, <<<'PHP'
<?php

namespace App\Fixtures {
    use App\Http\Requests\AcpGigIndexForm;
    use Illuminate\Foundation\Http\FormRequest;
    use Illuminate\Http\Request;

    class FixtureAction
    {
        public function execute(Request $request, AcpGigIndexForm $form): void
        {
            request('artist_id');
            $request->input('artist_id');
            $form->integer('artist_id');
            $form->validated();
            $form->artistId;
            $form->user();
            $request->header('referer');
        }
    }

    class FixtureForm extends FormRequest
    {
        protected function passedValidation(): void
        {
            $this->integer('artist_id');
        }
    }
}

namespace App\Http\Middleware {
    use Illuminate\Http\Request;

    class FixtureMiddleware
    {
        public function handle(Request $request): void
        {
            $request->filled('mail');
        }
    }
}
PHP);

        $tip = 'Validate HTTP input in a dedicated FormRequest class and read its typed properties.';

        try {
            $this->analyse([$fixture], [
                ['App\Fixtures\FixtureAction must not read raw HTTP input via request().', 12, $tip],
                ['App\Fixtures\FixtureAction must not read raw HTTP input via input().', 13, $tip],
                ['App\Fixtures\FixtureAction must not read raw HTTP input via integer().', 14, $tip],
                ['App\Fixtures\FixtureAction must not read raw HTTP input via validated().', 15, $tip],
            ]);
        } finally {
            @unlink($fixture);
        }
    }

    protected function getRule(): Rule
    {
        return new NoRawRequestInputRule;
    }
}
