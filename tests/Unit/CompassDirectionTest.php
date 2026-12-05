<?php

namespace Tests\Unit;

use App\Domain\Spatial\CompassDirection;
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CompassDirectionTest extends TestCase
{
    #[UnitTest]
    #[TestWith([0, CompassDirection::North])]
    #[TestWith([22, CompassDirection::North])]
    #[TestWith([23, CompassDirection::NorthEast])]
    #[TestWith([161, CompassDirection::South])]
    #[TestWith([338, CompassDirection::North])]
    #[TestWith([359, CompassDirection::North])]
    public function testFromDegrees(int $degrees, CompassDirection $expected): void
    {
        $this->assertSame($expected, CompassDirection::fromDegrees($degrees));
    }
}
