"""
Terminal and PTY management module.

Handles creating pseudo-terminals (PTY) for running Claude Code and managing
terminal modes for transparent I/O proxying.
"""

import fcntl
import os
import pty
import struct
import subprocess
import sys
import termios
import tty
from typing import Optional, Tuple


class TerminalManager:
    """
    Manages PTY creation and terminal modes for transparent proxying.

    This class handles the low-level details of:
    - Creating a pseudo-terminal (PTY)
    - Setting terminal to raw mode
    - Restoring terminal to original state
    - Spawning Claude Code in the PTY
    """

    def __init__(self, reserve_top_line: bool = False):
        """
        Initialize the terminal manager.

        Args:
            reserve_top_line: If True, reserve top line for status (PTY gets rows-1)
        """
        self.master_fd: Optional[int] = None
        self.original_tty = None
        self.process: Optional[subprocess.Popen] = None
        self.reserve_top_line = reserve_top_line

    def setup_raw_mode(self):
        """
        Set the terminal to raw mode for transparent character-by-character I/O.

        In raw mode:
        - No line buffering
        - No echo
        - No special character processing
        - Allows us to proxy all I/O transparently
        """
        try:
            self.original_tty = termios.tcgetattr(sys.stdin)
            tty.setraw(sys.stdin.fileno())
        except termios.error as e:
            print(f"Warning: Could not set terminal to raw mode: {e}", file=sys.stderr)

    def restore_terminal(self):
        """Restore the terminal to its original state before raw mode."""
        if self.original_tty:
            try:
                termios.tcsetattr(sys.stdin, termios.TCSAFLUSH, self.original_tty)
            except termios.error as e:
                print(f"Warning: Could not restore terminal: {e}", file=sys.stderr)

    def get_terminal_size(self) -> Tuple[int, int]:
        """
        Get the size of the current terminal.

        Returns:
            Tuple of (rows, cols)
        """
        try:
            # TIOCGWINSZ is the ioctl command to get window size
            # It returns: rows, cols, xpixels, ypixels
            size = struct.unpack('HHHH', fcntl.ioctl(sys.stdin, termios.TIOCGWINSZ, b'\x00' * 8))
            return size[0], size[1]
        except Exception:
            # Fallback to default size if we can't get it
            return 24, 80

    def set_pty_size(self, rows: int, cols: int):
        """
        Set the size of the PTY to match the terminal.

        If reserve_top_line is True, reduces rows by 1 to leave space for status.

        Args:
            rows: Number of rows in the actual terminal
            cols: Number of columns
        """
        if self.master_fd is None:
            return

        # Reserve top line for status if needed
        pty_rows = rows - 1 if self.reserve_top_line else rows

        try:
            # TIOCSWINSZ is the ioctl command to set window size
            # Format: rows, cols, xpixels, ypixels
            size = struct.pack('HHHH', pty_rows, cols, 0, 0)
            fcntl.ioctl(self.master_fd, termios.TIOCSWINSZ, size)
        except Exception as e:
            print(f"Warning: Could not set PTY size: {e}", file=sys.stderr)

    def update_pty_size(self):
        """
        Update PTY size to match current terminal size.

        This should be called when the terminal is resized (SIGWINCH).
        """
        rows, cols = self.get_terminal_size()
        self.set_pty_size(rows, cols)

    def create_pty(self) -> Tuple[int, int]:
        """
        Create a pseudo-terminal (PTY) and set its size to match the current terminal.

        A PTY makes the child process think it's running in a real terminal,
        preserving ANSI codes, colors, interactive prompts, etc.

        Returns:
            Tuple of (master_fd, slave_fd)
        """
        master_fd, slave_fd = pty.openpty()
        self.master_fd = master_fd

        # Set PTY size to match current terminal
        rows, cols = self.get_terminal_size()
        self.set_pty_size(rows, cols)

        return master_fd, slave_fd

    def spawn_claude(self, slave_fd: int, session_id: Optional[str] = None, is_new_session: bool = False) -> subprocess.Popen:
        """
        Spawn Claude Code process in the PTY.

        Args:
            slave_fd: Slave file descriptor from PTY
            session_id: Optional session ID to resume a previous session
            is_new_session: If True, creates a new session with the given ID; otherwise resumes

        Returns:
            The subprocess.Popen object for the Claude Code process
        """
        # Build command with optional session ID
        cmd = ["claude", "code"]
        if session_id:
            if is_new_session:
                # For new sessions, use --session-id to create with specific UUID
                cmd.extend(["--session-id", session_id])
            else:
                # For continuing existing sessions, use --resume
                cmd.extend(["--resume", session_id])

        self.process = subprocess.Popen(
            cmd,
            stdin=slave_fd,
            stdout=slave_fd,
            stderr=slave_fd,
            start_new_session=True,
        )

        # Close slave FD in parent process (child inherited it)
        os.close(slave_fd)

        return self.process

    def inject_message(self, message: str):
        """
        Inject a message into Claude Code's stdin via the PTY.

        This writes to the master side of the PTY, making it appear as if
        the user typed the message.

        Args:
            message: The message text to inject
        """
        if self.master_fd is None:
            raise RuntimeError("Cannot inject message: PTY not initialized")

        import time

        # Write the entire message at once
        os.write(self.master_fd, message.encode())

        # Small delay before Enter (let message be processed)
        time.sleep(0.05)

        # Send Enter as ASCII 13 (carriage return)
        os.write(self.master_fd, b'\x0d')

    def cleanup(self):
        """Clean up terminal state and close file descriptors."""
        self.restore_terminal()

        if self.master_fd is not None:
            try:
                os.close(self.master_fd)
            except OSError:
                pass

    def is_process_alive(self) -> bool:
        """
        Check if the Claude Code process is still running.

        Returns:
            True if process is alive, False if it has exited
        """
        if self.process is None:
            return False
        return self.process.poll() is None

    def get_exit_code(self) -> Optional[int]:
        """
        Get the exit code of the Claude Code process.

        Returns:
            Exit code if process has exited, None if still running
        """
        if self.process is None:
            return None
        return self.process.poll()

    def send_signal(self, sig: int):
        """
        Send a signal to the Claude Code process.

        Args:
            sig: Signal number (e.g., signal.SIGWINCH)
        """
        if self.process is None or not self.is_process_alive():
            return

        try:
            self.process.send_signal(sig)
        except Exception as e:
            print(f"Warning: Could not send signal {sig}: {e}", file=sys.stderr)
