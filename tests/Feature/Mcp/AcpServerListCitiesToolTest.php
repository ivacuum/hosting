<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\CityFactory;
use App\Domain\Life\Mcp\Tools\ListCitiesTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListCitiesToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListCities(): void
    {
        CityFactory::new()->withSlug('phpunit-city')->create();

        AcpServer::tool(ListCitiesTool::class)
            ->assertOk()
            ->assertName('list-cities')
            ->assertSee('phpunit-city');
    }
}
