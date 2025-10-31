#!/bin/bash
# Startup script for tech-lead agent (for developing MCP server)

../agent-host-cli/agent-host tech-lead \
  --prompt-file ./.claude/agentic-workflow/tech-lead.txt \
  --server-url http://localhost:8080 \
  --project-root ..
