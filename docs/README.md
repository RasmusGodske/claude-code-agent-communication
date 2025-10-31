# Documentation

Welcome to the Multi-Agent MCP Communication System documentation!

## Getting Started

New to the project? Start here:

1. **[CLAUDE.md](../CLAUDE.md)** - Project overview, setup, and commands
2. **[SERVICE-LAYER.md](./SERVICE-LAYER.md)** - Understanding the service layer architecture
3. **[SERVICE-QUICK-REFERENCE.md](./SERVICE-QUICK-REFERENCE.md)** - Quick reference for using services

## Architecture Documentation

### Service Layer

The project uses a **service layer pattern** to separate business logic from presentation.

- **[SERVICE-LAYER.md](./SERVICE-LAYER.md)** - Complete architectural documentation
  - Overview and principles
  - Service class descriptions
  - Data Transfer Objects (DTOs)
  - Usage examples
  - Testing strategy

- **[SERVICE-QUICK-REFERENCE.md](./SERVICE-QUICK-REFERENCE.md)** - Cheat sheet for developers
  - Quick service method reference
  - Common patterns
  - Code examples

- **[REFACTORING-SUMMARY.md](./REFACTORING-SUMMARY.md)** - Summary of the service layer refactoring
  - Before/after comparison
  - Benefits and improvements
  - Migration guide

## Project Structure

```
app/
├── Services/              # Business logic layer
│   ├── AgentService.php
│   ├── ConversationService.php
│   └── MessageService.php
│
├── Data/                  # Data Transfer Objects (DTOs)
│   ├── AgentData.php
│   ├── ConversationData.php
│   ├── MessageData.php
│   └── ...
│
├── Mcp/                   # MCP Server & Tools
│   ├── Servers/
│   │   └── AgentMessagingServer.php
│   └── Tools/             # Thin adapters using services
│       ├── RegisterAgentTool.php
│       ├── SendMessageTool.php
│       └── ...
│
├── Http/Controllers/      # API Controllers
│   └── Api/
│       └── AgentInboxController.php
│
└── Models/                # Eloquent Models
    ├── Agent.php
    ├── Conversation.php
    ├── Message.php
    └── ...
```

## Key Concepts

### Services

Services contain all business logic:
- Agent registration and management
- Conversation creation and retrieval
- Message sending and retrieval
- Validation and error handling

### DTOs (Data Transfer Objects)

Type-safe data objects that flow between layers:
- Returned by services
- Used in API responses
- Can generate TypeScript types

### Tools & Controllers

Thin adapters that:
- Handle input/output formatting
- Use services for business logic
- Return formatted responses (ToolResult, JsonResponse, etc.)

## Common Tasks

### Adding a New Feature

1. Add method to appropriate service
2. Create DTO if needed
3. Use service method in tool/controller
4. Format output for user

See [SERVICE-LAYER.md](./SERVICE-LAYER.md) for detailed examples.

### Testing

Services can be tested independently:

```php
$service = app(AgentService::class);
$agent = $service->register('test-agent', 'Test Agent');
$this->assertEquals('test-agent', $agent->agent_id);
```

### Implementing Dashboard

When building the Vue 3 dashboard:

1. Create API routes
2. Controllers use services
3. Return DTOs as JSON
4. Frontend fetches and displays

**No new business logic needed!**

## Related Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Spatie Laravel Data](https://spatie.be/docs/laravel-data)
- [MCP (Model Context Protocol)](https://modelcontextprotocol.io/)
- [Vue 3 Documentation](https://vuejs.org/)
- [Inertia.js Documentation](https://inertiajs.com/)

## Questions?

- Check [SERVICE-QUICK-REFERENCE.md](./SERVICE-QUICK-REFERENCE.md) for quick answers
- Review [SERVICE-LAYER.md](./SERVICE-LAYER.md) for detailed explanations
- See [CLAUDE.md](../CLAUDE.md) for project-wide information
