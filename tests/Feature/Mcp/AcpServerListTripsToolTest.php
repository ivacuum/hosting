<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\TripFactory;
use App\Domain\Life\Mcp\Tools\ListTripsTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListTripsToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListTripsOfOwnerOnly(): void
    {
        TripFactory::new()->withSlug('phpunit-owner-trip')->withMetaImage('IMG_4242.jpg')->create();
        TripFactory::new()->withSlug('phpunit-guest-trip')->withUser()->create();

        AcpServer::tool(ListTripsTool::class)
            ->assertOk()
            ->assertName('list-trips')
            ->assertSee('phpunit-owner-trip')
            ->assertSee('IMG_4242.jpg')
            ->assertDontSee('phpunit-guest-trip');
    }
}
