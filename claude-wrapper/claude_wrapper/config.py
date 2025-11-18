"""
Configuration module for claude-wrapper.

Handles loading configuration from:
- ~/.config/claude-wrapper/config.json (optional)
- Command-line arguments (takes precedence)
"""

import json
import sys
from pathlib import Path
from typing import Optional


def load_config() -> dict:
    """
    Load configuration from multiple sources (in order of precedence):
    1. ./.claude-wrapper/settings.local.json (project-local, gitignored)
    2. ./.claude-wrapper/settings.json (project-shared, committed)
    3. ~/.config/claude-wrapper/config.json (user-global, legacy)

    Returns:
        Dictionary with configuration values, or empty dict if no config found
    """
    # Priority 1: Project-local settings (gitignored)
    local_config = Path.cwd() / ".claude-wrapper" / "settings.local.json"
    if local_config.exists():
        try:
            with open(local_config) as f:
                return json.load(f)
        except Exception as e:
            print(
                f"Warning: Could not load config from {local_config}: {e}",
                file=sys.stderr,
            )

    # Priority 2: Project-shared settings (committed to git)
    project_config = Path.cwd() / ".claude-wrapper" / "settings.json"
    if project_config.exists():
        try:
            with open(project_config) as f:
                return json.load(f)
        except Exception as e:
            print(
                f"Warning: Could not load config from {project_config}: {e}",
                file=sys.stderr,
            )

    # Priority 3: User-global config (legacy support)
    global_config = Path.home() / ".config" / "claude-wrapper" / "config.json"
    if global_config.exists():
        try:
            with open(global_config) as f:
                return json.load(f)
        except Exception as e:
            print(
                f"Warning: Could not load config from {global_config}: {e}",
                file=sys.stderr,
            )

    return {}


class Config:
    """Configuration container for claude-wrapper."""

    def __init__(
        self,
        agent_id: str,
        inbox_url: str = "http://localhost:8000",
        poll_interval: float = 2.0,
        idle_timeout: float = 3.0,
        debug: bool = False,
        log_file: Optional[str] = None,
        status_line: bool = True,
        inbox_detector: Optional[dict] = None,
    ):
        """
        Initialize configuration.

        Args:
            agent_id: Unique identifier for this agent (e.g., "backend-engineer")
            inbox_url: Base URL for the inbox API
            poll_interval: How often to poll for messages (seconds)
            idle_timeout: How long to wait before considering Claude idle (seconds)
            debug: Enable debug logging
            log_file: Path to log file (if None, logs to stderr)
            status_line: Enable status line at top of terminal
            inbox_detector: Inbox detector configuration (type, command, default_prompt)
        """
        self.agent_id = agent_id
        self.inbox_url = inbox_url
        self.poll_interval = poll_interval
        self.idle_timeout = idle_timeout
        self.debug = debug
        self.log_file = log_file
        self.status_line = status_line
        self.inbox_detector = inbox_detector or {
            "command": "./check-inbox.sh",
            "default_prompt": "Read your inbox, you got a message"
        }

    @classmethod
    def from_file_and_args(
        cls,
        agent_id: str,
        inbox_url: Optional[str] = None,
        poll_interval: Optional[float] = None,
        idle_timeout: Optional[float] = None,
        debug: bool = False,
        log_file: Optional[str] = None,
        status_line: Optional[bool] = None,
    ) -> "Config":
        """
        Create config by merging file config with command-line arguments.

        Command-line arguments take precedence over file config.

        Args:
            agent_id: Agent ID (required)
            inbox_url: Override inbox URL
            poll_interval: Override poll interval
            idle_timeout: Override idle timeout
            debug: Enable debug logging
            log_file: Override log file path
            status_line: Enable status line

        Returns:
            Config instance with merged settings
        """
        file_config = load_config()

        return cls(
            agent_id=agent_id,
            inbox_url=inbox_url or file_config.get("inbox_url", "http://localhost:8000"),
            poll_interval=poll_interval or file_config.get("poll_interval", 2.0),
            idle_timeout=idle_timeout or file_config.get("idle_timeout", 3.0),
            debug=debug,
            log_file=log_file or file_config.get("log_file"),
            status_line=status_line if status_line is not None else file_config.get("status_line", True),
            inbox_detector=file_config.get("inbox_detector"),
        )
