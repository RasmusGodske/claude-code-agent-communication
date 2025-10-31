<?php

namespace App\Http\Controllers\Api;

use App\Data\Http\Controllers\Api\AgentController\AgentData;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Services\AgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AgentController extends Controller
{
    public function __construct(
        private readonly AgentService $agentService,
    ) {}

    /**
     * List all registered agents.
     *
     * GET /api/agents
     */
    public function index(): JsonResponse
    {
        $agents = $this->agentService->listAll();

        return response()->json([
            'agents' => $agents->map(fn (Agent $agent) => $this->toAgentData($agent)),
        ]);
    }

    /**
     * Register a new agent or update existing one.
     *
     * POST /api/agents
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'agent_id' => ['required', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $agent = $this->agentService->register(
            agentId: $validated['agent_id'],
            name: $validated['name'] ?? null,
            description: $validated['description'] ?? null,
            status: $validated['status'] ?? 'active',
        );

        return response()->json([
            'message' => 'Agent registered successfully',
            'agent' => $this->toAgentData($agent),
        ], 201);
    }

    /**
     * Get a specific agent by agent_id.
     *
     * GET /api/agents/{agentId}
     */
    public function show(string $agentId): JsonResponse
    {
        $agent = $this->agentService->findByAgentId($agentId);

        if (! $agent) {
            return response()->json([
                'error' => 'Agent not found',
            ], 404);
        }

        return response()->json([
            'agent' => $this->toAgentData($agent),
        ]);
    }

    /**
     * Update agent heartbeat.
     *
     * POST /api/agents/{agentId}/heartbeat
     */
    public function heartbeat(string $agentId): JsonResponse
    {
        $agent = $this->agentService->updateHeartbeat($agentId);

        if (! $agent) {
            return response()->json([
                'error' => 'Agent not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Heartbeat updated',
            'agent' => $this->toAgentData($agent),
        ]);
    }

    /**
     * Transform Agent model to AgentData.
     */
    private function toAgentData(Agent $agent): AgentData
    {
        return AgentData::from([
            'agent_id' => $agent->agent_id,
            'name' => $agent->name,
            'description' => $agent->description,
            'status' => $agent->status,
            'last_heartbeat_at' => $agent->last_heartbeat_at?->toISOString(),
            'created_at' => $agent->created_at?->toISOString(),
            'updated_at' => $agent->updated_at?->toISOString(),
        ]);
    }
}
