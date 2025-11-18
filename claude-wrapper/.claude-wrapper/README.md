# Claude Wrapper Configuration

This directory contains project-specific configuration for the Claude Code wrapper.

## Configuration Files

### `settings.json` (Committed to Git)
Project-shared settings that should be the same for all developers.

Example:
```json
{
  "inbox_detector": {
    "command": "./examples/check-inbox-file.sh",
    "default_prompt": "Read your inbox, you got a message"
  },
  "poll_interval": 2.0,
  "idle_timeout": 3.0,
  "status_line": true
}
```

### `settings.local.json` (Gitignored)
Machine-specific overrides. Takes precedence over `settings.json`.

Use this for:
- Custom inbox detector paths on your machine
- Local debugging settings
- Machine-specific poll intervals

Example:
```json
{
  "debug": true,
  "log_file": "./wrapper.log",
  "inbox_detector": {
    "command": "/Users/you/custom-check-inbox.sh",
    "default_prompt": "Read your inbox"
  }
}
```

### `sessions.json` (Auto-generated)
Stores session IDs for each agent. Can be committed to share sessions across team, or gitignored for per-developer sessions.

## Configuration Priority

When the wrapper starts, it loads configuration in this order (first found wins):

1. `./.claude-wrapper/settings.local.json` (highest priority)
2. `./.claude-wrapper/settings.json`
3. `~/.config/claude-wrapper/config.json` (legacy, lowest priority)

## Inbox Detector Configuration

The wrapper uses a bash command to detect new messages. You provide the script, giving you complete control over message detection logic.

**Configuration:**
```json
{
  "inbox_detector": {
    "command": "./scripts/check-inbox.sh",
    "default_prompt": "Read your inbox, you got a message"
  }
}
```

See `../examples/` for ready-to-use scripts.

## Example Configurations

### File-Based Detection
```json
{
  "inbox_detector": {
    "command": "./scripts/check-inbox-file.sh",
    "default_prompt": "Read your inbox"
  }
}
```

### HTTP API Integration
```json
{
  "inbox_detector": {
    "command": "./scripts/poll-api.sh",
    "default_prompt": "New task available"
  }
}
```

## Best Practices

1. **Commit `settings.json`** - Share team-wide configuration
2. **Gitignore `settings.local.json`** - Keep machine-specific settings private
3. **Use relative paths** - Make scripts portable across machines
4. **Document custom commands** - Add README if using custom inbox detectors
