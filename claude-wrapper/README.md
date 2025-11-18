# Claude Code Multi-Agent Wrapper

A transparent wrapper for Claude Code that enables multiple Claude Code instances to communicate asynchronously through message injection during idle states.

## Features

- **Transparent PTY proxying** - Claude Code runs in a pseudo-terminal with full terminal features preserved
- **Idle detection** - Automatically detects when Claude is waiting for input (timeout-based)
- **Message injection** - Injects messages from inbox as if user typed them
- **File-based inbox** - Monitor directory for new messages (`.md` files)
- **Session persistence** - Each agent maintains conversation history across restarts
- **Status line** - Optional fixed status bar at top showing idle/active state with live timer
- **Terminal resize handling** - Automatically adjusts to terminal size changes
- **Modular architecture** - Clean separation of concerns for easy maintenance

## Project Structure

```
claude-wrapper/
├── claude_wrapper/              # Main Python package
│   ├── __init__.py             # Package initialization
│   ├── cli.py                  # CLI entry point & main orchestration
│   ├── terminal.py             # PTY & terminal management
│   ├── idle_detector.py        # Idle detection logic
│   ├── inbox_client.py         # File-based inbox monitoring
│   ├── status_line.py          # Status line display with scrolling regions
│   ├── session_manager.py      # Session persistence management
│   └── config.py               # Configuration loading
├── claude-conversations/        # Inbox directory (created automatically)
│   └── {agent-id}/             # Per-agent inbox
│       ├── *.md                # Unread messages
│       └── processed/          # Processed messages
├── claude-wrapper.py           # Simple entry point script
├── wrapper.log                 # Log file (when --log-file is used)
└── README.md                   # This file
```

## Module Overview

### `cli.py` - Main Orchestrator (The "Brain")
- Coordinates all other modules
- Runs the main I/O loop using `select()` for non-blocking I/O
- Handles command-line arguments
- Manages signal handlers (SIGWINCH for terminal resize)
- Contains the `ClaudeWrapper` class and `Logger` class

**Key methods:**
- `run()` - Main entry point that starts everything
- `_io_loop()` - Main loop that proxies I/O and checks for idle state

### `terminal.py` - PTY Management
- Creates pseudo-terminal (PTY) for Claude Code
- Sets terminal to raw mode for transparent I/O
- Handles terminal size detection and updates
- Spawns Claude Code process in PTY
- Injects messages into Claude's stdin
- Forwards signals (SIGWINCH) to Claude process

**Key methods:**
- `create_pty()` - Creates the pseudo-terminal with correct size
- `spawn_claude()` - Starts Claude Code in the PTY
- `inject_message()` - Injects messages as if user typed them
- `get_terminal_size()` - Gets current terminal dimensions
- `set_pty_size()` - Updates PTY size (reserves top line if status enabled)
- `update_pty_size()` - Updates PTY size on terminal resize
- `send_signal()` - Sends signals to Claude process

### `idle_detector.py` - Idle Detection
- Tracks when Claude Code is idle (waiting for input)
- Uses timeout-based detection (default: no output for 3 seconds)
- Maintains state (idle/active)
- Tracks idle duration for status display

**Key methods:**
- `on_output()` - Called when Claude produces output, returns if became active
- `on_input()` - Called when user types input, returns if became active
- `check_idle()` - Checks if timeout has elapsed, returns if became idle
- `get_idle_duration()` - Returns how long idle in seconds

### `status_line.py` - Status Line Display
- Displays a fixed status bar at the top of the terminal
- Uses ANSI scrolling regions to isolate from Claude's output
- Updates display when idle state changes
- Shows live timer when idle
- Rate-limited redraws to avoid performance issues

**How it works:**
- Line 1: Fixed status bar (outside scrolling region)
- Lines 2-N: Scrolling region for Claude Code's output
- When you scroll, only Claude's content scrolls, status stays fixed
- No pollution of scrollback buffer

**Key methods:**
- `setup()` - Sets up scrolling region and draws initial status
- `set_active()` - Marks wrapper as active
- `set_idle()` - Marks wrapper as idle (starts timer)
- `update_idle_duration()` - Updates the idle duration display
- `clear()` - Clears status line and resets scrolling region

### `inbox_client.py` - File-Based Inbox
- Monitors `./claude-conversations/{agent-id}/` for new `.md` files
- Polls every 2 seconds (configurable) for unread messages
- Moves processed messages to `processed/` subdirectory
- Inbox-agnostic: wrapper only knows "message available: yes/no"

**Key methods:**
- `poll()` - Returns True if unread messages exist
- `mark_as_read()` - Moves oldest message to `processed/` directory
- `_get_unread_messages()` - Lists all `.md` files in inbox

### `config.py` - Configuration
- Loads config from `~/.config/claude-wrapper/config.json`
- Merges file config with command-line arguments
- Creates `Config` object with all settings

**Key methods:**
- `load_config()` - Loads JSON config file
- `Config.from_file_and_args()` - Merges configs

### `session_manager.py` - Session Persistence
- Manages persistent session IDs for each agent
- Stores session data in `~/.config/claude-wrapper/sessions.json`
- Allows agents to resume conversations across restarts
- Supports multiple sessions per agent

**Key methods:**
- `get_current_session_id()` - Gets or creates session ID for agent
- `create_session()` - Creates a new session with optional name
- `list_sessions()` - Lists all sessions for an agent
- `set_current_session()` - Switches to a different session

## Usage

```bash
# Basic usage - creates a new session (status line enabled by default)
./claude-wrapper.py test-agent

# Create a named session
./claude-wrapper.py --session-name "feature-auth" backend-engineer

# Continue the last session
./claude-wrapper.py --continue backend-engineer

# With debug logging to file
./claude-wrapper.py --debug --log-file ./wrapper.log test-agent

# Disable status line
./claude-wrapper.py --no-status-line test-agent

# List all sessions for an agent
./claude-wrapper.py --list-sessions backend-engineer

# With all custom settings
./claude-wrapper.py \
  --inbox-url http://localhost:8000 \
  --poll-interval 2.0 \
  --idle-timeout 3.0 \
  --debug \
  --log-file ./wrapper.log \
  --status-line \
  backend-engineer
```

## Command-Line Options

```
positional arguments:
  agent_id              Unique agent ID (e.g., 'backend-engineer')

options:
  --inbox-url INBOX_URL
                        Inbox API base URL (default: http://localhost:8000)
  --poll-interval POLL_INTERVAL
                        Inbox polling interval in seconds (default: 2.0)
  --idle-timeout IDLE_TIMEOUT
                        Idle timeout in seconds (default: 3.0)
  --debug               Enable debug logging
  --log-file LOG_FILE   Path to log file (default: stderr)
  --status-line         Enable status line at top of terminal (default: enabled)
  --no-status-line      Disable status line
  --continue            Continue the last conversation
  --session-name NAME   Optional name for the new session
  --list-sessions       List all sessions for this agent and exit
```

## Inbox System

The wrapper monitors for new messages and automatically injects them when Claude is idle by executing a custom bash command.

### How It Works:

1. **Command Execution**: Wrapper executes your bash script with agent ID as argument
2. **Detection**: Script checks for messages and returns JSON or exit code
3. **Polling**: Wrapper polls every 2 seconds (configurable) when Claude is idle
4. **Injection**: When message found, wrapper injects the prompt (custom or default)
5. **Message Handling**: Your script is responsible for marking messages as read/processed
6. **Claude's Role**: Claude uses MCP tools (or other methods) to fetch the actual message content

### Usage Example:

```bash
# Terminal 1: Start the wrapper for backend-engineer
./claude-wrapper.py --debug --log-file wrapper.log backend-engineer

# Terminal 2: Send a message to backend-engineer
cat > ./claude-conversations/backend-engineer/task-001.md <<EOF
# Task: Implement User Authentication

Please implement user authentication with:
- Login endpoint
- JWT token generation
- Password hashing with bcrypt
EOF

# The wrapper will automatically:
# 1. Detect the message when Claude is idle
# 2. Inject the prompt character-by-character
# 3. Move task-001.md to processed/
# 4. Claude reads the message and responds
```

### Directory Structure:

```
./claude-conversations/
├── backend-engineer/
│   ├── task-001.md          # Unread message
│   ├── task-002.md          # Another unread message
│   └── processed/
│       └── task-000.md      # Previously processed
└── frontend-engineer/
    ├── ui-update.md         # Unread message
    └── processed/
```

### Message Processing Flow:

```
1. User creates: ./claude-conversations/agent-id/message.md
2. Wrapper detects idle (3 seconds no output)
3. Wrapper polls inbox → finds message.md
4. Wrapper injects: "Read your inbox, you got a message"
5. Wrapper moves: message.md → processed/message.md
6. Claude Code receives prompt and responds
7. Claude uses MCP tools to read from inbox directory
```

### Design Philosophy:

The wrapper is **inbox-agnostic** - it only knows:
- **Question**: "Is there a message?" → Your script returns True/False
- **Action**: "Inject prompt" → Claude handles fetching the actual message

This design allows **complete flexibility** in message detection:
- ✅ File-based (via bash script)
- ✅ HTTP API (via bash script with curl)
- ✅ Database polling (via bash script with psql/mysql)
- ✅ Message queues (via bash script with redis-cli/rabbitmqctl)
- ✅ Any custom logic you can script

### Bash Script Configuration

**Configuration:**
```json
{
  "inbox_detector": {
    "command": "./check-inbox.sh",
    "default_prompt": "Read your inbox, you got a message"
  }
}
```

**Bash Script Contract:**

Your script receives the agent ID as the first argument and can return:

**Option 1: JSON output (with custom prompt)**
```bash
#!/bin/bash
agent_id=$1

if has_messages; then
  echo '{"has_message": true, "prompt": "URGENT: Read inbox now!"}'
else
  echo '{"has_message": false}'
fi
```

**Option 2: Exit code only (uses default prompt)**
```bash
#!/bin/bash
agent_id=$1

if has_messages; then
  exit 0  # Has message (uses default_prompt from config)
else
  exit 1  # No message
fi
```

**Example Scripts:**

See `./examples/` directory for ready-to-use scripts:
- `check-inbox-file.sh` - File-based detection with JSON
- `check-inbox-simple.sh` - Exit code only
- `check-inbox-priority.sh` - Custom prompts based on priority

**HTTP API Example:**
```bash
#!/bin/bash
agent_id=$1
response=$(curl -s http://localhost:8000/api/inbox/$agent_id)

if [ "$(echo $response | jq -r '.has_messages')" = "true" ]; then
  echo '{"has_message": true, "prompt": "Check your inbox"}'
else
  echo '{"has_message": false}'
fi
```

## Session Persistence

The wrapper tracks all sessions for each agent, matching Claude Code's behavior:

**Default behavior**:
- Each run creates a **new session** (fresh conversation)
- Sessions are tracked and can be resumed later with `--continue`

**Session management**:
- **Default**: `./claude-wrapper.py agent-id` → Creates new session
- **Continue**: `./claude-wrapper.py --continue agent-id` → Resumes last session
- **Named session**: `./claude-wrapper.py --session-name "feature-x" agent-id` → Creates named session
- **List sessions**: `./claude-wrapper.py --list-sessions agent-id` → View all sessions

### Session Storage Format

```json
{
  "backend-engineer": {
    "current_session_id": "a1b2c3d4-...",
    "sessions": {
      "a1b2c3d4-...": {
        "created_at": "2025-11-15T10:30:00Z",
        "last_used": "2025-11-15T12:45:00Z",
        "name": "feature-auth"
      }
    }
  }
}
```

### Managing Sessions

```bash
# List all sessions for an agent
./claude-wrapper.py --list-sessions backend-engineer

# Output:
# Sessions for agent 'backend-engineer':
#
#   a1b2c3d4-1234-5678-90ab-cdef12345678 (last used)
#     Name: feature-auth
#     Created: 2025-11-15T10:30:00Z
#     Last used: 2025-11-15T12:45:00Z
#
#   b2c3d4e5-2345-6789-01bc-def123456789
#     Name: (unnamed)
#     Created: 2025-11-14T08:15:00Z
#     Last used: 2025-11-14T18:30:00Z

# Continue the last session
./claude-wrapper.py --continue backend-engineer

# Create a new named session
./claude-wrapper.py --session-name "bugfix-login" backend-engineer
```

## How It Works

### Startup Sequence

1. **Terminal Setup**: Sets terminal to raw mode for transparent character-by-character I/O
2. **PTY Creation**: Creates pseudo-terminal with correct size (minus 1 row if status enabled)
3. **Session Management**:
   - **Default**: Creates new session UUID
   - **With `--continue`**: Loads last session UUID
4. **Status Line Setup**: If enabled, sets up scrolling region:
   - Clears screen
   - Sets scrolling region to lines 2-N
   - Draws status on line 1
   - Positions cursor at line 2
5. **Signal Handler**: Registers SIGWINCH handler for terminal resizes
6. **Process Start**: Spawns Claude Code in the PTY:
   - New session: `claude code --session-id {uuid}`
   - Continue session: `claude code --resume {uuid}`
7. **I/O Loop**: Runs main loop

### Main I/O Loop

The main loop uses `select()` to monitor:
- **stdin** (user input → Claude Code)
- **PTY master** (Claude Code output → user)

For each iteration:
1. Check if Claude Code has exited
2. If PTY has data: write to stdout, update idle detector
3. If stdin has data: write to PTY, update idle detector
4. Check for idle timeout (3 seconds no output)
5. If idle: poll inbox for new messages
6. If message found:
   - Inject prompt: `"Read your inbox, you got a message"`
   - Send Enter key (ASCII 13 / `\x0d`)
   - Mark message as read (move to `processed/`)
7. Update status line display

### Message Injection Details

The wrapper injects messages by writing directly to the PTY master file descriptor:

```python
# Write the message
os.write(master_fd, message.encode())

# Small delay (50ms) to let message be processed
time.sleep(0.05)

# Send Enter key (carriage return in raw terminal mode)
os.write(master_fd, b'\x0d')  # ASCII 13
```

**Key insight:** The critical part is sending `\x0d` (ASCII 13) as the Enter key, not `\n` (newline), because the terminal is in raw mode where Enter = carriage return.

### Status Line Layout

```
┌─────────────────────────────────────┐
│ Mode: Idle (5s)                     │ ← Line 1 (fixed, outside scroll region)
├─────────────────────────────────────┤
│                                     │
│ Claude Code output                  │ ← Lines 2-N (scrolling region)
│ scrolls here independently          │
│                                     │
│ When you scroll up, only this       │
│ area scrolls. Line 1 stays fixed.   │
│                                     │
└─────────────────────────────────────┘
```

### Terminal Resize Handling

When terminal is resized (SIGWINCH):
1. Update PTY size to match terminal (minus 1 row if status enabled)
2. Forward SIGWINCH to Claude Code process
3. Re-setup status line with new dimensions

## Configuration

The wrapper loads configuration from multiple sources (in order of precedence):

1. **`./.claude-wrapper/settings.local.json`** - Project-local, machine-specific (gitignored)
2. **`./.claude-wrapper/settings.json`** - Project-shared, committed to git
3. **`~/.config/claude-wrapper/config.json`** - User-global (legacy support)

### Project-Local Configuration (Recommended)

Similar to Claude Code's `.claude/` directory, the wrapper uses `.claude-wrapper/` for project-specific settings:

```bash
your-project/
├── .claude-wrapper/
│   ├── settings.json          # Committed - team-shared config
│   ├── settings.local.json    # Gitignored - your machine only
│   ├── sessions.json          # Auto-generated session data
│   └── .gitignore             # Ignores settings.local.json
├── claude-conversations/      # Inbox directory
└── ...
```

**Example `.claude-wrapper/settings.json`** (committed):
```json
{
  "inbox_detector": {
    "command": "./scripts/check-inbox.sh",
    "default_prompt": "Read your inbox, you got a message"
  },
  "poll_interval": 2.0,
  "idle_timeout": 3.0,
  "status_line": true
}
```

**Example `.claude-wrapper/settings.local.json`** (gitignored):
```json
{
  "debug": true,
  "log_file": "./wrapper.log",
  "inbox_detector": {
    "command": "/Users/you/custom-check-inbox.sh"
  }
}
```

### Legacy Global Configuration

For backward compatibility, global config is still supported at `~/.config/claude-wrapper/config.json`.

### Command-Line Overrides

Command-line arguments always take highest precedence and override any configuration file.

## Development

### Adding HTTP Polling

To add real inbox polling, edit `inbox_client.py` and uncomment the HTTP request code:

```python
import requests

def poll(self) -> Optional[str]:
    current_time = time.time()
    if current_time - self.last_poll_time < self.poll_interval:
        return None

    self.last_poll_time = current_time

    try:
        response = requests.get(
            f"{self.inbox_url}/api/inbox/{self.agent_id}",
            timeout=5
        )
        if response.status_code == 200:
            data = response.json()
            if data.get("messages"):
                return data["messages"][0]["message"]
    except Exception as e:
        # Log but don't crash
        pass

    return None
```

### Testing Individual Modules

Each module is independent and can be tested separately:

```python
# Test idle detection
from claude_wrapper.idle_detector import IdleDetector
detector = IdleDetector(idle_timeout=3.0)
detector.on_output(b"some output")
# ... wait 3 seconds ...
assert detector.check_idle() == True

# Test config loading
from claude_wrapper.config import Config
config = Config.from_file_and_args(agent_id="test")
assert config.agent_id == "test"
```

## Technical Details

### PTY (Pseudo-Terminal)

We use a PTY to make Claude Code think it's running in a real terminal. This preserves:
- ANSI escape codes and colors
- Interactive prompts
- Cursor positioning
- Terminal size awareness
- Signal handling

### Raw Mode

The terminal is set to raw mode to:
- Disable line buffering
- Disable echo
- Pass all characters directly to Claude
- Allow transparent proxying

### Scrolling Regions

ANSI escape sequence `\x1b[2;<rows>r` sets a scrolling region. Content in this region scrolls normally, while content outside (line 1) stays fixed. This is the same technique used by tmux and screen.

## Troubleshooting

### Status line not visible
- Make sure you're not using `--no-status-line`
- Try resizing terminal by 1 row
- Check debug logs: `--debug --log-file wrapper.log`

### Debug output appearing in terminal
- Make sure you're using `--log-file` to redirect debug output
- Without `--log-file`, debug goes to stderr

### Claude not detecting terminal resize
- Check that SIGWINCH handler is working (see debug logs)
- PTY should forward the signal automatically

## Next Steps

- [ ] Implement real HTTP polling in `inbox_client.py`
- [ ] Add message acknowledgment after successful injection
- [ ] Add retry logic for failed message injections
- [ ] Add status line customization (colors, format)
- [ ] Create unit tests for each module
- [ ] Add integration tests for end-to-end flow
- [ ] Add performance metrics (latency, throughput)
