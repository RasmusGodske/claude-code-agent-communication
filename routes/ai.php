<?php

use App\Mcp\Servers\AgentMessagingServer;
use Laravel\Mcp\Server\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| AI Routes (MCP Server Registration)
|--------------------------------------------------------------------------
|
| Here is where you can register AI-related routes, including MCP servers.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "ai" middleware group.
|
*/

// HTTP transport (for direct HTTP requests)
Mcp::web('agent-messaging', AgentMessagingServer::class);

// Local/stdio transport (for CLI and MCP client connections)
Mcp::local('agent-messaging', AgentMessagingServer::class);
