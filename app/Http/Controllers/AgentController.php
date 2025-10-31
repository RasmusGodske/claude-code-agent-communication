<?php

namespace App\Http\Controllers;

use App\Data\Inertia\ConversationListItemData;
use App\Models\Agent;
use App\Services\AgentService;
use Inertia\Inertia;

class AgentController extends Controller
{
    public function __construct(
        private readonly AgentService $agentService,
    ) {}

    public function index()
    {
        $agents = Agent::withCount('conversations')
            ->orderBy('agent_id')
            ->get();

        return Inertia::render('Agents/Index', [
            'agents' => $agents,
        ]);
    }

    public function show(string $agentId)
    {
        $agent = $this->agentService->findByAgentId($agentId);

        if (! $agent) {
            abort(404, 'Agent not found');
        }

        $conversations = $agent->conversations()
            ->with(['participants', 'messages' => function ($query) {
                $query->with('agent')->latest()->limit(1);
            }])
            ->withCount('messages')
            ->orderBy('updated_at', 'desc')
            ->get();

        $conversationsData = $conversations->map(function ($conversation) {
            return ConversationListItemData::fromModel($conversation);
        });

        return Inertia::render('Agents/Show', [
            'agent' => $agent,
            'conversations' => $conversationsData,
        ]);
    }
}
