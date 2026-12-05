<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Mcp\Tools\UpdatePhotoMetadataTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerUpdatePhotoMetadataToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testUpdatePhotoMetadataFillsOnlyEmptyFields(): void
    {
        $photo = PhotoFactory::new()
            ->withTrip()
            ->withPoint('37.2886', '127.0151')
            ->withTakenAt('2019-07-14 16:20:05')
            ->create();

        AcpServer::tool(UpdatePhotoMetadataTool::class, [
            'photos' => [
                [
                    'id' => $photo->id,
                    'point' => ['lat' => 55.7558, 'lon' => 37.6173],
                    'taken_at' => '2020-01-01T00:00:00',
                    'altitude_cm' => 4250,
                    'speed_meters_per_hour' => 0,
                ],
                ['id' => 999_999_999, 'altitude_cm' => 100],
            ],
        ])
            ->assertOk()
            ->assertName('update-photo-metadata')
            ->assertStructuredContentPath('updated', [
                ['id' => $photo->id, 'filled' => ['altitude_cm', 'speed_meters_per_hour']],
            ])
            ->assertStructuredContentPath('not_found', [999_999_999]);

        $photo->refresh();

        $this->assertSame('37.2886', $photo->point->lat);
        $this->assertSame('2019-07-14T16:20:05', $photo->taken_at->toDateTimeLocalString());
        $this->assertSame(4250, $photo->altitude);
        $this->assertSame(0, $photo->speed);
        $this->assertNull($photo->direction);
    }
}
