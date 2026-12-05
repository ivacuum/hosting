<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\TagFactory;
use App\Domain\Mcp\Servers\AcpServer;
use App\Domain\Life\Mcp\Tools\ListTagsTool;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class AcpServerListTagsToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testListTags(): void
    {
        TagFactory::new()->withTitle('phpunit железная дорога', 'phpunit railroad')->create();
        TagFactory::new()->withTitle('phpunit закат', 'phpunit sunset')->create();

        $response = AcpServer::tool(ListTagsTool::class);

        $response
            ->assertOk()
            ->assertName('list-tags')
            ->assertStructuredContent(fn (AssertableJson $json) => $json
                ->has('total')
                ->has('tags')
                ->etc()
            );
    }
}
