"""
CLI and main orchestration module.

This is the "brain" of claude-wrapper. It coordinates:
- Terminal/PTY management (TerminalManager)
- Idle detection (IdleDetector)
- Inbox polling (InboxClient)
- Main I/O loop (select, read/write)
"""

import argparse
import os
import select
import signal
import sys
import time
from typing import Optional

from .config import Config
from .idle_detector import IdleDetector
from .inbox_client import InboxClient
from .session_manager import SessionManager
from .status_line import StatusLine
from .terminal import TerminalManager


class Logger:
    """Simple logger that writes to file or stderr."""

    def __init__(self, debug: bool = False, log_file: Optional[str] = None):
        """
        Initialize logger.

        Args:
            debug: Enable debug logging
            log_file: Path to log file (if None, logs to stderr)
        """
        self.debug = debug
        self.log_file_handle = None

        if log_file:
            try:
                self.log_file_handle = open(log_file, "a", buffering=1)
            except Exception as e:
                sys.stderr.write(f"Error opening log file {log_file}: {e}\n")

    def log(self, message: str):
        """Log a message if debug mode is enabled."""
        if not self.debug:
            return

        timestamp = time.strftime("%Y-%m-%d %H:%M:%S")
        log_message = f"[{timestamp}] [claude-wrapper] {message}\n"

        if self.log_file_handle:
            self.log_file_handle.write(log_message)
        else:
            sys.stderr.write(log_message)
            sys.stderr.flush()

    def close(self):
        """Close log file if open."""
        if self.log_file_handle:
            try:
                self.log("Closing log file")
                self.log_file_handle.close()
            except Exception:
                pass


class ClaudeWrapper:
    """
    Main wrapper orchestrator.

    Coordinates terminal management, idle detection, and inbox polling.
    """

    def __init__(self, config: Config, is_new_session: bool = False, session_id: Optional[str] = None):
        """
        Initialize the wrapper.

        Args:
            config: Configuration object
            is_new_session: Whether this is a new session (vs resuming existing)
            session_id: The session ID to use (if None, will be looked up)
        """
        self.config = config
        self.is_new_session = is_new_session
        self.session_id = session_id
        self.logger = Logger(debug=config.debug, log_file=config.log_file)
        self.session_manager = SessionManager()
        self.status_line = StatusLine(enabled=config.status_line, logger=self.logger)
        self.terminal = TerminalManager(reserve_top_line=config.status_line)
        self.idle_detector = IdleDetector(idle_timeout=config.idle_timeout)
        self.inbox_client = InboxClient(
            agent_id=config.agent_id,
            inbox_url=config.inbox_url,
            poll_interval=config.poll_interval,
            detector_config=config.inbox_detector,
        )

    def run(self) -> int:
        """
        Main entry point. Starts Claude Code and runs the I/O loop.

        Returns:
            Exit code (0 for success, non-zero for error)
        """
        self.logger.log(f"Starting claude-wrapper for agent: {self.config.agent_id}")

        try:
            # Set up terminal in raw mode
            self.terminal.setup_raw_mode()
            self.logger.log("Terminal set to raw mode")

            # Create PTY
            master_fd, slave_fd = self.terminal.create_pty()
            self.logger.log(f"PTY created: master={master_fd}, slave={slave_fd}")

            # Set up status line scrolling region BEFORE spawning Claude
            # This ensures the terminal display is correct from the start
            if self.config.status_line:
                rows, cols = self.terminal.get_terminal_size()
                self.logger.log(f"Setting up status line with terminal size: {rows}x{cols}")
                self.status_line.setup(rows, cols)
            else:
                self.logger.log("Status line disabled")

            # Set up signal handler for terminal resize
            def handle_sigwinch(signum, frame):
                """Handle terminal resize events."""
                # Update PTY size to match terminal
                self.terminal.update_pty_size()
                # Forward SIGWINCH to Claude Code so it knows to redraw
                self.terminal.send_signal(signal.SIGWINCH)
                # Re-setup status line with new size
                if self.config.status_line:
                    rows, cols = self.terminal.get_terminal_size()
                    self.status_line.setup(rows, cols)
                self.logger.log("Terminal resized, updated PTY size and notified Claude Code")

            signal.signal(signal.SIGWINCH, handle_sigwinch)

            # Use the session ID passed to __init__
            session_id = self.session_id
            self.logger.log(f"Using session ID: {session_id} (new_session={self.is_new_session})")

            # Spawn Claude Code process with session ID
            process = self.terminal.spawn_claude(
                slave_fd,
                session_id=session_id,
                is_new_session=self.is_new_session
            )
            self.logger.log(f"Claude Code started with PID {process.pid}")

            # Run main I/O loop
            return self._io_loop(master_fd)

        except KeyboardInterrupt:
            self.logger.log("Received Ctrl+C, exiting...")
            return 130

        except Exception as e:
            self.logger.log(f"Error in main loop: {e}")
            import traceback
            traceback.print_exc()
            return 1

        finally:
            self.status_line.clear()
            self.terminal.cleanup()
            self.logger.close()

    def _io_loop(self, master_fd: int) -> int:
        """
        Main I/O loop. Handles:
        - Proxying stdin/stdout between user and Claude Code
        - Detecting idle state
        - Polling inbox and injecting messages

        Args:
            master_fd: Master file descriptor for PTY

        Returns:
            Exit code from Claude Code process
        """
        while True:
            # Check if Claude Code has exited
            exit_code = self.terminal.get_exit_code()
            if exit_code is not None:
                self.logger.log(f"Claude Code exited with code {exit_code}")
                return exit_code

            # Use select() to monitor both stdin and PTY master
            # Timeout of 0.1s allows us to check idle state periodically
            readable, _, _ = select.select([sys.stdin, master_fd], [], [], 0.1)

            # Handle PTY output (Claude Code -> user)
            if master_fd in readable:
                try:
                    data = os.read(master_fd, 1024)
                    if data:
                        # Write to stdout
                        os.write(sys.stdout.fileno(), data)
                        sys.stdout.flush()

                        # Update idle detector
                        became_active = self.idle_detector.on_output(data)
                        if became_active:
                            self.logger.log("State changed: ACTIVE (output received)")
                            self.status_line.set_active(force=True)  # Force immediate update on state change

                except OSError as e:
                    self.logger.log(f"PTY read error: {e}")
                    break

            # Handle stdin (user -> Claude Code)
            if sys.stdin in readable:
                try:
                    data = os.read(sys.stdin.fileno(), 1024)
                    if data:
                        os.write(master_fd, data)

                        # Update idle detector
                        became_active = self.idle_detector.on_input()
                        if became_active:
                            self.logger.log("State changed: ACTIVE (user input)")
                            self.status_line.set_active(force=True)  # Force immediate update on state change

                except OSError as e:
                    self.logger.log(f"Stdin read error: {e}")
                    break

            # Check for idle timeout
            became_idle = self.idle_detector.check_idle()
            if became_idle:
                idle_duration = self.idle_detector.get_idle_duration()
                self.logger.log(f"State changed: IDLE (timeout after {idle_duration:.1f}s)")
                self.status_line.set_idle(force=True)  # Force immediate update on state change

            # Update idle duration display periodically
            if self.idle_detector.is_idle:
                self.status_line.update_idle_duration()

            # Poll inbox if idle
            if self.idle_detector.is_idle:
                has_message, custom_prompt = self.inbox_client.poll()
                if has_message:
                    self.logger.log(f"Message detected in inbox, injecting prompt...")
                    try:
                        # Use custom prompt from detector or fall back to default
                        if custom_prompt:
                            prompt = custom_prompt
                        else:
                            prompt = self.config.inbox_detector.get(
                                "default_prompt",
                                "Read your inbox, you got a message"
                            )

                        self.terminal.inject_message(prompt)
                        self.logger.log(f"Injected prompt: {prompt}")

                        # Mark message as read (moves to processed/)
                        if self.inbox_client.mark_as_read():
                            self.logger.log("Marked message as read")
                        else:
                            self.logger.log("Warning: Could not mark message as read")
                    except Exception as e:
                        self.logger.log(f"Error injecting message: {e}")

        return 0


def main():
    """CLI entry point."""
    # Parse command-line arguments
    parser = argparse.ArgumentParser(
        description="Claude Code multi-agent wrapper with message injection"
    )
    parser.add_argument("agent_id", help="Unique agent ID (e.g., 'backend-engineer')")
    parser.add_argument(
        "--inbox-url",
        help="Inbox API base URL (default: from config or http://localhost:8000)",
    )
    parser.add_argument(
        "--poll-interval",
        type=float,
        help="Inbox polling interval in seconds (default: from config or 2.0)",
    )
    parser.add_argument(
        "--idle-timeout",
        type=float,
        help="Idle timeout in seconds (default: from config or 3.0)",
    )
    parser.add_argument("--debug", action="store_true", help="Enable debug logging")
    parser.add_argument(
        "--log-file",
        help="Path to log file (default: stderr)",
    )
    parser.add_argument(
        "--status-line",
        action="store_true",
        dest="status_line",
        default=None,
        help="Enable status line at top of terminal (default: enabled)",
    )
    parser.add_argument(
        "--no-status-line",
        action="store_false",
        dest="status_line",
        help="Disable status line",
    )
    parser.add_argument(
        "--continue",
        action="store_true",
        dest="continue_session",
        help="Continue the last conversation",
    )
    parser.add_argument(
        "--session-name",
        help="Optional name for the new session",
    )
    parser.add_argument(
        "--list-sessions",
        action="store_true",
        help="List all sessions for this agent and exit",
    )

    args = parser.parse_args()

    # Handle --list-sessions
    if args.list_sessions:
        session_manager = SessionManager()
        sessions = session_manager.list_sessions(args.agent_id)

        if not sessions:
            print(f"No sessions found for agent '{args.agent_id}'")
            sys.exit(0)

        agent_data = session_manager._data.get(args.agent_id, {})
        current_session_id = agent_data.get("current_session_id")

        print(f"Sessions for agent '{args.agent_id}':\n")
        for session_id, metadata in sessions.items():
            current_marker = " (last used)" if session_id == current_session_id else ""
            name = metadata.get("name") or "(unnamed)"
            created = metadata.get("created_at", "unknown")
            last_used = metadata.get("last_used", "unknown")

            print(f"  {session_id}{current_marker}")
            print(f"    Name: {name}")
            print(f"    Created: {created}")
            print(f"    Last used: {last_used}")
            print()

        sys.exit(0)

    # Create configuration
    config = Config.from_file_and_args(
        agent_id=args.agent_id,
        inbox_url=args.inbox_url,
        poll_interval=args.poll_interval,
        idle_timeout=args.idle_timeout,
        debug=args.debug,
        log_file=args.log_file,
        status_line=args.status_line,
    )

    # Determine behavior based on --continue flag
    # Default: Create new session
    # With --continue: Resume last session
    session_manager = SessionManager()

    if args.continue_session:
        # Resume last session
        agent_data = session_manager._data.get(args.agent_id, {})
        if agent_data.get("current_session_id"):
            session_id = agent_data["current_session_id"]
            is_new_session = False
            print(f"Continuing session: {session_id}")
        else:
            # No previous session, create new one
            session_id = session_manager.create_session(
                args.agent_id,
                session_name=args.session_name,
                make_current=True
            )
            is_new_session = True
            print(f"No previous session found. Created new session: {session_id}")
    else:
        # Default: Create new session
        session_id = session_manager.create_session(
            args.agent_id,
            session_name=args.session_name,
            make_current=True
        )
        is_new_session = True
        if args.session_name:
            print(f"Created new session '{args.session_name}': {session_id}")

    # Create and run wrapper
    wrapper = ClaudeWrapper(config, is_new_session=is_new_session, session_id=session_id)
    exit_code = wrapper.run()
    sys.exit(exit_code)


if __name__ == "__main__":
    main()
