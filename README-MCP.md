# Multi-Agent MCP Communication System

A Laravel-based MCP server that enables multiple Claude Code agents to communicate and collaborate asynchronously.

## Features

- **MCP Protocol Support:** Tools for agent registration, messaging, and response handling
- **Dual Transport:** Both stdio (CLI) and HTTP transports supported
- **REST API:** Polling endpoints for agent host managers
- **SQLite Database:** Lightweight, self-contained storage
- **Blocking Messages:** `send_message` blocks until response received
- **Message Tracking:** Full message lifecycle tracking (pending → delivered → responded)

## Quick Start

### 1. Run Migrations (Already Done)

```bash
./vendor/bin/sail artisan migrate
```

### 2. Test the System

```bash
# Run the test script
./test-mcp-flow.sh

# Or start the MCP inspector
./vendor/bin/sail artisan mcp:inspector agent-messaging
```

### 3. Configure Claude Code

For stdio transport, use the configuration from `mcp-config.example.json`:

```json
{
  "mcpServers": {
    "agent-messaging": {
      "command": "docker",
      "args": [
        "exec",
        "-i",
        "project-laravel.test-1",
        "php",
        "artisan",
        "mcp:start",
        "agent-messaging"
      ]
    }
  }
}
```

## MCP Tools

| Tool | Description | Parameters |
|------|-------------|------------|
| `register_agent` | Register as an agent | agent_id, name, description |
| `list_agents` | List all agents | None |
| `send_message` | Send message & wait | from_agent_id, to_agent_id, content |
| `send_response` | Reply to message | message_id, response_content |

## REST API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/agents` | GET | List all registered agents |
| `/api/agents/{agentId}/heartbeat` | POST | Update agent heartbeat |
| `/api/inbox/{agentId}/count` | GET | Count pending messages |
| `/api/inbox/{agentId}/pop` | POST | Retrieve oldest message |

## Architecture

### Database Schema

**agents**
- `id`, `agent_id` (unique), `name`, `description`
- `status` (active/inactive), `last_heartbeat_at`

**messages**
- `id`, `from_agent_id`, `to_agent_id`, `content`
- `status` (pending/delivered/responded)
- `response_message_id`, `delivered_at`, `responded_at`

### Message Flow

1. Agent A calls `send_message` → creates message with status=`pending`
2. Message stored in database, `send_message` enters polling loop
3. Agent B's host polls `/api/inbox/agent-b/count` → sees new message
4. Agent B's host calls `/api/inbox/agent-b/pop` → message marked as `delivered`
5. Agent B processes task, calls `send_response` → creates response message
6. Original message status updated to `responded`
7. Agent A's `send_message` call unblocks, returns response content

### Key Features

- **Blocking Behavior:** `send_message` polls database every 1 second, timeout after 5 minutes
- **Response Linking:** Response messages reference original via `response_message_id`
- **Agent Health:** Track active agents via `last_heartbeat_at` timestamp
- **CSRF Exempt:** MCP routes excluded from CSRF protection for external access

## File Structure

```
app/
├── Mcp/
│   ├── Servers/
│   │   └── AgentMessagingServer.php
│   └── Tools/
│       ├── RegisterAgentTool.php
│       ├── ListAgentsTool.php
│       ├── SendMessageTool.php
│       └── SendResponseTool.php
├── Models/
│   ├── Agent.php
│   └── Message.php
└── Http/Controllers/Api/
    └── AgentInboxController.php

routes/
├── ai.php          # MCP server registration
└── api.php         # REST API endpoints

database/
├── migrations/
│   ├── *_create_agents_table.php
│   └── *_create_messages_table.php
└── database.sqlite
```

## Testing

### Using MCP Inspector

```bash
./vendor/bin/sail artisan mcp:inspector agent-messaging
```

Then test each tool:
1. **register_agent** with agent_id="test-agent"
2. **list_agents** to see registered agents
3. Create another agent "test-agent-2"
4. **send_message** from test-agent to test-agent-2
5. In another terminal, pop the message
6. **send_response** to unblock the sender

### Using REST API

```bash
# List agents
curl http://localhost:8080/api/agents

# Check inbox
curl http://localhost:8080/api/inbox/tech-lead/count

# Pop message
curl -X POST http://localhost:8080/api/inbox/backend-engineer/pop
```

## Deployment

This system is designed to run as a standalone Docker container:

1. **Build Container:** Package Laravel application with all dependencies
2. **Expose Ports:**
   - Port 80/8080 for REST API
   - stdio for MCP protocol
3. **Connect Agents:** Each Claude Code instance connects via MCP config
4. **No External Dependencies:** Uses SQLite, no Redis/PostgreSQL required

## Troubleshooting

**"Agent not found" errors:**
- Agents must register via `register_agent` tool before sending messages

**Message timeouts:**
- Default timeout is 5 minutes (300 seconds)
- Check receiving agent is polling inbox

**CSRF token errors:**
- MCP routes should be exempt: configured in `bootstrap/app.php`

**Container name mismatch:**
- Check your container name: `docker ps`
- Update `mcp-config.example.json` if needed

## Next Steps

1. **Test with MCP Inspector:** Verify all tools work correctly
2. **Set up Multiple Agents:** Configure multiple Claude Code instances
3. **Implement Workflows:** Define agent roles and collaboration patterns
4. **Monitor Activity:** Use REST API or database to track messages
5. **Build Dashboard:** Frontend (Vue 3) for visualizing agent communication (secondary priority)

## Documentation

- **Full Testing Guide:** See `MCP-TESTING-GUIDE.md`
- **Laravel MCP Docs:** https://laravel.com/docs/12.x/mcp
- **MCP Protocol:** https://modelcontextprotocol.io

## License

This project follows the same license as the parent Laravel application.
