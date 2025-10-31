#!/bin/bash
# Startup script for frontend-engineer agent (for developing MCP server)

../agent-host-cli/agent-host frontend-engineer \
  --prompt-file ./.claude/agentic-workflow/frontend-engineer.txt \
  --server-url http://localhost:8080 \
  --project-root ..
