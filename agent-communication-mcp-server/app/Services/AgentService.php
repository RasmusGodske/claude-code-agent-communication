<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Collection;

class AgentService
{
    /**
     * Register or update an agent.
     */
    public function register(
        string $agentId,
        ?string $name = null,
        ?string $description = null,
        string $status = 'active'
    ): Agent {
        if (! $name) {
            $name = str($agentId)->replace('-', ' ')->replace('_', ' ')->title()->toString();
        }

        $agent = Agent::updateOrCreate(
            ['agent_id' => $agentId],
            [
                'name' => $name,
                'description' => $description,
                'status' => $status,
                'last_heartbeat_at' => now(),
            ]
        );

        return $agent;
    }

    /**
     * Find an agent by agent_id.
     */
    public function findByAgentId(string $agentId): ?Agent
    {
        return Agent::where('agent_id', $agentId)->first();
    }

    /**
     * List all agents.
     *
     * @return Collection<int, Agent>
     */
    public function listAll(): Collection
    {
        return Agent::orderBy('agent_id')->get();
    }

    /**
     * Update agent heartbeat.
     */
    public function updateHeartbeat(string $agentId): ?Agent
    {
        $agent = Agent::where('agent_id', $agentId)->first();

        if (! $agent) {
            return null;
        }

        $agent->update([
            'last_heartbeat_at' => now(),
            'status' => 'active',
        ]);

        return $agent->fresh();
    }

    /**
     * Validate that multiple agents exist.
     *
     * @param  array<string>  $agentIds
     * @return array{valid: bool, missing: array<string>}
     */
    public function validateAgentsExist(array $agentIds): array
    {
        $existingAgents = Agent::whereIn('agent_id', $agentIds)
            ->pluck('agent_id')
            ->toArray();

        $missing = array_diff($agentIds, $existingAgents);

        return [
            'valid' => empty($missing),
            'missing' => array_values($missing),
        ];
    }
}
