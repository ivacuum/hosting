<?php

namespace Tests\Unit;

use App\Action\SanitizeRelativeRedirectAction;
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SanitizeRelativeRedirectActionTest extends TestCase
{
    #[UnitTest]
    #[TestWith(['/', '/'])]
    #[TestWith(['/news', '/news'])]
    #[TestWith(['/my?tab=profile#name', '/my?tab=profile#name'])]
    #[TestWith(['/acp/trips?page=2&sk=-id#id-42', '/acp/trips?page=2&sk=-id#id-42'])]
    #[TestWith(['/life/москва?q=привет#якорь', '/life/%D0%BC%D0%BE%D1%81%D0%BA%D0%B2%D0%B0?q=%D0%BF%D1%80%D0%B8%D0%B2%D0%B5%D1%82#%D1%8F%D0%BA%D0%BE%D1%80%D1%8C'])]
    public function testAllowsRelativeUrls(string $input, string $expected): void
    {
        $action = new SanitizeRelativeRedirectAction;

        $this->assertSame($expected, $action->execute($input));
    }

    #[UnitTest]
    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith([['/news']])]
    #[TestWith(['https://example.com'])]
    #[TestWith(['http://localhost/my?tab=profile#name'])]
    #[TestWith(['http://local.invalid/my'])]
    #[TestWith(['http://localhost:8080/my'])]
    #[TestWith(['http://localhost@example.com'])]
    #[TestWith(['//example.com'])]
    #[TestWith(['/\example.com'])]
    #[TestWith(['/.//example.com'])]
    #[TestWith(['/a/..//example.com'])]
    #[TestWith(["/\t/example.com"])]
    #[TestWith(["/\n/example.com"])]
    #[TestWith([' //example.com'])]
    #[TestWith(["/foo\r\nSet-Cookie: a=1"])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['relative/no-leading-slash'])]
    public function testRejectsUnsafeAndNonRelativeUrls(mixed $input): void
    {
        $action = new SanitizeRelativeRedirectAction;

        $this->assertNull($action->execute($input));
    }
}
