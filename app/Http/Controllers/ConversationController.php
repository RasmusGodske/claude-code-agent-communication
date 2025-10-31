<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\ConversationService;
use App\Services\MessageService;
use Inertia\Inertia;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ConversationService $conversationService,
        private readonly MessageService $messageService,
    ) {}

    /**
     * Display a listing of all conversations.
     */
    public function index()
    {
        $conversations = Conversation::with(['participants', 'messages' => function ($query) {
            $query->with('agent')->latest()->limit(1);
        }])
            ->withCount('messages')
            ->orderBy('updated_at', 'desc')
            ->get();

        $conversationsData = $conversations->map(function (Conversation $conversation) {
            return \App\Data\Inertia\ConversationListItemData::fromModel($conversation);
        });

        return Inertia::render('Conversations/Index', [
            'conversations' => $conversationsData,
        ]);
    }

    /**
     * Display the specified conversation with its messages.
     */
    public function show(int $conversationId)
    {
        $conversation = $this->conversationService->findById($conversationId);

        if (! $conversation) {
            abort(404, 'Conversation not found');
        }

        $messages = $this->messageService->getMessages($conversation, limit: 200);

        return Inertia::render('Conversations/Show', [
            'conversation' => $conversation,
            'messages' => $messages,
        ]);
    }
}
