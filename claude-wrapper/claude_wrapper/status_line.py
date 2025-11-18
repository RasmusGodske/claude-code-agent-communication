"""
Status line module.

Manages displaying a status line above Claude Code's output using scrolling regions.

The status line is in a fixed area at the top (line 1), while Claude Code's output
scrolls independently in lines 2-N. This creates a proper "nested window" effect.
"""

import sys
import time


class StatusLine:
    """
    Manages a status line displayed at the top of the terminal using scrolling regions.

    Uses ANSI escape codes to:
    - Reserve line 1 for the status bar
    - Set a scrolling region for lines 2-N (Claude's content)
    - Claude scrolls independently, status bar stays fixed
    """

    def __init__(self, enabled: bool = True, logger=None, redraw_interval: float = 1.0):
        """
        Initialize status line.

        Args:
            enabled: Whether to show status line
            logger: Logger instance for debug output (optional)
            redraw_interval: Minimum time between redraws (seconds)
        """
        self.enabled = enabled
        self.logger = logger
        self.redraw_interval = redraw_interval
        self.last_status = ""
        self.last_redraw_time = 0.0
        self.state = "ACTIVE"
        self.idle_start_time = None
        self.terminal_rows = 24  # Will be updated by setup()

    def setup(self, rows: int, cols: int):
        """
        Set up the scrolling region for the status line.

        This reserves line 1 for the status bar and sets lines 2-rows as
        the scrolling region for Claude Code's output.

        Args:
            rows: Total number of rows in terminal
            cols: Total number of columns in terminal
        """
        if not self.enabled:
            return

        self.terminal_rows = rows
        self._debug_log(f"setup() called with rows={rows}, cols={cols}")

        # ANSI escape sequences:
        # \x1b[?1049h       - Use alternative screen buffer (optional, for clean state)
        # \x1b[2J           - Clear entire screen
        # \x1b[H            - Move cursor to home (1,1)
        # \x1b[2;<rows>r    - Set scrolling region to lines 2-rows
        # \x1b[1;1H         - Move to line 1 to draw status
        # (then draw status)
        # \x1b[2;1H         - Move cursor to line 2 (start of Claude's area)

        # Step 1: Clear screen and set up scrolling region
        setup_sequence = (
            "\x1b[2J"              # Clear entire screen
            "\x1b[H"               # Move cursor to home (1,1)
            f"\x1b[2;{rows}r"      # Set scrolling region (lines 2 to rows)
        )

        sys.stdout.write(setup_sequence)
        sys.stdout.flush()
        self._debug_log("Scrolling region set up")

        # Step 2: Draw initial status on line 1
        self._redraw(force=True)

        # Step 3: Move cursor to line 2 (Claude's area) and ensure it's visible
        position_sequence = (
            "\x1b[2;1H"            # Move cursor to line 2, col 1
        )
        sys.stdout.write(position_sequence)
        sys.stdout.flush()
        self._debug_log("Cursor positioned at line 2")

    def _debug_log(self, message: str):
        """Log debug message using the provided logger."""
        if self.logger:
            self.logger.log(f"[status_line] {message}")

    def set_active(self, force: bool = False):
        """
        Mark wrapper as active (Claude is producing output or user is typing).

        Args:
            force: Force immediate redraw (bypass rate limiting)
        """
        self._debug_log("set_active() called")
        self.state = "ACTIVE"
        self.idle_start_time = None
        self._redraw(force=force)

    def set_idle(self, force: bool = False):
        """
        Mark wrapper as idle (Claude is waiting for input).

        Args:
            force: Force immediate redraw (bypass rate limiting)
        """
        self._debug_log("set_idle() called")
        if self.state != "IDLE":
            self.idle_start_time = time.time()
        self.state = "IDLE"
        self._redraw(force=force)

    def update_idle_duration(self):
        """Update the idle duration display (should be called periodically when idle)."""
        if self.state == "IDLE":
            self._redraw()

    def redraw(self):
        """Force redraw the status line (e.g., after terminal output)."""
        self._redraw(force=True)

    def _get_idle_duration(self) -> str:
        """Get formatted idle duration string."""
        if self.idle_start_time is None:
            return "0s"

        elapsed = time.time() - self.idle_start_time
        if elapsed < 60:
            return f"{int(elapsed)}s"
        else:
            minutes = int(elapsed / 60)
            seconds = int(elapsed % 60)
            return f"{minutes}m{seconds}s"

    def _redraw(self, force: bool = False):
        """
        Redraw the status line on line 1 (outside the scrolling region).

        Args:
            force: Force redraw even if status hasn't changed
        """
        if not self.enabled:
            return

        # Rate limiting: don't redraw too frequently
        current_time = time.time()
        time_since_last = current_time - self.last_redraw_time
        if not force and time_since_last < self.redraw_interval:
            return

        # Build status text
        if self.state == "IDLE":
            duration = self._get_idle_duration()
            status = f" Mode: Idle ({duration})"
        else:
            status = f" Mode: Active"

        # Only redraw if changed (unless forced)
        if not force and status == self.last_status:
            return

        self._debug_log(f"_redraw() drawing: {status}")
        self.last_status = status
        self.last_redraw_time = current_time

        # Get terminal width for padding
        try:
            import shutil
            width = shutil.get_terminal_size().columns
        except Exception:
            width = 80

        # Pad status to full width
        padded_status = status.ljust(width)

        # ANSI escape codes:
        # \x1b[s     - Save cursor position
        # \x1b[1;1H  - Move cursor to line 1, col 1 (status bar line, outside scroll region)
        # \x1b[7m    - Reverse video (inverted colors)
        # <text>     - Status text
        # \x1b[27m   - Normal video
        # \x1b[u     - Restore cursor position (back to scrolling region)

        status_line = (
            "\x1b[s"              # Save cursor
            "\x1b[1;1H"           # Move to line 1 (status bar)
            "\x1b[7m"             # Reverse video
            f"{padded_status}"    # Status text
            "\x1b[27m"            # Normal video
            "\x1b[u"              # Restore cursor
        )

        sys.stdout.write(status_line)
        sys.stdout.flush()

    def clear(self):
        """Clear the status line and reset scrolling region to full screen."""
        if not self.enabled:
            return

        self._debug_log("clear() called - resetting scrolling region")

        # ANSI escape sequences:
        # \x1b[1;1H  - Move to line 1
        # \x1b[K     - Clear line 1
        # \x1b[r     - Reset scrolling region to full screen
        # \x1b[2J    - Clear screen
        # \x1b[1;1H  - Move cursor to top-left

        clear_sequence = (
            "\x1b[1;1H"    # Move to line 1
            "\x1b[K"       # Clear line 1
            "\x1b[r"       # Reset scrolling region to full screen
        )

        sys.stdout.write(clear_sequence)
        sys.stdout.flush()
