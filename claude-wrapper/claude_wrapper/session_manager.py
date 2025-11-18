"""
Session management module.

Handles persistent session storage for each agent, allowing Claude Code
sessions to be resumed across restarts.
"""

import json
import uuid
from pathlib import Path
from typing import Optional


class SessionManager:
    """
    Manages persistent session IDs for agents.

    Stores session data in ~/.config/claude-wrapper/sessions.json with format:
    {
        "backend-engineer": {
            "current_session_id": "uuid-here",
            "sessions": {
                "uuid-here": {
                    "created_at": "2025-11-15T10:30:00Z",
                    "last_used": "2025-11-15T12:45:00Z",
                    "name": "Optional session name"
                }
            }
        }
    }
    """

    def __init__(self, config_dir: Optional[Path] = None):
        """
        Initialize the session manager.

        Args:
            config_dir: Configuration directory (defaults to ~/.config/claude-wrapper)
        """
        if config_dir is None:
            config_dir = Path.home() / ".config" / "claude-wrapper"

        self.config_dir = config_dir
        self.sessions_file = config_dir / "sessions.json"
        self._ensure_config_dir()
        self._data = self._load_sessions()

    def _ensure_config_dir(self):
        """Create configuration directory if it doesn't exist."""
        self.config_dir.mkdir(parents=True, exist_ok=True)

    def _load_sessions(self) -> dict:
        """
        Load sessions from disk.

        Returns:
            Dictionary with agent session data
        """
        if not self.sessions_file.exists():
            return {}

        try:
            with open(self.sessions_file, "r") as f:
                return json.load(f)
        except Exception as e:
            print(f"Warning: Could not load sessions file: {e}")
            return {}

    def _save_sessions(self):
        """Save sessions to disk."""
        try:
            with open(self.sessions_file, "w") as f:
                json.dump(self._data, f, indent=2)
        except Exception as e:
            print(f"Warning: Could not save sessions file: {e}")

    def get_current_session_id(self, agent_id: str) -> str:
        """
        Get the current session ID for an agent.

        If the agent doesn't have a session yet, creates a new one.

        Args:
            agent_id: Unique agent identifier

        Returns:
            UUID string for the current session
        """
        # Initialize agent data if it doesn't exist
        if agent_id not in self._data:
            self._data[agent_id] = {
                "current_session_id": None,
                "sessions": {}
            }

        agent_data = self._data[agent_id]

        # Create new session if no current session
        if agent_data["current_session_id"] is None:
            session_id = self.create_session(agent_id)
            return session_id

        # Update last_used timestamp
        session_id = agent_data["current_session_id"]
        self._update_last_used(agent_id, session_id)
        self._save_sessions()

        return session_id

    def create_session(
        self,
        agent_id: str,
        session_name: Optional[str] = None,
        make_current: bool = True
    ) -> str:
        """
        Create a new session for an agent.

        Args:
            agent_id: Unique agent identifier
            session_name: Optional human-readable name for the session
            make_current: Whether to set this as the current session

        Returns:
            UUID string for the new session
        """
        from datetime import datetime

        # Generate new UUID
        session_id = str(uuid.uuid4())

        # Initialize agent data if needed
        if agent_id not in self._data:
            self._data[agent_id] = {
                "current_session_id": None,
                "sessions": {}
            }

        # Create session metadata
        now = datetime.utcnow().isoformat() + "Z"
        self._data[agent_id]["sessions"][session_id] = {
            "created_at": now,
            "last_used": now,
            "name": session_name
        }

        # Set as current if requested
        if make_current:
            self._data[agent_id]["current_session_id"] = session_id

        self._save_sessions()
        return session_id

    def set_current_session(self, agent_id: str, session_id: str) -> bool:
        """
        Set the current session for an agent.

        Args:
            agent_id: Unique agent identifier
            session_id: Session UUID to make current

        Returns:
            True if successful, False if session doesn't exist
        """
        if agent_id not in self._data:
            return False

        agent_data = self._data[agent_id]

        if session_id not in agent_data["sessions"]:
            return False

        agent_data["current_session_id"] = session_id
        self._update_last_used(agent_id, session_id)
        self._save_sessions()
        return True

    def list_sessions(self, agent_id: str) -> dict:
        """
        List all sessions for an agent.

        Args:
            agent_id: Unique agent identifier

        Returns:
            Dictionary mapping session_id -> session metadata
        """
        if agent_id not in self._data:
            return {}

        return self._data[agent_id]["sessions"].copy()

    def update_session_metadata(
        self,
        agent_id: str,
        session_id: str,
        name: Optional[str] = None
    ) -> bool:
        """
        Update session metadata.

        Args:
            agent_id: Unique agent identifier
            session_id: Session UUID
            name: New session name (optional)

        Returns:
            True if successful, False if session doesn't exist
        """
        if agent_id not in self._data:
            return False

        agent_data = self._data[agent_id]

        if session_id not in agent_data["sessions"]:
            return False

        if name is not None:
            agent_data["sessions"][session_id]["name"] = name

        self._save_sessions()
        return True

    def _update_last_used(self, agent_id: str, session_id: str):
        """
        Update the last_used timestamp for a session.

        Args:
            agent_id: Unique agent identifier
            session_id: Session UUID
        """
        from datetime import datetime

        if agent_id in self._data and session_id in self._data[agent_id]["sessions"]:
            now = datetime.utcnow().isoformat() + "Z"
            self._data[agent_id]["sessions"][session_id]["last_used"] = now

    def delete_session(self, agent_id: str, session_id: str) -> bool:
        """
        Delete a session.

        If this is the current session, clears the current_session_id.

        Args:
            agent_id: Unique agent identifier
            session_id: Session UUID to delete

        Returns:
            True if successful, False if session doesn't exist
        """
        if agent_id not in self._data:
            return False

        agent_data = self._data[agent_id]

        if session_id not in agent_data["sessions"]:
            return False

        # Delete session
        del agent_data["sessions"][session_id]

        # Clear current session if this was it
        if agent_data["current_session_id"] == session_id:
            agent_data["current_session_id"] = None

        self._save_sessions()
        return True
