#!/bin/bash
# Example inbox detector using file-based checking
# Returns JSON with has_message and optional custom prompt

agent_id=$1

# Check if there are any .md files in the inbox
if ls ./claude-conversations/$agent_id/*.md 2>/dev/null | grep -q .; then
  echo '{"has_message": true, "prompt": "Read your inbox, you got a message"}'
  exit 0
else
  echo '{"has_message": false}'
  exit 1
fi
