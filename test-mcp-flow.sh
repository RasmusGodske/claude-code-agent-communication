#!/bin/bash

# Multi-Agent MCP Communication System - Test Script
# This script demonstrates the complete flow of agent communication

echo "=== Multi-Agent MCP Communication System Test ==="
echo ""

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${BLUE}Step 1: Check if agents are registered${NC}"
echo "GET /api/agents"
curl -s http://localhost:8080/api/agents | jq '.'
echo ""

echo -e "${BLUE}Step 2: Check inbox for tech-lead${NC}"
echo "GET /api/inbox/tech-lead/count"
curl -s http://localhost:8080/api/inbox/tech-lead/count | jq '.'
echo ""

echo -e "${BLUE}Step 3: Check inbox for backend-engineer${NC}"
echo "GET /api/inbox/backend-engineer/count"
curl -s http://localhost:8080/api/inbox/backend-engineer/count | jq '.'
echo ""

echo -e "${YELLOW}Note: To register agents and send messages, use the MCP tools via:${NC}"
echo "./vendor/bin/sail artisan mcp:inspector agent-messaging"
echo ""

echo -e "${GREEN}=== Test Complete ===${NC}"
echo ""
echo "Next steps:"
echo "1. Start MCP Inspector: ./vendor/bin/sail artisan mcp:inspector agent-messaging"
echo "2. Use the web interface to:"
echo "   - Call 'register_agent' to create agents"
echo "   - Call 'send_message' to send messages between agents"
echo "   - Call 'send_response' to reply to messages"
echo "3. Monitor via REST API:"
echo "   - Check message counts: curl http://localhost:8080/api/inbox/{agentId}/count"
echo "   - Pop messages: curl -X POST http://localhost:8080/api/inbox/{agentId}/pop"
