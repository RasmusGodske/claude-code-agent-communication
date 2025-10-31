# Agent Automation Plugin

This Claude Code plugin enables autonomous multi-agent operation by detecting idle state and providing graceful exit recommendations.

## How It Works

### The Problem

In multi-agent workflows, agents complete their work and then wait for user input, breaking automation:

1. Tech-lead delegates task → frontend-engineer
2. Agent wrapper starts Claude session
3. Frontend-engineer completes work
4. **Claude waits for user input** ❌
5. User must manually press CTRL-C to resume polling

### The Solution

This plugin uses Claude Code's **Notification hook** to detect idle state (60+ seconds) and automatically check for pending work:

1. Agent completes work
2. Session becomes idle (no input for 60 seconds)
3. **Notification hook triggers** → `check-idle.sh` runs
4. Script checks MCP server for pending messages via REST API
5. If no messages found, displays recommendation to exit
6. Agent exits gracefully (manually or via prompt)
7. Agent-host wrapper automatically resumes polling ✅

## Plugin Structure

```
.claude/plugins/agent-automation/
├── .claude-plugin/
│   └── plugin.json          # Plugin manifest
├── hooks/
│   └── hooks.json           # Hook configuration (Notification event)
├── scripts/
│   └── check-idle.sh        # Idle detection script
└── README.md                # This file
```

## Installation

The plugin is automatically loaded by the `agent-host` wrapper when launching Claude Code:

```bash
./agent-host <agent-id>
```

The wrapper passes:
- `--plugin-dir .claude/plugins/agent-automation` flag
- `AGENT_ID` environment variable
- `MCP_SERVER_URL` environment variable

## How the Hook Works

### Trigger Condition

Claude Code's Notification hook fires when:
- **60 seconds of idle time** (no user input)
- User permission prompts
- Other notification events

### Hook Action

The `check-idle.sh` script:

1. **Checks if running as agent** (`AGENT_ID` env var set)
2. **Queries MCP REST API** for pending messages:
   ```bash
   GET /api/inbox/{agent-id}/count
   ```
3. **Decision logic:**
   - **Messages found** → Stay in session, wrapper will deliver them
   - **No messages** → Display exit recommendation + create signal file

### Output Example

```
🤖 [Agent Automation] Idle detection triggered for agent: frontend-engineer
✅ [Agent Automation] No pending work detected.
   Session has been idle for 60+ seconds with no new tasks.

💡 RECOMMENDATION: Exit this session to return to polling mode.
   The agent-host wrapper will automatically pick up new work.

   To exit manually: Press Ctrl+D or type 'exit'
   Signal file created: /tmp/agent-frontend-engineer-should-exit
```

## Agent Workflow

### Autonomous Operation Flow

```
┌─────────────────────────────────────────────────────────────┐
│                    Autonomous Agent Cycle                    │
└─────────────────────────────────────────────────────────────┘

1. Agent-host polls MCP server (every 2s)
2. New message arrives → launches Claude with plugin
3. Agent processes work and completes task
4. Agent becomes idle (no user interaction)
5. After 60s → Notification hook triggers
6. Plugin checks for pending work:
   ├─ Messages found → Stay active (wrapper will deliver)
   └─ No messages → Display exit recommendation
7. Agent exits session (manually or via prompt instruction)
8. Agent-host resumes polling ↻ back to step 1
```

### Agent Prompt Guidance

Agents are configured to exit after completing work:

```
**Autonomous Operation**: After completing your work and signaling
completion, simply end your session. The agent-host wrapper will
automatically detect when you exit and return to polling mode,
listening for new tasks. No additional actions needed - the wrapper
handles autonomous operation.
```

## Environment Variables

The plugin expects these environment variables (set by agent-host):

- **`AGENT_ID`**: The agent's unique identifier (e.g., `backend-engineer`)
- **`MCP_SERVER_URL`**: The MCP server base URL (default: `http://localhost:8080`)

## REST API Integration

The plugin integrates with the MCP server's REST API:

### Check Message Count

```bash
GET /api/inbox/{agent-id}/count

Response:
{
  "agent_id": "frontend-engineer",
  "has_messages": false,
  "total_unread_messages": 0,
  "unread_conversations": 0
}
```

## Debugging

### Enable Plugin Debug Mode

```bash
claude --debug plugins
```

### Test the Hook Manually

```bash
export AGENT_ID="test-agent"
export MCP_SERVER_URL="http://localhost:8080"
./.claude/plugins/agent-automation/scripts/check-idle.sh
```

### Check Hook Execution

Look for plugin output in Claude's terminal when idle for 60+ seconds.

## Configuration

### Adjust Timeout

Edit `hooks/hooks.json` to change the script timeout:

```json
{
  "Notification": [
    {
      "hooks": [
        {
          "type": "command",
          "command": "\"${CLAUDE_PLUGIN_ROOT}\"/scripts/check-idle.sh",
          "timeout": 30
        }
      ]
    }
  ]
}
```

### Disable for Specific Agents

The plugin only activates when `AGENT_ID` is set. Regular Claude Code sessions (without agent-host) are unaffected.

## Troubleshooting

### Hook Not Triggering

1. **Check idle time**: Must be 60+ seconds without input
2. **Verify plugin loaded**:
   ```bash
   claude --debug plugins
   # Look for "agent-automation" in loaded plugins
   ```
3. **Check script permissions**:
   ```bash
   ls -la .claude/plugins/agent-automation/scripts/check-idle.sh
   # Should be executable (-rwxr-xr-x)
   ```

### Script Fails to Check Messages

1. **Verify MCP server is running**:
   ```bash
   curl http://localhost:8080/api/agents
   ```
2. **Check environment variables**:
   ```bash
   echo $AGENT_ID
   echo $MCP_SERVER_URL
   ```
3. **Run script manually** (see Debugging section above)

### Agent Doesn't Exit

The plugin **recommends** exit but doesn't force it. Agents should be prompted to exit after completing work. Update agent prompts to include explicit exit instructions.

## Benefits

✅ **Fully autonomous operation** - no manual intervention needed
✅ **Graceful degradation** - if hook fails, wrapper still works
✅ **Non-intrusive** - only affects agent sessions, not regular Claude use
✅ **Transparent operation** - clear messaging about what's happening
✅ **Fail-safe** - defaults to staying in session if uncertain

## License

MIT
