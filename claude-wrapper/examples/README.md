# Inbox Detector Examples

This directory contains example bash scripts for customizing how the wrapper detects new messages.

## Available Scripts

### `check-inbox-file.sh` - File-based with JSON

Returns JSON with `has_message` and custom `prompt`. This is functionally equivalent to the built-in file-based detector but demonstrates the JSON format.

**Usage:**
```json
{
  "inbox_detector": {
    "command": "./examples/check-inbox-file.sh",
    "default_prompt": "Read your inbox, you got a message"
  }
}
```

### `check-inbox-simple.sh` - Exit Code Only

Uses exit codes only (0 = has message, 1 = no message). Wrapper will use the `default_prompt` from config.

**Usage:**
```json
{
  "inbox_detector": {
    "command": "./examples/check-inbox-simple.sh",
    "default_prompt": "Read your inbox, you got a message"
  }
}
```

### `check-inbox-priority.sh` - Priority-based Prompts

Checks for "urgent-" prefixed files and returns different prompts based on priority.

**Usage:**
```json
{
  "inbox_detector": {
    "command": "./examples/check-inbox-priority.sh"
  }
}
```

**Message files:**
- `urgent-task.md` → Injects: "URGENT: Read your inbox immediately!"
- `task.md` → Injects: "Read your inbox, you got a message"

## Creating Your Own Script

### Bash Script Contract

**Input:**
- First argument: `agent_id` (string)

**Output (Option 1 - JSON):**
```json
{
  "has_message": true,
  "prompt": "Custom prompt here"
}
```

**Output (Option 2 - Exit Code):**
- Exit 0: Has message (uses `default_prompt` from config)
- Exit non-zero: No message

### Example: HTTP API Integration

```bash
#!/bin/bash
agent_id=$1

# Poll your API
response=$(curl -s "http://your-api.com/inbox/$agent_id")

# Parse response
if [ "$(echo $response | jq -r '.has_messages')" = "true" ]; then
  # Extract custom prompt from API if available
  prompt=$(echo $response | jq -r '.prompt // "Check your inbox"')
  echo "{\"has_message\": true, \"prompt\": \"$prompt\"}"
  exit 0
else
  echo '{"has_message": false}'
  exit 1
fi
```

### Example: Database Check

```bash
#!/bin/bash
agent_id=$1

# Check PostgreSQL for unread messages
count=$(psql -h localhost -U user -d mydb -tAc \
  "SELECT COUNT(*) FROM messages WHERE agent_id='$agent_id' AND read=false")

if [ "$count" -gt 0 ]; then
  echo '{"has_message": true, "prompt": "You have '$count' unread messages"}'
  exit 0
else
  echo '{"has_message": false}'
  exit 1
fi
```

### Example: Redis Queue

```bash
#!/bin/bash
agent_id=$1

# Check Redis queue length
count=$(redis-cli LLEN "inbox:$agent_id")

if [ "$count" -gt 0 ]; then
  echo '{"has_message": true, "prompt": "Read your inbox, '$count' messages waiting"}'
  exit 0
else
  echo '{"has_message": false}'
  exit 1
fi
```

## Testing Your Script

Test your script manually:

```bash
# Should return JSON or exit 0/1
./your-script.sh test-agent

# Check exit code
echo $?

# Parse JSON output
./your-script.sh test-agent | jq .
```

## Configuration

Place your config in `.claude-wrapper/settings.json`:

```json
{
  "inbox_detector": {
    "command": "/absolute/path/to/your/script.sh",
    "default_prompt": "Read your inbox, you got a message"
  },
  "poll_interval": 2.0,
  "idle_timeout": 3.0
}
```

Or use relative paths from the wrapper's working directory.
