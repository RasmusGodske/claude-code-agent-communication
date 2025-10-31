# Agent Host CLI

**A lightweight wrapper that transforms Claude Code into a multi-agent orchestration system.**

## What It Does

Agent Host CLI is a simple Python script that:
1. Polls an MCP server for new task messages
2. Launches Claude Code with agent-specific configuration
3. Manages agent sessions and state
4. Handles agent recovery and restart

Think of it as a "process manager" for Claude Code agents - it keeps them running, feeds them tasks, and ensures they can collaborate.

## The Problem We're Solving

**Challenge:** You want multiple Claude Code instances (agents) working together on a project:
- A tech-lead orchestrating work
- A backend-engineer implementing APIs
- A frontend-engineer building UI
- Each agent needs to maintain context and communicate with others

**Without Agent Host:** You'd need to:
- Manually launch multiple Claude instances
- Copy-paste messages between them
- Manage sessions yourself
- Lose state on restart

**With Agent Host:**
- Agents run automatically when tasks arrive
- Communication happens via MCP tools
- Sessions persist across restarts
- Clean terminal UI for monitoring

## How It Works

```
┌──────────────────────────────────────────────────────────┐
│  Agent Host CLI                                          │
│                                                           │
│  while True:                                             │
│    1. Poll MCP server: "Any messages for me?"           │
│    2. If message → Launch Claude with context           │
│    3. Claude works → Exits when done                    │
│    4. Repeat                                             │
└──────────────────────────────────────────────────────────┘
```

**Key Design Principle:** This tool is **non-invasive**. It doesn't modify your global Claude settings. Agent-specific configuration (plugins, permissions, hooks) is passed via the `--settings` flag when launching Claude.

## Directory Structure

```
agent-host-cli/
├── agent-host              # Main Python script (this is the tool)
├── settings.json           # Claude settings for agents (plugins, permissions)
├── plugins/                # Agent automation plugin (idle detection, etc.)
│   └── agent-automation/
└── README.md              # This file
```

## Usage

### Starting an Agent

```bash
# Basic usage
./agent-host backend-engineer

# Custom MCP server URL
./agent-host backend-engineer --server-url http://localhost:8080

# Custom poll interval (default: 2 seconds)
./agent-host backend-engineer --poll-interval 5

# Custom project root
./agent-host backend-engineer --project-root /path/to/project
```

### Interactive Commands (While Running)

Once an agent is running and polling, you can:

- **Press Enter**: Manually trigger Claude (resume current session)
- **Type `reset`**: Clear session and start fresh with agent prompt
- **Type `session`**: Show current session ID
- **Ctrl+C**: Stop the agent

### Expected Project Structure

Agent Host expects your project to have:

```
your-project/
├── .claude/
│   └── agentic-workflow/          # Agent system prompts
│       ├── backend-engineer.txt    # Prompt for this agent
│       ├── frontend-engineer.txt
│       └── tech-lead.txt
│
└── .agent-workspace/               # Created automatically (gitignored)
    └── agents/
        ├── backend-engineer/
        │   └── .session-id         # Persistent session
        └── frontend-engineer/
            └── .session-id
```

**Note:** Directory names are conventions, not requirements. We're still experimenting with the best structure. The key is having agent-specific system prompts somewhere predictable.

## Configuration

### System Prompts

Create a text file for each agent with its instructions:

**`.claude/agentic-workflow/backend-engineer.txt`**
```text
You are a backend-engineer agent specializing in Laravel development.

Responsibilities:
- Implement backend APIs and database models
- Write PHPUnit tests for all code
- Follow PSR-12 coding standards
- Use Eloquent ORM for database operations

When you receive a task via conversation:
1. Read all messages in the conversation using get_conversation_messages
2. Implement the requested feature following project patterns
3. Run tests to verify your work
4. Respond in the conversation using send_message with the conversation_id

Available MCP Tools:
- list_conversations: See your active conversations
- get_conversation_messages: Read conversation history
- send_message: Send messages in conversations
- mark_conversation_read: Mark conversation as read
```

### Settings File (`settings.json`)

The agent-host-cli comes with a settings file that configures:
- **Permissions**: Which tools agents can use without asking
- **Plugins**: Agent automation (idle detection hooks)
- **MCP Servers**: Enables the agent-messaging MCP server

```json
{
  "permissions": {
    "allow": [
      "mcp__agent-messaging__*"  // Allow all agent messaging tools
    ]
  },
  "plugins": [
    {
      "path": "./agent-host-cli/plugins/agent-automation"
    }
  ]
}
```

This file is passed to Claude via `--settings ./agent-host-cli/settings.json`, keeping your global Claude settings clean.

## Design Philosophy

### 1. Non-Invasive
- **Don't touch global Claude config** (`~/.config/Claude/`)
- Agent-specific settings injected per-launch
- Developers can still use `claude` normally

### 2. Plug-and-Play
- Drop into any project
- Minimal setup (just text files with prompts)
- No complex build steps or dependencies

### 3. Flexible
- Directory structure is a recommendation
- Customize prompts however you want
- Fork and modify the script if needed

### 4. Transparent
- Simple Python code (< 500 lines)
- Easy to understand and debug
- All behavior visible in the script

### 5. Project-Specific
- Each project defines its own agents
- Agent behavior tailored to project needs
- Configuration checked into project repo

## Agent Automation Plugin

The included plugin (`plugins/agent-automation`) provides:

**Idle Detection Hook:**
- Detects when Claude has been idle for too long
- Can trigger auto-restart or send alerts
- Uses environment variables (`AGENT_ID`, `MCP_SERVER_URL`)

The plugin is automatically loaded via `settings.json` - no additional setup needed.

## Environment Variables

Agent Host sets these when launching Claude:

- `AGENT_ID`: The agent identifier (e.g., "backend-engineer")
- `MCP_SERVER_URL`: URL of the MCP server (e.g., "http://localhost:8080")

Plugins and hooks can use these for agent-aware behavior.

## Requirements

- **Python 3.11+** (no additional packages needed - uses stdlib only)
- **Claude Code CLI** installed and in PATH
- **MCP Server** running (see `../agent-communication-mcp-server/`)

## Installation

```bash
# Option 1: Use directly from this directory
cd agent-host-cli
./agent-host backend-engineer

# Option 2: Add to PATH
export PATH="$PATH:/path/to/agent-host-cli"
agent-host backend-engineer

# Option 3: Symlink to /usr/local/bin
ln -s /path/to/agent-host-cli/agent-host /usr/local/bin/agent-host
agent-host backend-engineer
```

## Troubleshooting

### "claude: command not found"
```bash
# Check if Claude is installed
which claude

# Add Claude to PATH
export PATH="$PATH:$HOME/.local/bin"  # Or wherever Claude is installed
```

### "Failed to connect to MCP server"
```bash
# Verify MCP server is running
curl http://localhost:8080/api/agents

# Start the MCP server if needed
cd ../agent-communication-mcp-server
./vendor/bin/sail up
```

### "System prompt not found"
```bash
# Check that agent prompt file exists
ls .claude/agentic-workflow/backend-engineer.txt

# Create one if missing (see Configuration section above)
```

### Agent not receiving messages
```bash
# Check agent is registered with server
curl http://localhost:8080/api/agents | jq

# Check inbox for messages
curl http://localhost:8080/api/inbox/backend-engineer/count | jq
```

### Session issues / want to start fresh
```bash
# Option 1: Use the reset command while agent is running
# (just type "reset" and press Enter)

# Option 2: Manually delete session file
rm .agent-workspace/agents/backend-engineer/.session-id
```

## Future Ideas

- `agent-host init` - Scaffold agent configuration in a new project
- `agent-host list` - Show all defined agents in current project
- `agent-host logs {agent-id}` - View agent activity history
- WebSocket support (push instead of poll for lower latency)
- Agent templates library (common agent types)
- Configuration validation

## Related Components

This tool is part of a larger multi-agent system:

- **MCP Server** (`../agent-communication-mcp-server/`) - Laravel backend that handles message routing
- **Documentation** (`../docs/`) - Architecture and design decisions
- **Examples** (TBD) - Reference implementations showing agents in action

## Development

The script is straightforward Python. Main components:

```python
class AgentHost:
    def poll_inbox(self):       # Poll MCP server API
    def launch_claude(self):    # Start Claude with config
    def run(self):              # Main loop
```

Want to customize behavior? Fork it and make it yours!

## Contributing

This is an experimental project exploring multi-agent workflows with Claude Code.

**Feedback welcome on:**
- Directory structure conventions
- Agent prompt patterns
- Configuration approaches
- Feature ideas

## License

[To be determined]