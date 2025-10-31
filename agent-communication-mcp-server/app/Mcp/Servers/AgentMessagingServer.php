<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetConversationMessagesTool;
use App\Mcp\Tools\ListAgentsTool;
use App\Mcp\Tools\ListConversationsTool;
use App\Mcp\Tools\MarkConversationReadTool;
use App\Mcp\Tools\RegisterAgentTool;
use App\Mcp\Tools\SendMessageTool;
use App\Mcp\Tools\WaitForUnreadMessagesTool;
use Laravel\Mcp\Server;

class AgentMessagingServer extends Server
{
    public string $serverName = 'Agent Messaging Server';

    public string $serverVersion = '0.2.0';

    public string $instructions = 'This MCP server enables multi-agent conversation-based communication. Register yourself first using register_agent, then use list_conversations to see your conversations, send_message to communicate (with optional blocking), and get_conversation_messages to read message history.';

    public array $tools = [
        RegisterAgentTool::class,
        ListAgentsTool::class,
        ListConversationsTool::class,
        GetConversationMessagesTool::class,
        SendMessageTool::class,
        MarkConversationReadTool::class,
        WaitForUnreadMessagesTool::class,
    ];

    public array $resources = [];

    public array $prompts = [];
}
