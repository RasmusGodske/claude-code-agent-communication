# Product Requirements Document: Multi-Agent MCP Communication System

**Version:** 2.0
**Date:** 2025-10-30
**Status:** Ready for Implementation
**Author:** System Architect
**Technology Stack:** Laravel 12.x with MCP Package

---

## Executive Summary

A general-purpose, project-agnostic Model Context Protocol (MCP) server built with Laravel that enables multiple Claude Code agents to communicate and collaborate asynchronously. The system provides infrastructure for inter-agent messaging while keeping project-specific logic (rules, workflows, prompts) completely separate and portable.

**Key Value Proposition:** Transform Claude Code from a single-agent tool into a multi-agent orchestration platform without coupling to any specific codebase or technology stack.

**Technical Foundation:** Laravel 12.x with official `laravel/mcp` package provides both MCP tools for Claude Code and REST API for agent host managers.

---

## Problem Statement

### Current Limitations

**1. Single-Agent Bottleneck**
- Claude Code operates as a single agent with limited context window
- Complex projects require multiple specialists (backend, frontend, QA, DevOps)
- One agent cannot effectively maintain expertise across all domains
- Context switching between different technical domains degrades quality

**2. Existing Solutions Are Project-Specific**
- PlatformPlatform's solution is tightly coupled to .NET/developer-cli
- Agent communication logic embedded in project-specific code
- Cannot reuse the orchestration system across different projects
- High barrier to entry for new projects (requires porting entire system)

**3. Lack of Persistent Collaboration Infrastructure**
- No standard protocol for agent-to-agent communication
- No persistent message queue or task tracking
- Agents cannot delegate work and continue with other tasks
- No visibility into multi-agent workflows

### User Pain Points

**For Developers:**
- "I want agents to collaborate on my project without rebuilding the orchestration system"
- "I need backend and frontend agents working in parallel"
- "I want to reuse the same agent infrastructure across multiple projects"
- "I need visibility into what each agent is doing"

**For Organizations:**
- "We need a standardized way to orchestrate AI agents across teams"
- "We want to leverage Claude Code's capabilities at scale"
- "We need audit trails and accountability for AI-generated code"

---

## Solution Overview

### Core Architecture

A unified Laravel application serving dual purposes:

```
┌─────────────────────────────────────────────────────────────────┐
│  Laravel Application (Docker Container)                         │
│                                                                  │
│  ┌────────────────────────┐     ┌─────────────────────────┐   │
│  │  MCP Server             │     │  REST API               │   │
│  │  (stdio transport)      │     │  (HTTP)                 │   │
│  │                         │     │                         │   │
│  │  Tools (for Claude):    │     │  Routes (for agents):   │   │
│  │  - SendMessageTool      │     │  GET /api/inbox/:id     │   │
│  │  - SendResponseTool     │     │  POST /api/inbox/:id/pop│   │
│  │  - RegisterAgentTool    │     │  GET /api/agents        │   │
│  │  - ListAgentsTool       │     │  POST /api/messages     │   │
│  └────────────────────────┘     └─────────────────────────┘   │
│                 ↓                           ↓                   │
│  ┌──────────────────────────────────────────────────────────┐ │
│  │  Database (MySQL/PostgreSQL)                             │ │
│  │  Tables:                                                 │ │
│  │  - messages (message queue)                              │ │
│  │  - agents (agent registry)                               │ │
│  └──────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────┘
                    ↕ stdio (MCP)              ↕ HTTP (REST)
         ┌──────────────────────┐    ┌──────────────────────┐
         │  Claude Code          │    │  Agent Host Manager  │
         │  (Tech-Lead, etc.)    │    │  (Python/Bash CLI)   │
         │                       │    │                      │
         │  Calls MCP tools to   │    │  Polls REST API,     │
         │  send messages        │    │  launches Claude     │
         └──────────────────────┘    └──────────────────────┘
                    ↕ Configuration (per project)
         ┌──────────────────────────────────────────────┐
         │  Project: .agents/ folder                    │
         │  - config.json (agent definitions)           │
         │  - backend-engineer/system-prompt.txt        │
         │  - frontend-engineer/system-prompt.txt       │
         └──────────────────────────────────────────────┘
```

### Key Innovation

**Unified Laravel Application:**
- Single codebase serves both MCP protocol (stdio) and REST API (HTTP)
- Database-backed persistence (reliable, queryable, scalable)
- Laravel MCP package provides clean tool definitions
- Eloquent ORM simplifies message queue and agent registry
- Built-in authentication, queues, and WebSocket support

**Separation of Infrastructure from Logic:**
- Laravel MCP server provides communication infrastructure (message bus)
- Agent Host Manager is a thin orchestration layer (Python/Bash)
- All domain knowledge lives in project-specific `.agents/` configuration
- System can be dropped into any project with minimal setup

---

## Goals and Non-Goals

### Goals

**Primary Goals:**
1. Enable multi-agent collaboration via standardized MCP protocol
2. Provide project-agnostic infrastructure that works with any codebase
3. Support asynchronous task delegation with database-backed persistence
4. Maintain agent isolation (separate terminals/processes)
5. Enable visibility and control over agent activities

**Secondary Goals:**
6. Leverage Laravel's ecosystem (Eloquent, queues, events, WebSockets)
7. Provide audit trail of all agent communications (database storage)
8. Enable agent recovery and restart mechanisms
9. Scale from 2 agents to 10+ agents
10. Work with Claude Code's existing features (sessions, permissions, etc.)

### Non-Goals

**Explicitly Out of Scope:**
- ❌ AI model training or fine-tuning
- ❌ Custom LLM hosting or serving
- ❌ Project-specific tooling (build systems, test runners)
- ❌ Code generation templates or boilerplates
- ❌ Integration with specific product management tools (Linear, Jira)
- ❌ Multi-tenancy (single deployment per team/project focus)
- ❌ Web UI or graphical interface (CLI-first, API-driven)

---

## Technology Stack

### Laravel MCP Server

**Framework:** Laravel 12.x
**MCP Package:** `laravel/mcp` (official Laravel package)
**Database:** MySQL 8.0 or PostgreSQL 15+
**PHP Version:** 8.3+
**Transport:** stdio (for MCP), HTTP (for REST API)

**Key Laravel Features Used:**
- Eloquent ORM for message queue and agent registry
- MCP Tools for Claude Code integration
- REST API routes for agent host polling
- Database migrations for schema management
- Artisan commands for MCP server (`php artisan mcp:serve`)
- Optional: Laravel Reverb/Echo for WebSocket support
- Optional: Laravel Horizon for queue monitoring

### Agent Host Manager

**Language:** Python 3.11+ or Bash
**Dependencies:**
- `requests` (HTTP client)
- `subprocess` (Claude Code launcher)
- Optional: `websockets` (real-time push)

**Purpose:** Lightweight wrapper that polls REST API and launches Claude Code

### Claude Code Integration

**MCP Configuration:** `~/.config/Claude/claude_desktop_config.json`
**Session Management:** Via `--session-id` flag
**System Prompts:** Loaded from `.agents/{agent-type}/system-prompt.txt`

---

## User Stories

### Epic 1: Basic Agent Communication

**US-1.1: As a developer, I want to delegate a task from one agent to another**
- Given: Tech-lead agent receives a feature request
- When: Tech-lead calls `send_message` MCP tool (to="backend-engineer", content="Implement user API")
- Then: Backend engineer receives task in database and starts working

**US-1.2: As a developer, I want agents to work in parallel**
- Given: Tech-lead has frontend and backend tasks
- When: Tech-lead delegates to both engineers simultaneously via separate `send_message` calls
- Then: Both agents work concurrently without blocking each other

**US-1.3: As a developer, I want to see which agent is working on what**
- Given: Multiple agents are active
- When: I query `GET /api/agents`
- Then: I see agent names, current tasks, and time started

### Epic 2: Project Setup and Configuration

**US-2.1: As a developer, I want to add multi-agent support to my existing project**
- Given: I have a project with Claude Code
- When: I run `agent-mcp init` in project root
- Then: `.agents/` folder is created with templates for defining agents

**US-2.2: As a developer, I want to define custom agents for my project**
- Given: My project needs specific specialists (e.g., "database-engineer", "security-reviewer")
- When: I create `.agents/<agent-name>/system-prompt.txt` with role definition
- Then: Agent is available for task delegation (no server restart needed)

**US-2.3: As a developer, I want to reuse agent configurations across projects**
- Given: I have a well-tested agent configuration
- When: I copy `.agents/` folder to a new project
- Then: Same agent setup works immediately with same MCP server

### Epic 3: Agent Lifecycle Management

**US-3.1: As a developer, I want to start an agent host in a separate terminal**
- Given: Laravel MCP server is running
- When: I run `agent-host backend-engineer` in a terminal
- Then: Agent registers via REST API and polls for tasks, I can see activity in this terminal

**US-3.2: As a developer, I want to interrupt a stuck agent**
- Given: An agent is running but not making progress
- When: I press Ctrl+C in the agent's terminal
- Then: Agent stops cleanly and task remains in database (can be reassigned)

**US-3.3: As a developer, I want agents to automatically recover from crashes**
- Given: An agent crashes or times out
- When: Agent host detects inactivity (no heartbeat)
- Then: Agent is restarted with context about the interruption

### Epic 4: Message Persistence and Audit

**US-4.1: As a developer, I want to see the history of agent communications**
- Given: Agents have been working on tasks
- When: I query `GET /api/messages?from_agent=tech-lead`
- Then: I see all messages sent by tech-lead with timestamps and status

**US-4.2: As a developer, I want messages to survive server restarts**
- Given: I stop the Laravel MCP server
- When: I restart the server
- Then: Pending messages are still in database and will be processed

**US-4.3: As a developer, I want to replay or debug agent interactions**
- Given: An agent produced incorrect output
- When: I query the database for message history
- Then: I can see exactly what task was delegated and how agent responded

### Epic 5: Scalability and Advanced Features

**US-5.1: As a developer, I want database-backed reliability**
- Given: System handles multiple concurrent agents
- When: Messages are sent between agents
- Then: All messages are persisted to database with ACID guarantees

**US-5.2: As a developer, I want to define agent capabilities and routing rules**
- Given: Tech-lead needs to delegate work
- When: Tech-lead queries `list_agents` MCP tool
- Then: System shows which agents are active and available

**US-5.3: As a developer, I want WebSocket support for instant notifications**
- Given: I want zero-latency message delivery
- When: I configure agent host to use WebSocket endpoint
- Then: Messages are pushed instantly (no polling delay)

---

## Functional Requirements

### FR-1: Laravel MCP Server (Core Communication Layer)

**FR-1.1: MCP Tools for Claude Code**
- Must provide MCP tools: `send_message`, `send_response`, `register_agent`, `list_agents`
- Tools must use Laravel MCP package's `Tool` base class
- Tools must define JSON schemas using `JsonSchema` builder
- Tools must return `ToolResponse` objects
- `send_message` must BLOCK until response received (polling database)
- All tools must use Eloquent models for database access

**FR-1.2: Database Schema**
- Must have `agents` table with columns: id, agent_id (unique), session_id, status, metadata (json), registered_at, last_heartbeat, timestamps
- Must have `messages` table with columns: id, message_id (unique), from_agent, to_agent, type (enum), task_id, content (text), metadata (json), status (enum), delivered_at, timestamps
- Must have indexes on: (to_agent, status), task_id
- Must support MySQL 8.0+ and PostgreSQL 15+

**FR-1.3: Message Queue Management**
- Messages must be stored in database with `pending`, `delivered`, `processed` statuses
- `send_message` tool must wait for response by polling database (0.5s interval)
- `send_response` tool must create response message with task_id referencing original message
- Must support message types: `task`, `review`, `question`, `response`
- Must generate unique message IDs: `YYYYMMDD-HHMMSS-{random6}`

**FR-1.4: Agent Registry**
- Must track active agents in `agents` table
- `register_agent` tool must upsert agent record with current timestamp
- `list_agents` tool must return active agents (optional: include inactive)
- Must support agent metadata (json field for custom data)

**FR-1.5: MCP Server Transport**
- Must run via `php artisan mcp:serve agent-messaging` (stdio)
- Must be accessible from Claude Code via docker exec
- Must register MCP server in `routes/ai.php`
- Must support both local (stdio) and web (HTTP) transports

**FR-1.6: Blocking Message Pattern**
- `send_message` for type=task/question must block until response
- Polling loop must check database every 0.5 seconds
- Must timeout after configurable duration (default 3600s)
- Must return response content or timeout error

### FR-2: REST API (Agent Host Interface)

**FR-2.1: Inbox Endpoints**
- `GET /api/inbox/{agentId}` - List pending messages (peek mode)
- `GET /api/inbox/{agentId}/count` - Get count of pending messages
- `POST /api/inbox/{agentId}/pop` - Remove and return oldest pending message
- Must update message status to `delivered` when popped
- Must return 404 if no pending messages

**FR-2.2: Message Endpoints**
- `POST /api/messages` - Send message (alternative to MCP tool)
- `GET /api/messages` - List messages with filters (from_agent, to_agent, status)
- `GET /api/messages/{messageId}` - Get specific message by ID
- Must validate request body using Laravel validation
- Must return 201 on successful message creation

**FR-2.3: Agent Endpoints**
- `GET /api/agents` - List all active agents
- `POST /api/agents/{agentId}/register` - Register agent via REST
- `POST /api/agents/{agentId}/heartbeat` - Update last_heartbeat timestamp
- `GET /api/agents/{agentId}` - Get specific agent details
- Must support query parameter: `include_inactive=true`

**FR-2.4: Response Format**
- All responses must be JSON
- Success responses: `{"success": true, "data": {...}}`
- Error responses: `{"success": false, "error": "message"}`
- Must use appropriate HTTP status codes (200, 201, 404, 422, 500)

**FR-2.5: CORS and Headers**
- Must enable CORS for local development
- Must set `Content-Type: application/json` header
- Must handle OPTIONS preflight requests

### FR-3: Agent Host Manager (Orchestration Layer)

**FR-3.1: Agent Lifecycle**
- Must poll REST API endpoint: `GET /api/inbox/{agentId}/count` every 2 seconds
- Must launch Claude Code with full terminal access (stdin/stdout/stderr inherited)
- Must pass system prompts from `.agents/{agent-id}/system-prompt.txt`
- Must maintain session persistence via `.agent-workspace/agents/{agent-id}/.session-id`
- Must register with server on startup: `POST /api/agents/{agentId}/register`

**FR-3.2: Message Processing**
- When message detected, must call `POST /api/inbox/{agentId}/pop`
- Must extract message content and pass to Claude Code as initial prompt
- Must build Claude command: `claude --session-id {id} --append-system-prompt {prompt} {content}`
- Must wait for Claude Code to exit before polling again
- Must handle Claude exit codes (0=success, non-zero=error)

**FR-3.3: Recovery and Restart**
- Should detect agent inactivity (optional feature, Phase 2)
- Should restart agent with recovery context message
- Should limit restart attempts (default max 2 restarts)
- Should log all restart events to stderr

**FR-3.4: Terminal UI**
- Must display agent name and status banner on startup
- Must show "Polling for tasks..." message
- Must show "📨 NEW TASK RECEIVED!" when message arrives
- Must display task details: from, type, task_id, content
- Must show "✅ Task completed" after Claude exits

### FR-4: Project Configuration (Per-Project Setup)

**FR-4.1: Configuration Structure**
- Must support `.agents/` directory in project root
- Must load agent definitions from `.agents/config.json`
- Must load system prompts from `.agents/{agent-type}/system-prompt.txt`
- May support additional rules in `.agents/{agent-type}/rules/*.md`
- Configuration must be independent of Laravel MCP server

**FR-4.2: Agent Definitions**
- Must specify: agent_id, description
- Should specify: timeout_minutes, max_restarts
- Should specify: can_delegate_to (list of agent IDs)
- Must be JSON format with validation

**FR-4.3: Workspace Management**
- Must create `.agent-workspace/` for runtime data (gitignored)
- Must organize: `agents/{agent-id}/.session-id`, `agents/{agent-id}/.pid`
- Messages stored in Laravel database (not filesystem)
- Must provide init command to scaffold configuration

---

## Non-Functional Requirements

### NFR-1: Performance
- Message delivery latency < 3 seconds (polling interval + processing)
- Support at least 10 concurrent agents without degradation
- Database queries must use indexes (no full table scans)
- MCP tool calls should respond within 1 second (excluding `send_message` blocking)
- Polling interval: 2 seconds for agent hosts, 0.5 seconds for MCP tool blocking

### NFR-2: Reliability
- Messages must never be lost (database ACID guarantees)
- System must recover from Laravel server restarts (database persistence)
- Agent crashes must not corrupt message queue
- Database transactions must be used for critical operations
- Must handle concurrent access safely (database locking)

### NFR-3: Usability
- Setup time < 10 minutes for new project (including Laravel installation)
- Agent configuration should be self-documenting (JSON schema)
- Error messages must be actionable (not generic Laravel errors)
- CLI commands should follow Unix conventions (flags, exit codes)
- API endpoints should follow REST best practices

### NFR-4: Portability
- Laravel MCP server must run on Linux, macOS, Windows (via Docker)
- Agent Host Manager should run without compilation (Python/Bash)
- No dependencies on specific IDEs or editors
- Configuration files should be human-readable (JSON/YAML/Markdown)
- Database should be switchable (MySQL/PostgreSQL/SQLite)

### NFR-5: Maintainability
- Laravel codebase follows PSR-12 coding standards
- MCP tools should be < 100 lines each (simple, focused)
- Agent Host Manager < 500 lines (thin wrapper)
- Clear separation between MCP server and project configuration
- Comprehensive logging via Laravel's logging system

### NFR-6: Security
- No authentication required for local development (single-user focus)
- Messages stored in project-local database (user controls access)
- No network exposure (MCP via stdio, API on localhost)
- Docker container runs with minimal privileges
- Optional: Laravel Sanctum for multi-user deployments (future)

---

## Technical Specifications

### Laravel MCP Tools

**Tool: send_message**
```php
class SendMessageTool extends Tool
{
    protected string $name = 'send_message';
    protected string $description = 'Send message to another agent and wait for response (blocking)';

    public function handle(array $arguments): ToolResponse
    {
        // Create message in database
        $message = Message::create([...]);

        // If task/question, wait for response
        if (in_array($message->type, ['task', 'question'])) {
            $response = $this->waitForResponse($message, $timeout);
            return ToolResponse::text(json_encode(['response' => $response]));
        }

        return ToolResponse::text(json_encode(['message_id' => $message->message_id]));
    }

    public function schema(): array
    {
        return [
            'from_agent' => JsonSchema::string()->required(),
            'to_agent' => JsonSchema::string()->required(),
            'message_type' => JsonSchema::string()->enum(['task', 'review', 'question', 'response'])->required(),
            'content' => JsonSchema::string()->required(),
            'task_id' => JsonSchema::string(),
            'timeout' => JsonSchema::number()->default(3600),
        ];
    }
}
```

**Tool: send_response**
```php
class SendResponseTool extends Tool
{
    protected string $name = 'send_response';
    protected string $description = 'Send response back to calling agent';

    public function handle(array $arguments): ToolResponse
    {
        $message = Message::create([
            'type' => 'response',
            'task_id' => $arguments['task_id'], // References original message
            ...
        ]);

        return ToolResponse::text(json_encode(['success' => true]));
    }
}
```

**Tool: register_agent**
```php
class RegisterAgentTool extends Tool
{
    public function handle(array $arguments): ToolResponse
    {
        $agent = Agent::updateOrCreate(
            ['agent_id' => $arguments['agent_id']],
            ['session_id' => $arguments['session_id'], 'status' => 'active', ...]
        );

        return ToolResponse::text(json_encode(['agent' => $agent]));
    }
}
```

**Tool: list_agents**
```php
class ListAgentsTool extends Tool
{
    public function handle(array $arguments): ToolResponse
    {
        $agents = Agent::query()
            ->when(!$arguments['include_inactive'], fn($q) => $q->where('status', 'active'))
            ->get();

        return ToolResponse::text(json_encode(['agents' => $agents]));
    }
}
```

### Database Schema

```sql
-- agents table
CREATE TABLE agents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id VARCHAR(255) UNIQUE NOT NULL,
    session_id VARCHAR(255),
    status VARCHAR(50) DEFAULT 'active',
    metadata JSON,
    registered_at TIMESTAMP NOT NULL,
    last_heartbeat TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX idx_status (status)
);

-- messages table
CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_id VARCHAR(255) UNIQUE NOT NULL,
    from_agent VARCHAR(255) NOT NULL,
    to_agent VARCHAR(255) NOT NULL,
    type VARCHAR(50) NOT NULL,
    task_id VARCHAR(255),
    content TEXT NOT NULL,
    metadata JSON,
    status VARCHAR(50) DEFAULT 'pending',
    delivered_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    INDEX idx_inbox (to_agent, status),
    INDEX idx_task_id (task_id)
);
```

### REST API Endpoints

```
GET    /api/agents                      # List all active agents
POST   /api/agents/{agentId}/register   # Register agent
POST   /api/agents/{agentId}/heartbeat  # Update heartbeat
GET    /api/agents/{agentId}            # Get agent details

GET    /api/inbox/{agentId}             # Peek at messages (no removal)
GET    /api/inbox/{agentId}/count       # Get message count
POST   /api/inbox/{agentId}/pop         # Pop oldest message (mark delivered)

POST   /api/messages                    # Send message
GET    /api/messages                    # List messages (with filters)
GET    /api/messages/{messageId}        # Get specific message
```

### Agent Host Manager (Python)

```python
#!/usr/bin/env python3
# agent-host

import requests
import subprocess
import time
from pathlib import Path

class AgentHost:
    def __init__(self, agent_id, project_root, server_url="http://localhost:8000"):
        self.agent_id = agent_id
        self.project_root = Path(project_root)
        self.server_url = server_url

    def poll_inbox(self):
        """Check for messages via REST API"""
        response = requests.get(f"{self.server_url}/api/inbox/{self.agent_id}/count")
        data = response.json()

        if data['has_messages']:
            # Pop message
            msg_response = requests.post(f"{self.server_url}/api/inbox/{self.agent_id}/pop")
            return msg_response.json()['message']

        return None

    def launch_claude(self, task_content):
        """Launch Claude Code with full terminal access"""
        session_file = self.project_root / f".agent-workspace/agents/{self.agent_id}/.session-id"
        session_id = session_file.read_text().strip()

        system_prompt = (self.project_root / f".agents/{self.agent_id}/system-prompt.txt").read_text()

        cmd = [
            "claude",
            "--session-id", session_id,
            "--append-system-prompt", system_prompt,
            task_content
        ]

        # Full terminal access - all shortcuts work
        process = subprocess.Popen(cmd, cwd=str(self.project_root))
        return process

    def run(self):
        """Main loop"""
        self.register_agent()
        print(f"⏳ Polling for tasks...")

        while True:
            message = self.poll_inbox()
            if message:
                print(f"📨 NEW TASK RECEIVED from {message['from']}")
                process = self.launch_claude(message['content'])
                process.wait()
                print("✅ Task completed")
            time.sleep(2)
```

### Project Configuration

```json
// .agents/config.json
{
  "agents": {
    "tech-lead": {
      "description": "Orchestrates work across teams",
      "can_delegate_to": ["backend-engineer", "frontend-engineer"],
      "timeout_minutes": 60
    },
    "backend-engineer": {
      "description": "Implements backend APIs and services",
      "can_delegate_to": ["backend-reviewer"],
      "timeout_minutes": 20,
      "max_restarts": 2
    },
    "backend-reviewer": {
      "description": "Reviews backend code changes",
      "timeout_minutes": 15
    }
  }
}
```

```
// .agents/backend-engineer/system-prompt.txt
You are a backend-engineer agent specializing in API development.

When you receive a task via MCP:
1. Read the task requirements carefully
2. Implement the solution following project patterns
3. Write tests for your implementation
4. When complete, call send_response MCP tool to reply

MCP Tools Available:
- send_message: Delegate work to other agents
- send_response: Send completion response back
- register_agent: Register yourself (done automatically)
- list_agents: See available agents
```

---

## Implementation Phases

### Phase 1: MVP (Minimal Viable Product)
**Goal:** Basic 2-agent communication working end-to-end

**Deliverables:**
- ✅ Laravel 12.x project with `laravel/mcp` package
- ✅ Database migrations for `agents` and `messages` tables
- ✅ Eloquent models: `Agent`, `Message`
- ✅ MCP tools: `SendMessageTool`, `SendResponseTool`, `RegisterAgentTool`
- ✅ MCP server: `AgentMessagingServer` class
- ✅ REST API endpoints: `/api/inbox/{id}/count`, `/api/inbox/{id}/pop`
- ✅ Agent Host Manager (Python script)
- ✅ Sample configuration: tech-lead + backend-engineer
- ✅ Docker Compose setup (Laravel + MySQL)
- ✅ README with quick start guide

**Success Criteria:**
- Tech-lead can delegate task to backend-engineer via `send_message` MCP tool
- Backend-engineer agent host polls REST API and receives task
- Backend-engineer completes task and calls `send_response` MCP tool
- Tech-lead receives response (blocking call returns)
- All messages persisted to MySQL database

**Estimated Effort:** 3-4 days

### Phase 2: Enhanced Features
**Goal:** Production-ready system with recovery and monitoring

**Deliverables:**
- ✅ Agent Host Manager rewritten with better error handling
- ✅ Automatic restart on agent inactivity (optional feature)
- ✅ Enhanced terminal UI with status display
- ✅ `ListAgentsTool` MCP tool
- ✅ REST API endpoints: `/api/agents`, `/api/messages` (with filters)
- ✅ Laravel validation for all API requests
- ✅ Configuration validation and JSON schema
- ✅ Init command for project setup (`agent-mcp init`)
- ✅ Comprehensive error handling and logging

**Success Criteria:**
- Agent crashes are detected (via missing heartbeat)
- Terminal shows clear status of all agents
- New projects can be initialized in < 5 minutes
- Error messages are actionable with clear context
- API returns proper HTTP status codes and validation errors

**Estimated Effort:** 4-5 days

### Phase 3: Scalability and Advanced Features
**Goal:** Support 10+ agents and production deployment

**Deliverables:**
- ✅ Database query optimization (indexes, eager loading)
- ✅ Laravel Horizon for queue monitoring (optional)
- ✅ WebSocket support via Laravel Reverb (optional)
- ✅ Heartbeat mechanism for agent health monitoring
- ✅ Message routing based on agent capabilities
- ✅ Performance optimization (database connection pooling)
- ✅ Metrics and logging improvements (Laravel Telescope)
- ✅ Docker multi-stage builds for production

**Success Criteria:**
- System handles 10+ concurrent agents without degradation
- WebSocket push reduces latency to < 1 second
- Message delivery latency remains < 3 seconds under load
- System can process 100+ messages/hour
- Database queries are optimized (no N+1 issues)

**Estimated Effort:** 5-6 days

### Phase 4: Developer Experience and Documentation
**Goal:** Polish and production readiness

**Deliverables:**
- ✅ Comprehensive documentation (architecture, API reference, troubleshooting)
- ✅ Example projects (web app, CLI tool, microservices)
- ✅ Video walkthrough / tutorial
- ✅ Postman/Insomnia collection for API testing
- ✅ Laravel Pint configuration for code style
- ✅ PHPUnit tests for MCP tools and API endpoints
- ✅ CI/CD pipeline (GitHub Actions)
- ✅ Migration guide from PlatformPlatform approach

**Success Criteria:**
- New user can set up system following docs in < 15 minutes
- Example projects demonstrate common patterns
- API documentation is complete with examples
- Community can extend and customize
- Test coverage > 80%

**Estimated Effort:** 4-5 days

**Total Estimated Effort: 16-20 days**

---

## Success Metrics

### Usage Metrics
- Number of projects using the system
- Average number of agents per project
- Messages sent per day across all users
- Agent types most commonly configured

### Performance Metrics
- Message delivery latency (p50, p95, p99)
- System uptime and reliability
- Agent restart frequency
- Database query performance

### Developer Experience Metrics
- Time to set up first project (target: < 10 minutes)
- Configuration errors during setup (target: < 5%)
- Documentation satisfaction (survey)
- GitHub stars / community engagement

---

## Risks and Mitigations

### Risk 1: Database Performance Under Load
**Risk:** MySQL/PostgreSQL becomes bottleneck with many concurrent agents
**Impact:** High - message delivery delays, system sluggish
**Mitigation:**
- Use database indexes on (to_agent, status) and task_id
- Implement database connection pooling
- Add Redis cache for message counts (optional)
- Use Laravel queues for async processing (Phase 3)
- Monitor with Laravel Telescope/Horizon

### Risk 2: MCP Tool Blocking Issues
**Risk:** `send_message` blocking call causes Claude Code to hang
**Impact:** Medium - agents appear stuck, poor UX
**Mitigation:**
- Implement configurable timeout (default 3600s)
- Add timeout error handling with clear messaging
- Provide "graceful degradation" (async mode optional)
- Log all blocking operations for debugging
- Consider WebSocket alternative (Phase 3)

### Risk 3: Laravel Version Compatibility
**Risk:** Future Laravel updates break `laravel/mcp` package
**Impact:** Medium - system stops working after upgrade
**Mitigation:**
- Pin Laravel and MCP package versions in composer.json
- Monitor Laravel release notes and MCP package updates
- Set up CI/CD to test against new Laravel versions
- Maintain backward compatibility for 2+ Laravel versions
- Document tested version combinations

### Risk 4: Agent Deadlocks
**Risk:** Agent A waits for B, Agent B waits for A
**Impact:** Medium - agents stuck indefinitely
**Mitigation:**
- Implement timeout on all `send_message` calls
- Add deadlock detection in monitoring (check circular waits)
- Log warning when agent waits > 10 minutes
- Provide manual interrupt capability (Ctrl+C in terminal)
- Document delegation patterns to avoid deadlocks

### Risk 5: Configuration Complexity
**Risk:** Users find system too complex to set up
**Impact:** Medium - low adoption
**Mitigation:**
- Provide `agent-mcp init` command with sensible defaults
- Create comprehensive examples and templates
- Offer guided setup wizard (interactive CLI)
- Maintain simple file-based config (no complex YAML)
- Video tutorials for common use cases

### Risk 6: Docker Networking Issues
**Risk:** Agent hosts can't reach Laravel MCP server
**Impact:** Low - system doesn't work on some machines
**Mitigation:**
- Use host networking mode for local development
- Document network configuration clearly
- Provide troubleshooting guide with `curl` tests
- Support both Docker and native Laravel installation
- Include health check endpoint: `GET /api/health`

---

## Open Questions

### Q1: Should we support remote agents (different machines)?
**Context:** Currently assumes all agents run on same machine accessing localhost
**Trade-offs:**
- Pro: Enable distributed teams, cloud agents
- Con: Adds complexity (authentication, HTTPS, firewalls)
**Decision:** Defer to Phase 4+. Focus on local-first for MVP. Laravel Sanctum ready for auth if needed.

### Q2: Should we use Laravel Queue for message processing?
**Options:**
- Direct database polling (current design)
- Laravel Queue with Redis/Database driver
- Event-driven with Laravel Events
**Decision:** Start with direct polling (Phase 1). Add queues in Phase 3 for async processing and better scalability.

### Q3: Should we provide a web dashboard?
**Context:** Some users may prefer GUI over CLI/API
**Decision:** Out of scope for initial release (CLI/API-first). Laravel + Inertia.js makes dashboard easy to add later. Community can build UI on top of REST API.

### Q4: How to handle agent version conflicts?
**Context:** Different agents might need different Claude Code versions or settings
**Decision:** Agent Host Manager passes agent-specific settings via `--settings` flag. Each agent can override defaults in `.agents/{id}/settings.json`.

### Q5: Should we support multiple MCP servers (clustering)?
**Context:** For high availability or load distribution
**Decision:** Single server for MVP (sufficient for 10-20 agents). Clustering via Laravel Horizon + Redis (Phase 3+) if needed.

---

## Appendix A: Comparison with Existing Systems

### vs. PlatformPlatform's Approach

| Aspect | PlatformPlatform | This System (Laravel) |
|--------|-----------------|----------------------|
| **Language** | C# / .NET 9 | PHP 8.3 / Laravel 12.x |
| **Coupling** | Tightly coupled to developer-cli | Completely decoupled, project-agnostic |
| **Storage** | File-based only | Database-backed (MySQL/PostgreSQL) |
| **Deployment** | Requires .NET SDK | Docker only |
| **MCP Support** | Custom implementation | Official `laravel/mcp` package |
| **REST API** | None (file-based only) | Full REST API for agent hosts |
| **Portability** | Must port entire developer-cli | Copy `.agents/` folder |
| **Learning Curve** | Steep (understand .NET + developer-cli) | Gentle (Laravel conventions) |
| **Monitoring** | File inspection + logs | Database queries + Laravel Telescope |
| **Scalability** | Limited by filesystem | Database-backed, highly scalable |

### vs. Manual Claude Code Multi-Session

| Aspect | Manual Approach | This System |
|--------|----------------|-------------|
| **Setup** | Launch multiple terminals manually | One command per agent |
| **Communication** | Copy-paste between sessions | Automatic via MCP tools |
| **Persistence** | None - lost on restart | Database-backed persistence |
| **Visibility** | Check each terminal individually | REST API + database queries |
| **Recovery** | Manual restart | Automatic with context |
| **Audit Trail** | None | Complete message history in database |

### vs. CrewAI / AutoGen

| Aspect | CrewAI/AutoGen | This System |
|--------|---------------|-------------|
| **Focus** | Python-centric multi-agent | Claude Code integration |
| **Flexibility** | Define agents in code | Configure agents in files |
| **IDE Integration** | None | Native Claude Code |
| **Learning Curve** | Learn framework + concepts | Learn configuration only |
| **Control** | Programmatic | Interactive terminals |
| **Database** | None by default | MySQL/PostgreSQL built-in |
| **REST API** | None | Full REST API |
| **MCP Protocol** | Not supported | Native MCP support |

---

## Appendix B: Laravel Project Structure

```
multi-agent-mcp/                      # Laravel root
├── app/
│   ├── Models/
│   │   ├── Agent.php                 # Eloquent model
│   │   └── Message.php               # Eloquent model
│   ├── Mcp/
│   │   ├── AgentMessagingServer.php  # MCP server definition
│   │   └── Tools/
│   │       ├── SendMessageTool.php
│   │       ├── SendResponseTool.php
│   │       ├── RegisterAgentTool.php
│   │       └── ListAgentsTool.php
│   └── Http/
│       └── Controllers/
│           ├── AgentController.php   # REST API for agents
│           └── MessageController.php # REST API for messages
├── database/
│   └── migrations/
│       ├── 2024_10_30_000001_create_agents_table.php
│       └── 2024_10_30_000002_create_messages_table.php
├── routes/
│   ├── ai.php                        # MCP server routes
│   └── api.php                       # REST API routes
├── docker-compose.yml                # Docker setup
├── Dockerfile
└── README.md

agent-host                            # Python CLI (separate repo or tool)
└── agent-host                        # Executable Python script

user-project/                         # User's actual project
├── .agents/                          # Configuration (committed)
│   ├── config.json
│   ├── tech-lead/
│   │   └── system-prompt.txt
│   └── backend-engineer/
│       └── system-prompt.txt
└── .agent-workspace/                 # Runtime (gitignored)
    └── agents/
        ├── tech-lead/
        │   ├── .session-id
        │   └── .pid
        └── backend-engineer/
            ├── .session-id
            └── .pid
```

---

## Appendix C: Example Workflow

### Initial Setup (10 minutes)

```bash
# 1. Clone and start Laravel MCP server
git clone https://github.com/your-org/multi-agent-mcp.git
cd multi-agent-mcp
docker-compose up -d
docker-compose exec app php artisan migrate

# 2. Configure Claude Code to use MCP server
cat >> ~/.config/Claude/claude_desktop_config.json << 'EOF'
{
  "mcpServers": {
    "agent-messaging": {
      "command": "docker",
      "args": ["exec", "-i", "multi-agent-mcp-app-1", "php", "artisan", "mcp:serve", "agent-messaging"]
    }
  }
}
EOF

# 3. Initialize your project
cd ~/my-web-app
agent-mcp init

# 4. Define agents (edit generated files)
vim .agents/config.json
vim .agents/tech-lead/system-prompt.txt
vim .agents/backend-engineer/system-prompt.txt

# 5. Start agent hosts (each in separate terminal)
# Terminal 1:
agent-host tech-lead

# Terminal 2:
agent-host backend-engineer
```

### Daily Usage

**Terminal 1: Tech Lead**
```
╔═══════════════════════════════════════════════════════════╗
║                      TECH LEAD                            ║
╚═══════════════════════════════════════════════════════════╝

🚀 Starting tech-lead agent host
📡 Server: http://localhost:8000
✅ Registered with server
⏳ Polling for tasks...

> User: Implement user registration API

> Tech Lead: I'll delegate this to backend-engineer

[Calling send_message MCP tool...]
✓ Message sent, waiting for response...
```

**Terminal 2: Backend Engineer**
```
╔═══════════════════════════════════════════════════════════╗
║                   BACKEND ENGINEER                        ║
╚═══════════════════════════════════════════════════════════╝

⏳ Polling for tasks...

📨 NEW TASK RECEIVED!
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
From: tech-lead
Type: task
Task ID: 20251030-143022-abc123

Content:
Implement user registration API with email validation

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

[Claude Code launches automatically]

> Backend Engineer: I'll implement the user registration API

1. Creating route: POST /api/register
2. Creating controller: RegisterController
3. Adding validation: email, password
4. Writing tests

[Works on implementation...]

> Backend Engineer: Complete. Calling send_response...

[Calls send_response MCP tool]
✓ Response sent

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
✅ Task completed (duration: 4m 32s)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

⏳ Polling for next task...
```

**Terminal 1: Tech Lead (continued)**
```
✓ Response received from backend-engineer!

Backend Engineer completed: User registration API implemented
- Route: POST /api/register
- Validation: email (unique), password (min 8 chars)
- Tests: 6 passing

Task complete!
```

---

## Appendix D: FAQ

**Q: Why Laravel instead of Python/Node.js?**
A: Laravel provides official MCP package (`laravel/mcp`), excellent ORM (Eloquent), built-in REST API, and rich ecosystem (queues, WebSockets, auth). It's a complete solution in one framework.

**Q: Can I use this without Docker?**
A: Yes, run Laravel natively with `php artisan serve` and MySQL/PostgreSQL locally. Docker simplifies deployment but isn't required.

**Q: Does this work with Claude Desktop or only Claude Code CLI?**
A: Currently designed for Claude Code CLI. Claude Desktop support requires different MCP transport (SSE instead of stdio).

**Q: Can agents delegate to themselves?**
A: No, this would create infinite loops. MCP tools should validate `from_agent != to_agent`.

**Q: What happens if an agent crashes mid-task?**
A: Message remains in database with `delivered` status. Agent host can detect crash and restart agent with recovery context.

**Q: Can I use this with other AI models (GPT-4, Gemini)?**
A: Not directly - designed for Claude Code. However, the MCP protocol and REST API are model-agnostic, so adapters could be built.

**Q: How do I debug agent communication issues?**
A: Query database: `SELECT * FROM messages WHERE to_agent='backend-engineer'`. Check Laravel logs: `storage/logs/laravel.log`. Test REST API with curl/Postman.

**Q: Can agents share files or only messages?**
A: Agents share the project workspace, so file operations work normally. Messages are for coordination/delegation only.

**Q: Is there a limit to message size?**
A: MySQL `TEXT` field supports up to 64KB. For larger content, use `MEDIUMTEXT` (16MB) or `LONGTEXT` (4GB) in migration.

**Q: Can I run multiple instances for different projects?**
A: Yes, each project has its own `.agents/` config. Deploy separate Laravel MCP servers or use different database schemas.

**Q: How do I migrate from PlatformPlatform's approach?**
A: 1) Keep `.claude/` folder structure, 2) Start Laravel MCP server, 3) Replace `developer-cli agent-host` with `agent-host` Python script, 4) Update system prompts to use new MCP tools.

---

## Document History

| Version | Date | Author | Changes |
|---------|------|--------|---------|
| 1.0 | 2025-10-30 | System Architect | Initial PRD |
| 2.0 | 2025-10-30 | System Architect | Updated with Laravel MCP implementation details |

---

**Approval Status:** ✅ Ready for Implementation

**Next Steps:**
1. Set up Laravel 12.x project with `laravel/mcp` package
2. Create database migrations for `agents` and `messages` tables
3. Implement MCP tools: `SendMessageTool`, `SendResponseTool`, `RegisterAgentTool`
4. Create REST API endpoints for agent host polling
5. Build Python agent host manager script
6. Test end-to-end workflow with 2 agents
7. Document setup and usage

**Implementation Repository:** `https://github.com/your-org/multi-agent-mcp`

**Target Completion:** Phase 1 MVP in 3-4 days
