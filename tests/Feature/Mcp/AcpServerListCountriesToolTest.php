<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\CountryFactory;
use App\Domain\Life\Mcp\Tools\ListCountriesTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListCountriesToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListCountries(): void
    {
        CountryFactory::new()->withSlug('phpunit-country')->create();

        AcpServer::tool(ListCountriesTool::class)
            ->assertOk()
            ->assertName('list-countries')
            ->assertSee('phpunit-country');
    }
}
