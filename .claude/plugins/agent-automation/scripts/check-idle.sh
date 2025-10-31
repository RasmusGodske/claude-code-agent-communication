#!/usr/bin/env bash
#
# Agent Automation - Idle Detection Hook
#
# This script is triggered by Claude Code's Notification hook after 60 seconds of idle time.
# It checks if the agent has pending work. If not, it signals that the session should exit.
#
# Expected environment variables:
#   AGENT_ID: The agent's ID (set by agent-host wrapper)
#   MCP_SERVER_URL: The MCP server URL (default: http://localhost:8080)
#

set -euo pipefail

# Only run for agent sessions
if [ -z "${AGENT_ID:-}" ]; then
    # Not an agent session, exit silently
    exit 0
fi

# MCP server URL
SERVER_URL="${MCP_SERVER_URL:-http://localhost:8080}"

# Check for pending messages via REST API
RESPONSE=$(curl -s -w "\n%{http_code}" "${SERVER_URL}/api/inbox/${AGENT_ID}/count" 2>/dev/null || echo "000")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | head -n-1)

# Debug output (will appear in Claude's output)
echo "🤖 [Agent Automation] Idle detection triggered for agent: ${AGENT_ID}"

if [ "$HTTP_CODE" != "200" ]; then
    echo "⚠️  [Agent Automation] Failed to check message queue (HTTP ${HTTP_CODE})"
    echo "   Staying in session for safety."
    exit 0
fi

# Parse JSON response to check for messages
HAS_MESSAGES=$(echo "$BODY" | grep -o '"has_messages"[[:space:]]*:[[:space:]]*true' || echo "")

if [ -n "$HAS_MESSAGES" ]; then
    echo "📬 [Agent Automation] Pending messages detected. Staying in session."
    echo "   The agent-host wrapper will deliver them shortly."
    exit 0
fi

# No pending messages - agent should exit
echo "✅ [Agent Automation] No pending work detected."
echo "   Session has been idle for 60+ seconds with no new tasks."
echo ""
echo "💡 RECOMMENDATION: Exit this session to return to polling mode."
echo "   The agent-host wrapper will automatically pick up new work."
echo ""
echo "   To exit manually: Press Ctrl+D or type 'exit'"

# Create a signal file that the agent can check
SIGNAL_FILE="/tmp/agent-${AGENT_ID}-should-exit"
touch "$SIGNAL_FILE"
echo "   Signal file created: $SIGNAL_FILE"

exit 0
