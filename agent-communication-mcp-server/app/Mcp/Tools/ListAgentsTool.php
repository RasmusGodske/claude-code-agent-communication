<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('List Agents')]
class ListAgentsTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
    ) {}

    /**
     * A description of the tool.
     */
    public function description(): string
    {
        return 'List all registered agents in the system and their current status.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        // No input required
        return $schema;
    }

    /**
     * Execute the tool call.
     */
    public function handle(array $arguments): ToolResult|Generator
    {
        $agents = $this->agentService->listAll();

        if ($agents->isEmpty()) {
            return ToolResult::text('No agents registered yet.');
        }

        $output = "Registered Agents:\n\n";

        foreach ($agents as $agent) {
            $output .= "• {$agent->agent_id} ({$agent->name})\n";
            $output .= "  Status: {$agent->status}\n";

            if ($agent->description) {
                $output .= "  Description: {$agent->description}\n";
            }

            if ($agent->last_heartbeat_at) {
                $output .= "  Last Heartbeat: {$agent->last_heartbeat_at->diffForHumans()}\n";
            }

            $output .= "\n";
        }

        return ToolResult::text($output);
    }
}
