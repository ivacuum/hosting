<?php

namespace Tests\Unit;

use App\Domain\Exif\DivideExifValueAction;
use App\Domain\Exif\GetDirectionInDegreesFromGpsDataAction;
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GetDirectionInDegreesFromGpsDataActionTest extends TestCase
{
    #[UnitTest]
    #[TestWith(['28586/100', 285])]
    #[TestWith(['359999/1000', 0])]
    public function testDirection(string $value, int $expected): void
    {
        $action = new GetDirectionInDegreesFromGpsDataAction(new DivideExifValueAction);

        $this->assertSame($expected, $action->execute(['GPSImgDirection' => $value, 'GPSImgDirectionRef' => 'T']));
    }
}
