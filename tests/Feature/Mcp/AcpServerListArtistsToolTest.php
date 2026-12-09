<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\ArtistFactory;
use App\Domain\Life\Mcp\Tools\ListArtistsTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerListArtistsToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListArtists(): void
    {
        ArtistFactory::new()->withSlug('phpunit-artist')->create();

        AcpServer::tool(ListArtistsTool::class)
            ->assertOk()
            ->assertName('list-artists')
            ->assertSee('phpunit-artist');
    }
}
