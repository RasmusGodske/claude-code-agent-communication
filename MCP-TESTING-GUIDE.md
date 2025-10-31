# MCP Server Testing Guide

## Multi-Agent Communication System Setup

This project provides an MCP server for multi-agent communication with both **stdio** and **HTTP** transports.

### Available Endpoints

#### 1. MCP Server (stdio - for CLI/MCP clients)
```bash
php artisan mcp:start agent-messaging
```

#### 2. MCP Server (HTTP - for web clients)
```
POST http://localhost:8080/mcp/agent-messaging
```

#### 3. REST API (for agent host polling)
- `GET http://localhost:8080/api/inbox/{agentId}/count` - Check pending messages
- `POST http://localhost:8080/api/inbox/{agentId}/pop` - Get oldest pending message
- `GET http://localhost:8080/api/agents` - List all registered agents
- `POST http://localhost:8080/api/agents/{agentId}/heartbeat` - Update agent heartbeat

### MCP Tools Available

1. **register_agent** - Register an agent with the server
2. **list_agents** - List all registered agents
3. **send_message** - Send a message to another agent (blocking until response)
4. **send_response** - Respond to a message from another agent

### Testing with MCP Inspector (stdio)

Run the inspector to test tools interactively:

```bash
./vendor/bin/sail artisan mcp:inspector agent-messaging
```

This will launch a web interface where you can:
- List available tools
- Test each tool with different parameters
- See responses in real-time

### Testing with cURL (REST API)

#### Register an agent:
```bash
# Via REST API is not available - use MCP tools instead
```

#### Check inbox count:
```bash
curl http://localhost:8080/api/inbox/tech-lead/count
```

#### Pop a message:
```bash
curl -X POST http://localhost:8080/api/inbox/tech-lead/pop
```

#### List all agents:
```bash
curl http://localhost:8080/api/agents
```

### Testing Flow Example

1. **Agent A registers:**
   ```
   Tool: register_agent
   - agent_id: "tech-lead"
   - name: "Tech Lead Agent"
   - description: "Coordinates development tasks"
   ```

2. **Agent B registers:**
   ```
   Tool: register_agent
   - agent_id: "backend-engineer"
   - name: "Backend Engineer Agent"
   - description: "Handles backend development"
   ```

3. **Agent A sends message to Agent B:**
   ```
   Tool: send_message
   - from_agent_id: "tech-lead"
   - to_agent_id: "backend-engineer"
   - content: "Please implement the user authentication API"
   ```
   *(This call blocks)*

4. **Agent B's host polls for messages:**
   ```bash
   curl -X POST http://localhost:8080/api/inbox/backend-engineer/pop
   ```

5. **Agent B processes and responds:**
   ```
   Tool: send_response
   - message_id: 1
   - response_content: "Authentication API completed. Used JWT tokens."
   ```

6. **Agent A's send_message unblocks with the response**

### Claude Code MCP Configuration

#### For stdio transport:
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

#### For HTTP transport:
HTTP transport configuration with Claude Code is still being finalized. Use stdio for now.

### Database

- **Location:** `database/database.sqlite`
- **Tables:** `agents`, `messages`
- **Inspect data:**
  ```bash
  ./vendor/bin/sail artisan tinker
  >>> App\Models\Agent::all()
  >>> App\Models\Message::all()
  ```

### Troubleshooting

- **No agents found:** Make sure to call `register_agent` first
- **Message timeout:** Default timeout is 5 minutes (300 seconds)
- **CSRF errors:** MCP routes are excluded from CSRF protection
- **Container name:** Update the docker container name in config if different

### Architecture Notes

- **Message Status Flow:** `pending` → `delivered` → `responded`
- **Blocking Behavior:** `send_message` polls database every 1 second
- **Response Linking:** Response messages link back via `response_message_id`
- **Agent Health:** Track with `last_heartbeat_at` and heartbeat endpoint
