<?php

use App\Domain\Mcp\Servers\AcpServer;
use App\Http\Middleware\McpTokenAuth;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('mcp/acp', AcpServer::class)
    ->middleware(['throttle:mcp', McpTokenAuth::class]);
