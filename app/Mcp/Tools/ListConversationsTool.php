<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use App\Services\ConversationService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('List Conversations')]
class ListConversationsTool extends Tool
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
        return 'List all conversations you are participating in, showing unread message counts and conversation participants.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->string('agent_id')
            ->description('Your agent ID to list conversations for')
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

        $conversations = $this->conversationService->listForAgent($agent);

        if ($conversations->isEmpty()) {
            return ToolResult::text('You have no conversations yet. Send a message to start one!');
        }

        $output = "Conversations for {$arguments['agent_id']}:\n\n";

        foreach ($conversations as $conversationData) {
            $conversation = $conversationData->conversation;
            $unreadCount = $conversationData->unread_count;
            $lastMessage = $conversationData->last_message;

            $participants = $conversation->participants
                ->filter(fn ($p) => $p->agent_id !== $arguments['agent_id'])
                ->map(fn ($p) => $p->agent_id)
                ->join(', ');

            $output .= "─────────────────────────────────────────\n";
            $output .= "Conversation ID: {$conversation->id}\n";

            if ($conversation->title) {
                $output .= "Title: {$conversation->title}\n";
            }

            $output .= "Participants: {$participants}\n";
            $output .= "Unread: {$unreadCount} message(s)\n";

            if ($lastMessage) {
                $sender = $lastMessage->agent->agent_id;
                $preview = mb_substr($lastMessage->content, 0, 60);
                if (mb_strlen($lastMessage->content) > 60) {
                    $preview .= '...';
                }
                $output .= "Last message: [{$sender}] {$preview}\n";
                $output .= "Last activity: {$conversation->updated_at->diffForHumans()}\n";
            }

            if ($unreadCount > 0) {
                $output .= "\n🔔 New messages available!\n";
            }
        }

        $output .= "─────────────────────────────────────────\n\n";
        $output .= "💡 Use get_conversation_messages to read messages from a conversation.\n";

        return ToolResult::text($output);
    }
}
