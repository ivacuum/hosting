<?php

namespace Tests\Feature\Mcp;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerTest extends TestCase
{
    use DatabaseTransactions;

    public function testHttpPassesWithValidToken(): void
    {
        $this->postJson('mcp/acp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ], ['Authorization' => 'Bearer test-mcp-token'])
            ->assertOk();
    }

    public function testHttpUnauthorizedWithWrongToken(): void
    {
        $this->postJson('mcp/acp', [], ['Authorization' => 'Bearer wrong'])
            ->assertUnauthorized();
    }

    public function testHttpUnauthorizedWithoutToken(): void
    {
        $this->postJson('mcp/acp')
            ->assertUnauthorized();
    }
}
