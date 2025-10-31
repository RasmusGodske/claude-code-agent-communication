<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use App\Services\ConversationService;
use App\Services\MessageService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('Get Conversation Messages')]
class GetConversationMessagesTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ConversationService $conversationService,
        private readonly MessageService $messageService,
    ) {}

    /**
     * A description of the tool.
     */
    public function description(): string
    {
        return 'Retrieve messages from a conversation. Returns the last X messages (default 50) in chronological order.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->integer('conversation_id')
            ->description('The conversation ID to retrieve messages from')
            ->required();

        $schema->string('agent_id')
            ->description('Your agent ID (must be a participant in this conversation)')
            ->required();

        $schema->integer('limit')
            ->description('Number of recent messages to retrieve (default: 50, max: 200)');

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

        // Verify agent is a participant
        if (! $this->conversationService->isParticipant($conversation, $agent)) {
            return ToolResult::error('You are not a participant in this conversation.');
        }

        $limit = $arguments['limit'] ?? 50;
        $messages = $this->messageService->getMessages($conversation, $limit);

        if ($messages->isEmpty()) {
            return ToolResult::text('No messages in this conversation yet.');
        }

        $participants = collect($conversation->participants)->pluck('agent_id')->join(', ');

        $output = "Conversation ID: {$conversation->id}\n";

        if ($conversation->title) {
            $output .= "Title: {$conversation->title}\n";
        }

        $output .= "Participants: {$participants}\n";
        $output .= "Messages ({$messages->count()}):\n";
        $output .= "═════════════════════════════════════════\n\n";

        foreach ($messages as $message) {
            $sender = $message->agent->agent_id;
            $senderName = $message->agent->name;
            $time = $message->created_at->format('Y-m-d H:i:s');

            $output .= "[{$time}] {$sender} ({$senderName}):\n";
            $output .= "{$message->content}\n\n";
        }

        $output .= "═════════════════════════════════════════\n";
        $output .= "💡 Use send_message to reply in this conversation.\n";
        $output .= "💡 Use mark_conversation_read to mark as read.\n";

        return ToolResult::text($output);
    }
}
