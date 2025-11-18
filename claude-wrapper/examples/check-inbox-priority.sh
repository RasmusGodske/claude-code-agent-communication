#!/bin/bash
# Example inbox detector that checks message priority
# Returns custom prompt based on priority level

agent_id=$1
inbox_dir="./claude-conversations/$agent_id"

# Check for urgent messages first (files starting with "urgent-")
if ls $inbox_dir/urgent-*.md 2>/dev/null | grep -q .; then
  echo '{"has_message": true, "prompt": "URGENT: Read your inbox immediately!"}'
  exit 0
fi

# Check for normal messages
if ls $inbox_dir/*.md 2>/dev/null | grep -q .; then
  echo '{"has_message": true, "prompt": "Read your inbox, you got a message"}'
  exit 0
fi

# No messages
echo '{"has_message": false}'
exit 1
