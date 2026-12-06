<?php

namespace Tests\Unit;

use App\Domain\Exif\DivideExifValueAction;
use App\Domain\Exif\GetSpeedInMetersPerHourFromGpsDataAction;
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class GetSpeedInMetersPerHourFromGpsDataActionTest extends TestCase
{
    #[UnitTest]
    #[TestWith(['Apple', 691_812])]
    #[TestWith(['Canon', 192_170])]
    public function testSpeed(string $make, int $expected): void
    {
        $action = new GetSpeedInMetersPerHourFromGpsDataAction(new DivideExifValueAction);

        $this->assertSame($expected, $action->execute(['Make' => $make, 'GPSSpeed' => '19217/100', 'GPSSpeedRef' => 'K']));
    }
}
