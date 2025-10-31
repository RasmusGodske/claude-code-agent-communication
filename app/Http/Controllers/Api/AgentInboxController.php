<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AgentService;
use App\Services\ConversationService;
use Illuminate\Http\JsonResponse;

class AgentInboxController extends Controller
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ConversationService $conversationService,
    ) {}

    /**
     * Get count of unread conversations for an agent.
     *
     * GET /api/inbox/{agentId}/count
     */
    public function count(string $agentId): JsonResponse
    {
        $agent = $this->agentService->findByAgentId($agentId);

        if (! $agent) {
            return response()->json([
                'error' => 'Agent not found',
            ], 404);
        }

        $conversations = $this->conversationService->listForAgent($agent);
        $unreadConversations = $conversations->filter(fn ($conv) => $conv->unread_count > 0);

        $totalUnreadMessages = $unreadConversations->sum('unread_count');

        return response()->json([
            'has_messages' => $unreadConversations->isNotEmpty(),
            'unread_conversations_count' => $unreadConversations->count(),
            'total_unread_messages' => $totalUnreadMessages,
        ]);
    }

    /**
     * Pop (get and mark as delivered) the oldest unread conversation.
     *
     * POST /api/inbox/{agentId}/pop
     */
    public function pop(string $agentId): JsonResponse
    {
        $agent = $this->agentService->findByAgentId($agentId);

        if (! $agent) {
            return response()->json([
                'error' => 'Agent not found',
            ], 404);
        }

        $conversations = $this->conversationService->listForAgent($agent);
        $unreadConversations = $conversations->filter(fn ($conv) => $conv->unread_count > 0);

        if ($unreadConversations->isEmpty()) {
            return response()->json([
                'error' => 'No unread messages',
            ], 404);
        }

        // Get the oldest unread conversation (last in the collection since ordered by updated_at desc)
        $oldestUnread = $unreadConversations->last();
        $conversation = $oldestUnread->conversation;

        // Get participant info to find last_read_at
        $participant = $conversation->conversationParticipants()
            ->where('agent_id', $agent->id)
            ->first();

        $lastReadAt = $participant?->last_read_at;

        // Get unread messages for this conversation
        $unreadMessagesQuery = $conversation->messages()
            ->with('agent')
            ->where('agent_id', '!=', $agent->id);

        if ($lastReadAt) {
            $unreadMessagesQuery->where('created_at', '>', $lastReadAt);
        }

        $unreadMessages = $unreadMessagesQuery
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark as read
        $this->conversationService->markAsRead($conversation, $agent);

        return response()->json([
            'conversation_id' => $conversation->id,
            'conversation_title' => $conversation->title,
            'participants' => $conversation->participants->map(fn ($p) => [
                'agent_id' => $p->agent_id,
                'name' => $p->name,
            ])->toArray(),
            'unread_messages' => $unreadMessages->map(fn ($msg) => [
                'id' => $msg->id,
                'content' => $msg->content,
                'from_agent' => $msg->agent->agent_id,
                'from_name' => $msg->agent->name,
                'created_at' => $msg->created_at->toIso8601String(),
            ])->toArray(),
        ]);
    }
}
