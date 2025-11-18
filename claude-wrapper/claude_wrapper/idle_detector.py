"""
Idle detection module.

Determines when Claude Code is idle (waiting for user input) by tracking
output activity and detecting timeouts.
"""

import time


class IdleDetector:
    """
    Detects when Claude Code is idle based on output activity.

    Uses timeout-based detection: if there's no output for `idle_timeout`
    seconds, Claude is considered idle.
    """

    def __init__(self, idle_timeout: float = 3.0):
        """
        Initialize the idle detector.

        Args:
            idle_timeout: How long to wait (in seconds) before considering idle
        """
        self.idle_timeout = idle_timeout
        self.last_output_time = time.time()
        self.is_idle = False
        self.output_buffer = ""

    def on_output(self, data: bytes) -> bool:
        """
        Called when output is received from Claude Code.

        Updates internal state and returns whether Claude became active
        (was idle, but now has output).

        Args:
            data: Raw output data from Claude Code

        Returns:
            True if state changed from idle to active
        """
        # Update timestamp
        self.last_output_time = time.time()

        # Update buffer (for potential future pattern matching)
        try:
            text = data.decode("utf-8", errors="ignore")
            self.output_buffer += text

            # Keep only last 500 characters to avoid memory growth
            if len(self.output_buffer) > 500:
                self.output_buffer = self.output_buffer[-500:]
        except Exception:
            pass

        # Any output means we're active
        was_idle = self.is_idle
        self.is_idle = False

        return was_idle  # True if we transitioned from idle to active

    def on_input(self) -> bool:
        """
        Called when user input is received.

        Updates internal state and returns whether Claude became active.

        Returns:
            True if state changed from idle to active
        """
        self.last_output_time = time.time()
        was_idle = self.is_idle
        self.is_idle = False
        return was_idle

    def check_idle(self) -> bool:
        """
        Check if Claude Code has been idle for too long.

        Should be called periodically from the main loop.

        Returns:
            True if state changed from active to idle
        """
        if self.is_idle:
            # Already idle, no state change
            return False

        elapsed = time.time() - self.last_output_time
        if elapsed > self.idle_timeout:
            self.is_idle = True
            return True  # State changed to idle

        return False

    def get_idle_duration(self) -> float:
        """
        Get how long Claude Code has been idle.

        Returns:
            Duration in seconds since last output
        """
        return time.time() - self.last_output_time
