<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('Register Agent')]
class RegisterAgentTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
    ) {}

    /**
     * A description of the tool.
     */
    public function description(): string
    {
        return 'Register yourself as an agent with the messaging server. You must register before sending or receiving messages.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->string('agent_id')
            ->description('Your unique agent identifier (e.g., "tech-lead", "backend-engineer", "frontend-dev")')
            ->required();

        $schema->string('name')
            ->description('Your human-readable name')
            ->required();

        $schema->string('description')
            ->description('A description of your role and capabilities (optional)');

        return $schema;
    }

    /**
     * Execute the tool call.
     */
    public function handle(array $arguments): ToolResult|Generator
    {
        // Check if agent already exists to determine message
        $existingAgent = $this->agentService->findByAgentId($arguments['agent_id']);

        $this->agentService->register(
            agentId: $arguments['agent_id'],
            name: $arguments['name'],
            description: $arguments['description'] ?? null
        );

        $message = $existingAgent
            ? "Agent '{$arguments['agent_id']}' updated and marked as active."
            : "Agent '{$arguments['agent_id']}' registered successfully.";

        return ToolResult::text($message);
    }
}
