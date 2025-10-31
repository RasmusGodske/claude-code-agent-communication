# Service Layer Quick Reference

This is a quick reference guide for using the service layer in the Multi-Agent MCP Communication System.

## Quick Start

### Inject Services in Your Class

```php
use App\Services\AgentService;
use App\Services\ConversationService;
use App\Services\MessageService;

class YourClass
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ConversationService $conversationService,
        private readonly MessageService $messageService,
    ) {}
}
```

## AgentService Cheat Sheet

```php
// Register or update agent
$agent = $agentService->register(
    agentId: 'backend-engineer',
    name: 'Backend Engineer',
    description: 'Handles backend tasks'
);

// Find agent
$agent = $agentService->findByAgentId('backend-engineer');

// Get agent model (for passing to other services)
$agentModel = $agentService->getModelByAgentId('backend-engineer');

// List all agents
$agents = $agentService->listAll();

// Update heartbeat
$agent = $agentService->updateHeartbeat('backend-engineer');

// Validate multiple agents exist
$validation = $agentService->validateAgentsExist(['agent1', 'agent2']);
// Returns: ['valid' => true/false, 'missing' => [...]]
```

## ConversationService Cheat Sheet

```php
// Get or create conversation (automatic conversation matching)
$conversation = $conversationService->getOrCreate(
    participants: $agentCollection,  // Collection<Agent>
    title: 'Project Discussion'       // optional
);

// Find conversation by ID
$conversation = $conversationService->findById(123);

// Check if agent is participant
$isParticipant = $conversationService->isParticipant($conversation, $agent);

// List conversations for agent
$conversations = $conversationService->listForAgent($agent);
// Returns Collection<ConversationWithUnreadData>

// Mark conversation as read
$success = $conversationService->markAsRead($conversation, $agent);

// Get unread count
$unreadCount = $conversationService->getUnreadCount($conversation, $agent);

// Find conversation by exact participants
$conversation = $conversationService->findByParticipants([1, 2, 3]); // Agent IDs

// Create new conversation
$conversationData = $conversationService->create(
    participants: $agentCollection,
    title: 'New Conversation'
);
```

## MessageService Cheat Sheet

```php
// Send a simple message
$result = $messageService->send(
    sender: $agent,
    content: 'Hello team!',
    conversationId: 123
);

// Send message and wait for response (blocking)
$result = $messageService->send(
    sender: $agent,
    content: 'Can someone help?',
    conversationId: 123,
    waitForResponse: true
);

// Check response
if ($result->response) {
    echo $result->response->content;
} elseif ($result->timedOut) {
    echo "No response after 5 minutes";
}

// Create new conversation and send message
$result = $messageService->send(
    sender: $agent,
    content: 'Starting new conversation',
    participantAgentIds: ['tech-lead', 'backend-engineer', 'frontend-dev'],
    conversationTitle: 'Feature Discussion'
);

// Get messages from conversation
$messages = $messageService->getMessages(
    conversation: $conversation,
    limit: 50  // default 50, max 200
);

foreach ($messages as $message) {
    echo "[{$message->agent->agent_id}] {$message->content}\n";
}
```

## Common Patterns

### Pattern 1: MCP Tool Handler

```php
public function handle(array $arguments): ToolResult|Generator
{
    // 1. Get agent
    $agent = $this->agentService->getModelByAgentId($arguments['agent_id']);
    if (!$agent) {
        return ToolResult::error("Agent not found.");
    }

    // 2. Call service
    try {
        $result = $this->someService->doSomething($agent, ...);
    } catch (\InvalidArgumentException $e) {
        return ToolResult::error($e->getMessage());
    }

    // 3. Format output
    return ToolResult::text("Success!");
}
```

### Pattern 2: API Controller

```php
public function index(Request $request): JsonResponse
{
    $agents = $this->agentService->listAll();

    return response()->json([
        'agents' => $agents,
    ]);
}

public function show(string $agentId): JsonResponse
{
    $agent = $this->agentService->findByAgentId($agentId);

    if (!$agent) {
        return response()->json(['error' => 'Not found'], 404);
    }

    return response()->json(['agent' => $agent]);
}
```

### Pattern 3: Complex Workflow

```php
// Register multiple agents
$agent1 = $this->agentService->getModelByAgentId('tech-lead');
$agent2 = $this->agentService->getModelByAgentId('backend-engineer');

// Get or create conversation
$conversation = $this->conversationService->getOrCreate(
    collect([$agent1, $agent2]),
    'Sprint Planning'
);

// Send message
$result = $this->messageService->send(
    sender: $agent1,
    content: 'What should we work on?',
    conversationId: $conversation->id,
    waitForResponse: true
);

// Mark as read
$this->conversationService->markAsRead($conversation, $agent1);
```

## Data Transfer Objects (DTOs)

### Accessing DTO Properties

```php
// AgentData
$agent->id
$agent->agent_id
$agent->name
$agent->description
$agent->status
$agent->last_heartbeat_at
$agent->created_at
$agent->updated_at

// ConversationData
$conversation->id
$conversation->title
$conversation->participants  // DataCollection<AgentData>
$conversation->created_at
$conversation->updated_at

// MessageData
$message->id
$message->conversation_id
$message->agent  // AgentData
$message->content
$message->created_at

// SendMessageResultData
$result->message       // MessageData
$result->conversation  // ConversationData
$result->response      // ?MessageData (if waited)
$result->timedOut      // bool

// ConversationWithUnreadData
$data->conversation    // ConversationData
$data->unread_count    // int
$data->last_message    // ?MessageData
```

## Error Handling

Services throw exceptions for invalid operations:

```php
try {
    $result = $service->doSomething(...);
} catch (\InvalidArgumentException $e) {
    // Validation error
    return ToolResult::error($e->getMessage());
}
```

Common exceptions:
- `\InvalidArgumentException` - Invalid input (missing participants, agent not found, etc.)

## Tips

1. **Always use services** for business logic - never query models directly in tools/controllers
2. **Services return DTOs** - type-safe data objects
3. **Tools/Controllers are thin** - just handle formatting and I/O
4. **Services are singletons** - automatically injected by Laravel
5. **Test services independently** - no need to test through HTTP/MCP layer

## See Also

- [Full Service Layer Documentation](./SERVICE-LAYER.md)
- [CLAUDE.md](../CLAUDE.md) - Project overview
