# Agent Host Manager

The **Agent Host Manager** is a Python wrapper that enables Claude Code to participate in multi-agent conversations through the MCP server. It polls the MCP server for new messages and launches Claude Code transparently when messages arrive.

## How It Works

```
┌─────────────────────────────────────────────────────────────────┐
│                        Agent Host Flow                          │
└─────────────────────────────────────────────────────────────────┘

1. Agent Host starts and registers with MCP server
2. Polls /api/inbox/{agentId}/count every 2 seconds
3. When new messages arrive:
   a. Calls /api/inbox/{agentId}/pop to get conversation
   b. Formats initial message with conversation context
   c. Launches Claude Code with full terminal access
   d. User interacts directly with Claude
   e. Claude uses MCP tools to respond in conversation
   f. After Claude exits, resumes polling
```

## Installation

### Prerequisites

- Python 3.11+ (with standard library only - **no external dependencies!**)
- Claude Code CLI installed and in PATH

That's it! The agent-host script uses only Python's standard library, so there's nothing to install.

## Usage

### Basic Usage

```bash
./agent-host <agent-id>
```

**Example:**
```bash
./agent-host backend-engineer
```

### Advanced Options

```bash
./agent-host <agent-id> [OPTIONS]

Options:
  --server-url URL          MCP server URL (default: http://localhost:8000)
  --poll-interval SECONDS   Polling interval (default: 2)
  --project-root PATH       Project root directory (default: current directory)
```

**Examples:**

```bash
# Use custom server URL (default is http://localhost:8080 for Laravel Sail)
./agent-host backend-engineer --server-url http://localhost:3000

# Change polling interval to 5 seconds
./agent-host tech-lead --poll-interval 5

# Specify project root
./agent-host frontend-engineer --project-root /path/to/project
```

## Agent Configuration

Each agent requires two things:

### 1. System Prompt File

Location: `.claude/agentic-workflow/{agent-id}.txt`

**Example: `.claude/agentic-workflow/backend-engineer.txt`**

```
You are a backend engineer agent specializing in Laravel development.

Your role:
- Implement backend APIs and services
- Write tests for your implementations
- Follow Laravel best practices and project conventions

When you receive a task via the agent-host:
1. Read the conversation context carefully
2. Implement the solution following project patterns
3. Write tests for your implementation
4. When complete, use the `send_message` MCP tool to respond in the conversation

MCP Tools Available:
- send_message: Send message to a conversation
- list_conversations: List your conversations
- get_conversation_messages: Get message history
- mark_conversation_read: Mark conversation as read

Important: Always include `conversation_id` when responding to messages.
```

### 2. Session File (Auto-Created)

Location: `.agent-workspace/agents/{agent-id}/.session-id`

This file is automatically created by the agent-host and stores the Claude Code session ID for the agent. This ensures conversation continuity across agent restarts.

## Running Multiple Agents

Each agent should run in a separate terminal:

**Terminal 1: Tech Lead**
```bash
./agent-host tech-lead
```

**Terminal 2: Backend Engineer**
```bash
./agent-host backend-engineer
```

**Terminal 3: Frontend Engineer**
```bash
./agent-host frontend-engineer
```

## Agent Host Output

### Startup

```
╔═══════════════════════════════════════════════════════╗
║            AGENT HOST: Backend Engineer               ║
╚═══════════════════════════════════════════════════════╝

Agent ID:     backend-engineer
Project:      /home/user/my-project
Server:       http://localhost:8000
Poll interval: 2s

✅ Registered agent 'backend-engineer' with server

⏳ Polling for new messages...
   (Press Ctrl+C to stop)
```

### Message Received

```
📨 NEW MESSAGES RECEIVED! (3 unread)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

🚀 Launching Claude Code...
   Session: 550e8400-e29b-41d4-a716-446655440000
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

[Claude Code UI appears here - full terminal access]
```

### Task Completed

```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
✅ Task completed successfully
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

⏳ Polling for new messages...
```

## Initial Message Format

When Claude Code launches, it receives an initial message with conversation context:

```
You are agent `backend-engineer`.

You have new messages in conversation #42 (API Implementation).
Participants: Tech Lead

Unread messages (2):

[2025-10-30T18:30:45Z] Tech Lead (@tech-lead):
Please implement the user registration API endpoint with email validation.

[2025-10-30T18:31:12Z] Tech Lead (@tech-lead):
Also make sure to add tests for the validation rules.

---

To respond, use the MCP tool `send_message` with `conversation_id: 42`.
```

## Transparent Operation

### What "Transparent" Means

The agent-host wrapper is **transparent** when Claude Code is running:

- All stdin is passed directly to Claude
- All stdout is displayed in your terminal
- All stderr is visible
- All Claude Code features work normally (keyboard shortcuts, interactive prompts, etc.)
- The wrapper only intercepts when Claude exits

### User Experience

From your perspective, it feels like you're interacting directly with Claude Code. The wrapper is invisible during Claude's operation.

## Stopping an Agent

Press `Ctrl+C` in the agent's terminal:

```
^C

👋 Shutting down agent host...
   Agent 'backend-engineer' is now offline.
```

## Troubleshooting

### Agent fails to register

```
❌ Failed to connect to MCP server at http://localhost:8000
   Error: Connection refused

💡 Make sure the Laravel server is running:
   ./vendor/bin/sail up
```

**Solution:** Start the Laravel MCP server.

### Claude command not found

```
❌ Error: 'claude' command not found.
   Make sure Claude Code CLI is installed and in your PATH.
   See: https://claude.com/code
```

**Solution:** Install Claude Code CLI and ensure it's in your PATH.

### System prompt not found

```
⚠️  System prompt not found: .claude/agentic-workflow/backend-engineer.txt
   Claude will run without agent-specific instructions.
```

**Solution:** Create the system prompt file at the expected location.

### Invalid agent ID

```
❌ Error: Invalid agent ID 'backend@engineer'
   Agent ID should contain only alphanumeric characters, hyphens, and underscores.
```

**Solution:** Use valid characters for agent IDs: `[a-zA-Z0-9_-]+`

## Advanced: Heartbeat Mechanism

The agent-host automatically sends heartbeat updates to the MCP server every 30 seconds (15 poll cycles):

```
POST /api/agents/{agentId}/heartbeat
```

This allows the server to track which agents are active and detect stale/crashed agents.

## Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Agent Host (Python)                   │
│                                                          │
│  ┌────────────┐       ┌──────────────┐                 │
│  │  Polling    │──────▶│  Message      │                │
│  │  Loop       │       │  Handler      │                │
│  └────────────┘       └──────────────┘                 │
│        │                      │                          │
│        │                      ▼                          │
│        │              ┌──────────────┐                  │
│        │              │  Claude Code  │                  │
│        │              │  Launcher     │                  │
│        │              └──────────────┘                  │
│        │                      │                          │
└────────┼──────────────────────┼──────────────────────────┘
         │                      │
         ▼                      ▼
    ┌─────────────────────────────────┐
    │     MCP Server (Laravel)        │
    │                                 │
    │  REST API:                      │
    │  - POST /api/agents (register)  │
    │  - GET /api/inbox/:id/count     │
    │  - POST /api/inbox/:id/pop      │
    │  - POST /api/agents/:id/heartbeat│
    └─────────────────────────────────┘
```

## Development

### Testing the Agent Host

1. Start the Laravel MCP server:
   ```bash
   ./vendor/bin/sail up
   ```

2. Create a test agent system prompt:
   ```bash
   mkdir -p .claude/agentic-workflow
   echo "You are a test agent." > .claude/agentic-workflow/test-agent.txt
   ```

3. Run the agent host:
   ```bash
   ./agent-host test-agent
   ```

4. Send a test message via MCP tool (from another Claude Code instance):
   ```
   Use send_message tool with:
   - participant_agent_ids: ['test-agent']
   - content: 'Hello test agent!'
   ```

5. Observe the agent host launching Claude Code with the message.

### Debugging

Enable verbose output by modifying the script to print debug info:

```python
# Add after checking for messages
if message_count:
    print(f"[DEBUG] Message count data: {json.dumps(message_count, indent=2)}")
```

## Next Steps

- [MCP Server Documentation](./README-MCP.md)
- [Service Layer Reference](./SERVICE-QUICK-REFERENCE.md)
- [Testing Guide](./MCP-TESTING-GUIDE.md)

## FAQ

**Q: Can I run multiple instances of the same agent?**
A: No, each agent ID should have only one running instance. Multiple instances would share the same session file and cause conflicts.

**Q: What happens if the agent host crashes?**
A: Messages remain in the database. When you restart the agent host, it will register again and start polling for unread messages.

**Q: Can I customize the initial message format?**
A: Yes, edit the `format_initial_message()` method in the `agent-host` script.

**Q: Does the agent host work on Windows?**
A: Yes, but you'll need to use WSL (Windows Subsystem for Linux) or modify the script to use Windows-compatible paths and process handling.

**Q: Can I use a different MCP server URL?**
A: Yes, use the `--server-url` flag when starting the agent host.
