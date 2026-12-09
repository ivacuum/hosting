<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Mcp\Tools\CreateArtistTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerCreateArtistToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testCreateArtist(): void
    {
        AcpServer::tool(CreateArtistTool::class, [
            'slug' => 'phpunit-artist',
            'title' => 'phpunit Artist',
        ])
            ->assertOk()
            ->assertName('create-artist')
            ->assertStructuredContent(fn ($json) => $json
                ->has('id')
                ->where('slug', 'phpunit-artist')
                ->where('title', 'phpunit Artist')
            );

        $this->assertDatabaseHas('artists', [
            'slug' => 'phpunit-artist',
            'title' => 'phpunit Artist',
        ]);
    }
}
