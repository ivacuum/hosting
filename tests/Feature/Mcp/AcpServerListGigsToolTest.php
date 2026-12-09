<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\GigFactory;
use App\Domain\Life\Mcp\Tools\ListGigsTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListGigsToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListGigs(): void
    {
        GigFactory::new()
            ->withSlug('phpunit-gig')
            ->withMetaDescription('phpunit описание концерта', 'phpunit gig description')
            ->create();

        AcpServer::tool(ListGigsTool::class)
            ->assertOk()
            ->assertName('list-gigs')
            ->assertSee('phpunit-gig')
            ->assertSee('phpunit gig description');
    }
}
