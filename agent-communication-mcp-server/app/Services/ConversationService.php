<?php

namespace App\Services;

use App\Data\ConversationWithUnreadData;
use App\Models\Agent;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use Illuminate\Support\Collection;

class ConversationService
{
    /**
     * Find an existing conversation with exact participant match.
     *
     * @param  array<int>  $agentIds  Database IDs of agents
     */
    public function findByParticipants(array $agentIds): ?Conversation
    {
        $agentIds = array_values($agentIds);
        sort($agentIds);

        // Find conversations where any of these agents participate
        $conversations = Conversation::whereHas('conversationParticipants', function ($query) use ($agentIds) {
            $query->whereIn('agent_id', $agentIds);
        })->get();

        // Check for exact participant match
        foreach ($conversations as $conversation) {
            $conversationParticipantIds = $conversation->conversationParticipants()
                ->pluck('agent_id')
                ->toArray();
            sort($conversationParticipantIds);

            if ($conversationParticipantIds === $agentIds) {
                return $conversation;
            }
        }

        return null;
    }

    /**
     * Create a new conversation with participants.
     *
     * @param  Collection<int, Agent>  $participants
     */
    public function create(Collection $participants, ?string $title = null): Conversation
    {
        $conversation = Conversation::create([
            'title' => $title,
        ]);

        foreach ($participants as $participant) {
            ConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'agent_id' => $participant->id,
            ]);
        }

        return $conversation->load('participants');
    }

    /**
     * Get or create a conversation with participants.
     *
     * @param  Collection<int, Agent>  $participants
     */
    public function getOrCreate(Collection $participants, ?string $title = null): Conversation
    {
        $participantIds = $participants->pluck('id')->toArray();

        $existing = $this->findByParticipants($participantIds);

        if ($existing) {
            return $existing;
        }

        return $this->create($participants, $title);
    }

    /**
     * Get a conversation by ID.
     */
    public function findById(int $conversationId): ?Conversation
    {
        return Conversation::with('participants')->find($conversationId);
    }

    /**
     * Verify that an agent is a participant in a conversation.
     */
    public function isParticipant(Conversation $conversation, Agent $agent): bool
    {
        return $conversation->participants()->where('agents.id', $agent->id)->exists();
    }

    /**
     * List all conversations for an agent.
     *
     * @return Collection<int, ConversationWithUnreadData>
     */
    public function listForAgent(Agent $agent): Collection
    {
        $conversations = $agent->conversations()
            ->with(['participants', 'messages' => function ($query) {
                $query->with('agent')->latest()->limit(1);
            }])
            ->orderBy('updated_at', 'desc')
            ->get();

        return $conversations->map(function (Conversation $conversation) use ($agent) {
            $unreadCount = $conversation->getUnreadCountFor($agent);
            $lastMessage = $conversation->messages->first();

            return new ConversationWithUnreadData(
                conversation: $conversation,
                unread_count: $unreadCount,
                last_message: $lastMessage
            );
        });
    }

    /**
     * Mark a conversation as read for an agent.
     */
    public function markAsRead(Conversation $conversation, Agent $agent): bool
    {
        $participant = $conversation->conversationParticipants()
            ->where('agent_id', $agent->id)
            ->first();

        if (! $participant) {
            return false;
        }

        $participant->update([
            'last_read_at' => now(),
        ]);

        return true;
    }

    /**
     * Get unread count for an agent in a conversation.
     */
    public function getUnreadCount(Conversation $conversation, Agent $agent): int
    {
        return $conversation->getUnreadCountFor($agent);
    }
}
