#!/bin/bash
# Simple inbox detector that only uses exit codes
# Exit 0 = has message, Exit 1 = no message
# Wrapper will use default prompt from config

agent_id=$1

# Check if there are any .md files in the inbox
if ls ./claude-conversations/$agent_id/*.md 2>/dev/null | grep -q .; then
  exit 0  # Has message
else
  exit 1  # No message
fi
