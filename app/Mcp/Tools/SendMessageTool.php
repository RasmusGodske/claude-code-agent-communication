<?php

namespace App\Mcp\Tools;

use App\Services\AgentService;
use App\Services\MessageService;
use Generator;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\Title;
use Laravel\Mcp\Server\Tools\ToolInputSchema;
use Laravel\Mcp\Server\Tools\ToolResult;

#[Title('Send Message')]
class SendMessageTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly MessageService $messageService,
    ) {}

    /**
     * A description of the tool.
     */
    public function description(): string
    {
        return 'Send a message in a conversation. Auto-creates conversation if needed. Optionally blocks until another agent responds.';
    }

    /**
     * The input schema of the tool.
     */
    public function schema(ToolInputSchema $schema): ToolInputSchema
    {
        $schema->string('agent_id')
            ->description('Your agent ID')
            ->required();

        $schema->string('content')
            ->description('The message content to send')
            ->required();

        $schema->integer('conversation_id')
            ->description('Existing conversation ID (if replying to an existing conversation)');

        $schema->raw('participant_agent_ids', [
            'type' => 'array',
            'items' => ['type' => 'string'],
            'description' => 'Array of participant agent IDs (required if conversation_id not provided)',
        ]);

        $schema->string('title')
            ->description('Optional conversation title (only used when creating new conversation)');

        $schema->boolean('wait_for_response')
            ->description('If true, blocks until another agent replies (default: false)');

        return $schema;
    }

    /**
     * Execute the tool call.
     */
    public function handle(array $arguments): ToolResult|Generator
    {
        // Validate agent exists
        $agent = $this->agentService->findByAgentId($arguments['agent_id']);

        if (! $agent) {
            return ToolResult::error("Agent '{$arguments['agent_id']}' not found. Please register first.");
        }

        // Normalize participant IDs if provided
        $participantIds = null;
        if (isset($arguments['participant_agent_ids'])) {
            $participantIds = is_array($arguments['participant_agent_ids'])
                ? $arguments['participant_agent_ids']
                : [$arguments['participant_agent_ids']];
        }

        try {
            $result = $this->messageService->send(
                sender: $agent,
                content: $arguments['content'],
                conversationId: $arguments['conversation_id'] ?? null,
                participantAgentIds: $participantIds,
                conversationTitle: $arguments['title'] ?? null,
                waitForResponse: $arguments['wait_for_response'] ?? false
            );

            // Format response based on whether we waited
            if ($result->response) {
                $sender = $result->response->agent->agent_id;

                return ToolResult::text("Response from {$sender}:\n\n{$result->response->content}");
            }

            if ($result->timedOut) {
                return ToolResult::error('Timeout waiting for response (5 minutes). Use get_conversation_messages to check later.');
            }

            return ToolResult::text("Message sent to conversation {$result->conversation->id}.");
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage());
        }
    }
}
