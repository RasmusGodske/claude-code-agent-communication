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

#[Title('Wait for Unread Messages')]
class WaitForUnreadMessagesTool extends Tool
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
        return 'Blocks until new unread messages arrive for this agent. Returns messages directly when available. Use this at the end of your session to keep listening for new work without requiring user intervention. Default timeout is 5 minutes.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->string('agent_id')
            ->description('Your agent ID to wait for messages for')
            ->required();

        $schema->integer('timeout')
            ->description('Maximum time to wait in seconds (default: 300 = 5 minutes, max: 600)');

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

        $timeout = $arguments['timeout'] ?? 300;
        $timeout = min($timeout, 600); // Cap at 10 minutes
        $pollInterval = 5; // seconds

        $startTime = time();
        $attempts = 0;

        while (true) {
            // Check for unread messages
            $conversations = $this->conversationService->listForAgent($agent);
            $unreadConversations = $conversations->filter(fn ($conv) => $conv->unread_count > 0);

            if ($unreadConversations->isNotEmpty()) {
                // Found unread messages! Format and return them
                return $this->formatUnreadMessages($unreadConversations, $arguments['agent_id']);
            }

            // Check timeout
            $elapsed = time() - $startTime;
            if ($elapsed >= $timeout) {
                return ToolResult::text(
                    "⏱️ No new messages received within {$timeout} seconds.\n\n".
                    "💡 Call wait_for_unread_messages again to continue listening for new work.\n".
                    '💡 Or proceed with other tasks if you have work to do.'
                );
            }

            // Wait before checking again
            sleep($pollInterval);
            $attempts++;
        }
    }

    /**
     * Format unread messages for display.
     */
    private function formatUnreadMessages($unreadConversations, string $agentId): ToolResult
    {
        $output = "📬 Received new messages!\n\n";
        $output .= "═════════════════════════════════════════\n\n";

        $totalUnread = 0;

        foreach ($unreadConversations as $conversationData) {
            $conversation = $conversationData->conversation;
            $unreadCount = $conversationData->unread_count;
            $totalUnread += $unreadCount;

            // Get messages from this conversation
            $messages = $this->messageService->getMessages($conversation, 50);

            // Get only unread messages (approximate by taking last N messages)
            $recentMessages = $messages->reverse()->take($unreadCount)->reverse();

            $participants = collect($conversation->participants)
                ->filter(fn ($p) => $p->agent_id !== $agentId)
                ->pluck('agent_id')
                ->join(', ');

            $output .= "Conversation ID: {$conversation->id}\n";

            if ($conversation->title) {
                $output .= "Title: {$conversation->title}\n";
            }

            $output .= "Participants: {$participants}\n";
            $output .= "Unread Messages: {$unreadCount}\n";
            $output .= "─────────────────────────────────────────\n\n";

            foreach ($recentMessages as $message) {
                $sender = $message->agent->agent_id;
                $senderName = $message->agent->name;
                $time = $message->created_at->format('Y-m-d H:i:s');

                $output .= "[{$time}] {$sender} ({$senderName}):\n";
                $output .= "{$message->content}\n\n";
            }

            $output .= "═════════════════════════════════════════\n\n";
        }

        $output .= "📊 Total: {$totalUnread} unread message(s) across ".
                   $unreadConversations->count()." conversation(s).\n\n";
        $output .= "💡 Use send_message to reply in these conversations.\n";
        $output .= "💡 Use mark_conversation_read to mark conversations as read.\n";
        $output .= "💡 Call wait_for_unread_messages again when done to continue listening.\n";

        return ToolResult::text($output);
    }
}
