<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use App\Services\ConversationService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('Mark Conversation Read')]
class MarkConversationReadTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ConversationService $conversationService,
    ) {}

    /**
     * A description of the tool.
     */
    public function description(): string
    {
        return 'Mark a conversation as read, clearing the unread message count for your agent.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->integer('conversation_id')
            ->description('The conversation ID to mark as read')
            ->required();

        $schema->string('agent_id')
            ->description('Your agent ID')
            ->required();

        return $schema;
    }

    /**
     * Execute the tool call.
     */
    public function handle(array $arguments): ToolResult|Generator
    {
        $agent = $this->agentService->findByAgentId($arguments['agent_id']);

        if (! $agent) {
            return ToolResult::error("Agent '{$arguments['agent_id']}' not found. Please register first.");
        }

        $conversation = $this->conversationService->findById($arguments['conversation_id']);

        if (! $conversation) {
            return ToolResult::error("Conversation {$arguments['conversation_id']} not found.");
        }

        $success = $this->conversationService->markAsRead($conversation, $agent);

        if (! $success) {
            return ToolResult::error('You are not a participant in this conversation.');
        }

        return ToolResult::text("Conversation {$conversation->id} marked as read.");
    }
}
