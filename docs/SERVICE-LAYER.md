# Service Layer Architecture

## Overview

The application uses a **service layer pattern** to separate business logic from presentation logic (MCP tools, API controllers, and future dashboard UI). This architecture makes the codebase more maintainable, testable, and reusable.

## Architecture Principles

### The Problem We Solved

Previously, MCP tools contained all business logic directly:
- 188 lines of code in `SendMessageTool` handling database operations, validation, and response formatting
- Logic duplicated across MCP tools and API controllers
- Difficult to test business logic in isolation
- Hard to reuse logic in future dashboard implementation

### The Solution

We introduced a **service layer** that separates concerns:

```
┌─────────────────────────────────────────────────────────┐
│                    Presentation Layer                    │
│  (MCP Tools, API Controllers, Future Dashboard)          │
│  - Handle input/output formatting                        │
│  - Return ToolResult or JsonResponse                     │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│                     Service Layer                        │
│  (AgentService, ConversationService, MessageService)     │
│  - Business logic and validation                         │
│  - Database operations                                   │
│  - Returns Data Transfer Objects (DTOs)                  │
└────────────────────┬────────────────────────────────────┘
                     │
                     ▼
┌─────────────────────────────────────────────────────────┐
│                     Data Layer                           │
│  (Eloquent Models, Database)                             │
└─────────────────────────────────────────────────────────┘
```

## Service Classes

### AgentService

Located: `app/Services/AgentService.php`

**Responsibilities:**
- Register and update agents
- Find agents by agent_id
- List all agents
- Update agent heartbeat
- Validate multiple agents exist

**Key Methods:**

```php
// Register or update an agent
public function register(
    string $agentId,
    string $name,
    ?string $description = null,
    string $status = 'active'
): AgentData

// Find agent by agent_id
public function findByAgentId(string $agentId): ?AgentData

// Get Agent model (for internal service use)
public function getModelByAgentId(string $agentId): ?Agent

// List all agents
public function listAll(): Collection<int, AgentData>

// Update heartbeat timestamp
public function updateHeartbeat(string $agentId): ?AgentData

// Validate agents exist
public function validateAgentsExist(array $agentIds): array
```

### ConversationService

Located: `app/Services/ConversationService.php`

**Responsibilities:**
- Create conversations with participants
- Find existing conversations by participants
- Get or create conversations (find existing or create new)
- Verify agent participation
- List conversations for an agent
- Mark conversations as read
- Get unread counts

**Key Methods:**

```php
// Find conversation with exact participant match
public function findByParticipants(array $agentIds): ?Conversation

// Create new conversation
public function create(Collection $participants, ?string $title = null): ConversationData

// Get existing or create new conversation
public function getOrCreate(Collection $participants, ?string $title = null): Conversation

// Get conversation by ID
public function findById(int $conversationId): ?Conversation

// Check if agent is participant
public function isParticipant(Conversation $conversation, Agent $agent): bool

// List all conversations for agent
public function listForAgent(Agent $agent): Collection<int, ConversationWithUnreadData>

// Mark conversation as read
public function markAsRead(Conversation $conversation, Agent $agent): bool

// Get unread count
public function getUnreadCount(Conversation $conversation, Agent $agent): int
```

### MessageService

Located: `app/Services/MessageService.php`

**Responsibilities:**
- Send messages to conversations
- Wait for responses (blocking behavior)
- Retrieve messages from conversations
- Handle conversation auto-creation

**Key Methods:**

```php
// Send a message (with optional blocking for response)
public function send(
    Agent $sender,
    string $content,
    ?int $conversationId = null,
    ?array $participantAgentIds = null,
    ?string $conversationTitle = null,
    bool $waitForResponse = false
): SendMessageResultData

// Get messages from conversation
public function getMessages(
    Conversation $conversation,
    int $limit = 50
): Collection<int, MessageData>
```

## Data Transfer Objects (DTOs)

Located: `app/Data/`

We use **Spatie Laravel Data** for type-safe data transfer between layers.

### AgentData

```php
public function __construct(
    public int $id,
    public string $agent_id,
    public string $name,
    public ?string $description,
    public string $status,
    public ?Carbon $last_heartbeat_at,
    public Carbon $created_at,
    public Carbon $updated_at,
) {}
```

### ConversationData

```php
public function __construct(
    public int $id,
    public ?string $title,
    public DataCollection $participants, // Collection of AgentData
    public Carbon $created_at,
    public Carbon $updated_at,
) {}
```

### MessageData

```php
public function __construct(
    public int $id,
    public int $conversation_id,
    public AgentData $agent,
    public string $content,
    public Carbon $created_at,
) {}
```

### SendMessageResultData

```php
public function __construct(
    public MessageData $message,
    public ConversationData $conversation,
    public ?MessageData $response = null,
    public bool $timedOut = false,
) {}
```

### ConversationWithUnreadData

```php
public function __construct(
    public ConversationData $conversation,
    public int $unread_count,
    public ?MessageData $last_message = null,
) {}
```

## Usage Examples

### Example 1: MCP Tool Using Services

**Before (188 lines):**
```php
class SendMessageTool extends Tool
{
    public function handle(array $arguments): ToolResult|Generator
    {
        // 188 lines of business logic, database queries, validation...
    }
}
```

**After (40 lines):**
```php
class SendMessageTool extends Tool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly MessageService $messageService,
    ) {}

    public function handle(array $arguments): ToolResult|Generator
    {
        // 1. Validate agent
        $agent = $this->agentService->getModelByAgentId($arguments['agent_id']);
        if (!$agent) {
            return ToolResult::error("Agent not found.");
        }

        // 2. Call service
        try {
            $result = $this->messageService->send(
                sender: $agent,
                content: $arguments['content'],
                conversationId: $arguments['conversation_id'] ?? null,
                participantAgentIds: $arguments['participant_agent_ids'] ?? null,
                waitForResponse: $arguments['wait_for_response'] ?? false
            );

            // 3. Format output
            if ($result->response) {
                return ToolResult::text("Response: {$result->response->content}");
            }

            return ToolResult::text("Message sent.");
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage());
        }
    }
}
```

### Example 2: API Controller Using Services

```php
class AgentInboxController extends Controller
{
    public function __construct(
        private readonly AgentService $agentService,
    ) {}

    public function listAgents(): JsonResponse
    {
        $agents = $this->agentService->listAll();

        return response()->json([
            'agents' => $agents->map(fn ($agent) => [
                'agent_id' => $agent->agent_id,
                'name' => $agent->name,
                'status' => $agent->status,
            ]),
        ]);
    }
}
```

### Example 3: Future Dashboard Component

When you implement the Vue 3 dashboard, you can use the same services via API endpoints:

```typescript
// Frontend TypeScript
interface Agent {
  agent_id: string;
  name: string;
  status: string;
}

async function fetchAgents(): Promise<Agent[]> {
  const response = await fetch('/api/agents');
  return response.json();
}
```

The API endpoint uses `AgentService`, so no duplication needed!

## Benefits of This Architecture

### 1. Reusability
- Same service logic used by MCP tools, API controllers, and future dashboard
- No code duplication

### 2. Testability
- Services can be unit tested independently
- Mock services in tool/controller tests
- Test business logic without MCP/HTTP layer

### 3. Maintainability
- Business logic in one place
- Tools/controllers become thin adapters (20-40 lines)
- Easy to find and modify logic

### 4. Separation of Concerns
- **Services**: Business logic and validation
- **Tools**: MCP input/output formatting
- **Controllers**: HTTP request/response handling
- **Models**: Database relationships

### 5. Type Safety
- Spatie Data DTOs provide strong typing
- TypeScript types can be auto-generated from DTOs
- IDE autocompletion and type checking

## Dependency Injection

Laravel automatically injects services into constructors:

```php
class SendMessageTool extends Tool
{
    // Laravel automatically provides these
    public function __construct(
        private readonly AgentService $agentService,
        private readonly MessageService $messageService,
    ) {}
}
```

Services are **singletons** by default in Laravel, so they're efficiently reused.

## Service Dependencies

Services can depend on other services:

```php
class MessageService
{
    public function __construct(
        private readonly ConversationService $conversationService,
    ) {}

    public function send(...) {
        // Can use ConversationService methods
        $conversation = $this->conversationService->getOrCreate(...);
    }
}
```

## Error Handling

Services throw exceptions for invalid operations:

```php
try {
    $result = $this->messageService->send(...);
} catch (\InvalidArgumentException $e) {
    // Handle validation errors
    return ToolResult::error($e->getMessage());
}
```

## Future Dashboard Integration

When implementing the Vue 3 dashboard, follow this pattern:

1. **Create API endpoints** in `routes/api.php`
2. **Controllers use services** to fetch data
3. **Return DTOs as JSON** (Spatie Data handles serialization)
4. **Frontend fetches from API** and displays data

**No business logic in controllers or frontend** - it all lives in services!

## File Structure

```
app/
├── Services/
│   ├── AgentService.php
│   ├── ConversationService.php
│   └── MessageService.php
├── Data/
│   ├── AgentData.php
│   ├── ConversationData.php
│   ├── ConversationWithUnreadData.php
│   ├── MessageData.php
│   └── SendMessageResultData.php
├── Mcp/
│   └── Tools/
│       ├── RegisterAgentTool.php      (uses AgentService)
│       ├── SendMessageTool.php        (uses AgentService + MessageService)
│       ├── ListConversationsTool.php  (uses AgentService + ConversationService)
│       └── ...
└── Http/
    └── Controllers/
        └── Api/
            └── AgentInboxController.php  (uses AgentService)
```

## Testing Services

```php
use App\Services\AgentService;

class AgentServiceTest extends TestCase
{
    public function test_can_register_agent(): void
    {
        $service = app(AgentService::class);

        $agent = $service->register(
            agentId: 'test-agent',
            name: 'Test Agent'
        );

        $this->assertEquals('test-agent', $agent->agent_id);
        $this->assertEquals('Test Agent', $agent->name);
        $this->assertEquals('active', $agent->status);
    }
}
```

## Next Steps

When implementing the dashboard:

1. **Create API routes** in `routes/api.php` that use services
2. **Create Inertia pages** in `resources/js/pages/Dashboard/`
3. **Fetch data via API** or Inertia props
4. **Display conversations, messages, and agents**
5. **Use existing services** - no new business logic needed!

The heavy lifting is done - you just need to wire up the UI!
