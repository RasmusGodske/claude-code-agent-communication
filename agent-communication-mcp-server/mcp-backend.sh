#!/bin/bash
# Startup script for backend-engineer agent (for developing MCP server)

../agent-host-cli/agent-host backend-engineer \
  --prompt-file .claude/agentic-workflow/backend-engineer.txt \
  --server-url http://localhost:8080 \
  --project-root ..
