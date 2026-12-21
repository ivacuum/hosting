<?php

namespace Tests\Unit;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tests\PHPStan\NoRequestConstructorInjectionRule;

/** @extends RuleTestCase<NoRequestConstructorInjectionRule> */
class NoRequestConstructorInjectionRuleTest extends RuleTestCase
{
    public function testReportsNonScopedRequestConstructorInjection(): void
    {
        $fixture = tempnam(sys_get_temp_dir(), 'phpstan-request-rule-');
        $this->assertIsString($fixture);

        file_put_contents($fixture, <<<'PHP'
<?php

namespace App\Fixtures;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class NonScopedAction
{
    public function __construct(private Request $request) {}
}

class NonScopedNullableAndSubclassAction
{
    public function __construct(
        private FormRequest|null $request = null,
    ) {}
}

#[Scoped]
class ScopedService
{
    public function __construct(private Request $request) {}
}

class MethodInjectionAction
{
    /** @param \Closure(Request): void $callback */
    public function __construct(private \Closure $callback) {}

    public function execute(Request $request): void {}
}
PHP);

        try {
            $this->analyse([$fixture], [
                [
                    'Non-scoped class App\Fixtures\NonScopedAction must not constructor-inject Illuminate\Http\Request.',
                    11,
                    'Pass the request to the method, call request() at execution time, or mark the class #[Scoped] if it holds per-request state.',
                ],
                [
                    'Non-scoped class App\Fixtures\NonScopedNullableAndSubclassAction must not constructor-inject Illuminate\Foundation\Http\FormRequest.',
                    17,
                    'Pass the request to the method, call request() at execution time, or mark the class #[Scoped] if it holds per-request state.',
                ],
            ]);
        } finally {
            @unlink($fixture);
        }
    }

    protected function getRule(): Rule
    {
        return new NoRequestConstructorInjectionRule($this->createReflectionProvider());
    }
}
