<?php

namespace App\Services;

use App\Data\SendMessageResultData;
use App\Models\Agent;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Collection;

class MessageService
{
    public function __construct(
        private readonly ConversationService $conversationService,
    ) {}

    /**
     * Send a message to a conversation.
     *
     * @param  array<string>|null  $participantAgentIds  Required if conversationId is null
     */
    public function send(
        Agent $sender,
        string $content,
        ?int $conversationId = null,
        ?array $participantAgentIds = null,
        ?string $conversationTitle = null,
        bool $waitForResponse = false
    ): SendMessageResultData {
        // Find or create conversation
        if ($conversationId) {
            $conversation = $this->conversationService->findById($conversationId);

            if (! $conversation) {
                throw new \InvalidArgumentException("Conversation {$conversationId} not found.");
            }

            if (! $this->conversationService->isParticipant($conversation, $sender)) {
                throw new \InvalidArgumentException("Agent is not a participant in conversation {$conversationId}.");
            }
        } else {
            if (! $participantAgentIds || empty($participantAgentIds)) {
                throw new \InvalidArgumentException('participant_agent_ids is required when conversation_id is not provided.');
            }

            // Ensure sender is included in participants
            if (! in_array($sender->agent_id, $participantAgentIds)) {
                $participantAgentIds[] = $sender->agent_id;
            }

            // Get all participant models
            $participants = Agent::whereIn('agent_id', $participantAgentIds)->get();

            if ($participants->count() !== count($participantAgentIds)) {
                $missing = array_diff($participantAgentIds, $participants->pluck('agent_id')->toArray());
                throw new \InvalidArgumentException('Some participants not found: '.implode(', ', $missing));
            }

            $conversation = $this->conversationService->getOrCreate($participants, $conversationTitle);
        }

        // Create message
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'agent_id' => $sender->id,
            'content' => $content,
        ]);

        $conversation->touch(); // Update conversation timestamp

        // Load relationships
        $message->load('agent');
        $conversation->load('participants');

        $result = new SendMessageResultData(
            message: $message,
            conversation: $conversation
        );

        // If not waiting for response, return immediately
        if (! $waitForResponse) {
            return $result;
        }

        // Wait for response from another agent
        $response = $this->waitForResponse($conversation, $message, $sender);

        if ($response) {
            $result->response = $response;
        } else {
            $result->timedOut = true;
        }

        return $result;
    }

    /**
     * Wait for a response from another agent.
     */
    private function waitForResponse(Conversation $conversation, Message $sentMessage, Agent $sender, int $maxSeconds = 300): ?Message
    {
        $attempts = 0;

        while ($attempts < $maxSeconds) {
            sleep(1);
            $attempts++;

            // Check for new messages from other agents
            $newMessage = $conversation->messages()
                ->where('id', '>', $sentMessage->id)
                ->where('agent_id', '!=', $sender->id)
                ->with('agent')
                ->first();

            if ($newMessage) {
                return $newMessage;
            }
        }

        return null;
    }

    /**
     * Get messages from a conversation.
     *
     * @return Collection<int, Message>
     */
    public function getMessages(Conversation $conversation, int $limit = 50): Collection
    {
        $limit = min($limit, 200); // Cap at 200

        return $conversation->messages()
            ->with('agent')
            ->latest()
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }
}
