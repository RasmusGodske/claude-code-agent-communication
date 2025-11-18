"""
Inbox client module.

Handles polling the inbox for pending messages by executing a custom bash command.
Supports JSON output from bash scripts for custom prompts.
"""

import json
import subprocess
import time
from typing import Optional, Tuple


class InboxClient:
    """
    Client for polling the inbox for messages.

    Executes a bash script that returns JSON indicating if messages are available.
    """

    def __init__(
        self,
        agent_id: str,
        inbox_url: str,
        poll_interval: float = 2.0,
        detector_config: Optional[dict] = None
    ):
        """
        Initialize the inbox client.

        Args:
            agent_id: This agent's unique identifier
            inbox_url: Base URL for the inbox API (unused, kept for compatibility)
            poll_interval: Minimum time (seconds) between polls
            detector_config: Configuration for inbox detection
                {
                    "command": "./check-inbox.sh",
                    "default_prompt": "Read your inbox, you got a message"
                }
        """
        self.agent_id = agent_id
        self.inbox_url = inbox_url
        self.poll_interval = poll_interval
        self.last_poll_time = 0.0

        # Detector configuration
        self.detector_config = detector_config or {
            "command": "./check-inbox.sh",
            "default_prompt": "Read your inbox, you got a message"
        }

    def poll(self) -> Tuple[bool, Optional[str]]:
        """
        Poll the inbox for pending messages by executing the configured command.

        Respects the poll interval (won't poll if called too frequently).

        Returns:
            Tuple of (has_message: bool, prompt: Optional[str])
            - has_message: True if there are unread messages
            - prompt: Custom prompt from command, or None to use default
        """
        current_time = time.time()

        # Rate limiting: only poll if enough time has passed
        if current_time - self.last_poll_time < self.poll_interval:
            return (False, None)

        self.last_poll_time = current_time

        return self._execute_command()

    def _execute_command(self) -> Tuple[bool, Optional[str]]:
        """
        Execute the configured bash command to check for messages.

        Expected JSON format:
        {
            "has_message": true,
            "prompt": "Read your inbox, you got a message"
        }

        Or simple exit code: 0 = has message, non-zero = no message

        Returns:
            Tuple of (has_message, prompt)
        """
        command = self.detector_config.get("command")
        if not command:
            print("Warning: No command specified in inbox_detector configuration")
            return (False, None)

        try:
            # Execute command with agent_id as argument
            result = subprocess.run(
                [command, self.agent_id],
                capture_output=True,
                text=True,
                timeout=5
            )

            # Try to parse JSON output
            if result.stdout.strip():
                try:
                    data = json.loads(result.stdout)
                    has_message = data.get("has_message", False)
                    prompt = data.get("prompt")  # None if not specified
                    return (has_message, prompt)
                except json.JSONDecodeError:
                    pass

            # Fall back to exit code
            has_message = result.returncode == 0
            return (has_message, None)

        except subprocess.TimeoutExpired:
            print(f"Warning: inbox detector command timed out: {command}")
            return (False, None)
        except Exception as e:
            print(f"Warning: Error executing inbox detector command: {e}")
            return (False, None)

    def mark_as_read(self) -> bool:
        """
        Mark message as read - this is a no-op for command-based detection.

        The command script should handle marking messages as read/processed.

        Returns:
            Always returns True for compatibility
        """
        return True
