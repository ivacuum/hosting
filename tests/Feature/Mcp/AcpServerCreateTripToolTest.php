<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Mcp\Tools\CreateTripTool;
use App\Domain\Life\TripStatus;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerCreateTripToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testCreateTrip(): void
    {
        $city = CityFactory::new()->withTitle('phpunit Белград', 'phpunit Belgrade')->create();

        AcpServer::tool(CreateTripTool::class, [
            'city_id' => $city->id,
            'slug' => 'phpunit-trip.2024.05.18',
            'starts_on' => '2024-05-18',
            'ends_on' => '2024-05-21',
        ])
            ->assertOk()
            ->assertName('create-trip')
            ->assertStructuredContent(fn ($json) => $json
                ->has('id')
                ->where('city_id', $city->id)
                ->where('slug', 'phpunit-trip.2024.05.18')
                ->where('title_ru', 'phpunit Белград')
                ->where('title_en', 'phpunit Belgrade')
                ->where('starts_on', '2024-05-18')
                ->where('ends_on', '2024-05-21')
                ->where('status', 'inactive')
            );

        $this->assertDatabaseHas('trips', [
            'user_id' => 1,
            'city_id' => $city->id,
            'slug' => 'phpunit-trip.2024.05.18',
            'status' => TripStatus::Inactive->value,
        ]);
    }

    public function testCreateTripRejectsEndBeforeStart(): void
    {
        $city = CityFactory::new()->create();

        AcpServer::tool(CreateTripTool::class, [
            'city_id' => $city->id,
            'slug' => 'phpunit-trip.2024',
            'starts_on' => '2024-05-18',
            'ends_on' => '2024-05-17',
        ])->assertHasErrors(['должна быть дата не ранее']);
    }
}
