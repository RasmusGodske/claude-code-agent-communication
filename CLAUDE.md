# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a **Multi-Agent MCP Communication System** built with Laravel 12.x and Vue 3. The project enables multiple Claude Code agents to communicate and collaborate asynchronously through a Model Context Protocol (MCP) server. The system is designed to be project-agnostic, providing infrastructure for inter-agent messaging while keeping project-specific logic separate.

**Deployment Model:**
- Packaged as a **lightweight, standalone Docker container**
- Runs independently in development environments without external dependencies
- Multiple Claude Code instances connect to this container to send/receive messages
- No PostgreSQL, MySQL, or Redis required

**Technology Stack:**
- Backend: Laravel 12.x (PHP 8.3+)
- Frontend: Vue 3 + Inertia.js + TypeScript (dashboard - secondary priority)
- Styling: Tailwind CSS 4.x
- Build: Vite 6.x
- Database: **SQLite** (lightweight, self-contained)
- MCP Package: `laravel/mcp` (official Laravel package)
- Environment: Laravel Sail (Docker-based)

## Important: Laravel Sail Environment

**This project uses Laravel Sail.** All commands must be run through `./vendor/bin/sail`:

```bash
# PHP/Artisan commands
./vendor/bin/sail artisan [command]
./vendor/bin/sail php [script]

# Composer commands
./vendor/bin/sail composer [command]

# NPM commands (runs inside container)
./vendor/bin/sail npm [command]

# Database commands
./vendor/bin/sail mysql
./vendor/bin/sail psql
```

**Alias for convenience:** You can alias `sail` in your shell:
```bash
alias sail='./vendor/bin/sail'
```

## Common Development Commands

### Starting Development
```bash
# Start all services (Laravel server, queue, logs, Vite)
./vendor/bin/sail composer dev

# Start with SSR support
./vendor/bin/sail composer dev:ssr

# Alternative: Start Sail containers first, then run services
./vendor/bin/sail up -d
./vendor/bin/sail artisan serve
./vendor/bin/sail artisan queue:listen --tries=1
./vendor/bin/sail artisan pail --timeout=0
./vendor/bin/sail npm run dev
```

### Building
```bash
# Build frontend assets
./vendor/bin/sail npm run build

# Build with SSR support
./vendor/bin/sail npm run build:ssr
```

### Testing
```bash
# Run all tests
./vendor/bin/sail composer test
# or
./vendor/bin/sail artisan test

# Run specific test file
./vendor/bin/sail artisan test tests/Feature/ExampleTest.php

# Run PHPUnit directly
./vendor/bin/sail test
```

### Code Quality
```bash
# Format PHP code (Laravel Pint)
./vendor/bin/sail composer format:php

# Format only modified files
./vendor/bin/sail composer format:php-dirty

# Format frontend code (Prettier)
./vendor/bin/sail npm run format

# Check formatting without changes
./vendor/bin/sail npm run format:check

# Lint frontend code (ESLint with auto-fix)
./vendor/bin/sail npm run lint
```

### Development Setup
```bash
# Generate IDE helper files, TypeScript definitions, and format code
./vendor/bin/sail composer dev-setup

# This runs:
# - php artisan typescript:transform --format
# - php artisan ide-helper:generate
# - php artisan ide-helper:models -W
# - php artisan ziggy:generate (for route types)
# - pint --dirty
# - npm run format
```

### Database
```bash
# Run migrations
./vendor/bin/sail artisan migrate

# Fresh database with seeders
./vendor/bin/sail artisan migrate:fresh --seed

# Access database CLI
./vendor/bin/sail mysql    # For MySQL
./vendor/bin/sail psql     # For PostgreSQL
```

### Docker/Sail Management
```bash
# Start containers
./vendor/bin/sail up -d

# Stop containers
./vendor/bin/sail down

# View logs
./vendor/bin/sail logs

# Shell access
./vendor/bin/sail shell

# Root shell access
./vendor/bin/sail root-shell
```

## Architecture

### Backend Structure

**Service Layer Architecture:**
- `app/Services/` - Business logic and reusable services
  - `AgentService.php` - Agent registration, lookup, heartbeat
  - `ConversationService.php` - Conversation management, participants
  - `MessageService.php` - Message sending, retrieval, blocking logic
- **📖 [Full Service Layer Documentation](./docs/SERVICE-LAYER.md)**
- **📖 [Service Quick Reference](./docs/SERVICE-QUICK-REFERENCE.md)**

**Key Architectural Principle:**
> MCP Tools and API Controllers are **thin adapters** that use services for all business logic. Services return type-safe DTOs and can be reused across MCP tools, API controllers, and the future dashboard.

**Spatie Laravel Data Integration:**
- `app/Data/` - Data Transfer Objects using `spatie/laravel-data`
- `app/Data/Inertia/` - Inertia-specific data objects for frontend props
- `app/TypescriptTransformers/` - Custom transformers for TypeScript type generation

**Key Patterns:**
- Uses Spatie Laravel Data for type-safe data transfer between backend and frontend
- TypeScript types are automatically generated from PHP classes using `spatie/laravel-typescript-transformer`
- Ziggy provides Laravel routes in TypeScript with full type safety
- Service layer separates business logic from presentation (MCP tools, controllers)
- All database operations go through services, never directly in tools/controllers

### Frontend Structure

**Resources Location:** `resources/js/`

**Key Directories:**
- `pages/` - Inertia.js page components (routed pages)
- `layouts/` - Page layout wrappers
- `components/` - Reusable Vue components
- `composables/` - Vue composition API functions
- `lib/` - Utility functions
- `types/` - TypeScript type definitions

**UI Components:**
- Uses `reka-ui` component library (headless UI components)
- Styled with Tailwind CSS 4.x
- Icons from `lucide-vue-next`
- Class variance utilities with `class-variance-authority`

### Inertia.js Flow

1. Laravel routes return Inertia responses with data
2. Data is serialized using Spatie Data objects
3. TypeScript types are generated from PHP classes
4. Vue components receive strongly-typed props
5. Navigation between pages happens client-side without full page reloads

### MCP Server Implementation (Core Priority)

The project implements Laravel MCP tools for agent communication. This is the **primary functionality** of the system.

**Architecture:**
- `app/Mcp/` - MCP server and tool definitions
  - `AgentMessagingServer.php` - Main MCP server (stdio transport)
  - `Tools/` - Individual MCP tools (thin adapters using services)
- `app/Services/` - Business logic used by MCP tools
- `routes/ai.php` - MCP server registration
- `routes/api.php` - REST API endpoints for agent host polling
- Database tables: `agents`, `conversations`, `messages`, `conversation_participants`

**MCP Tools (for Claude Code agents):**
- `register_agent` - Register agent with server (tracks active agents)
- `list_agents` - List all registered agents
- `send_message` - Send message in conversation (auto-creates conversation, optionally blocks for response)
- `list_conversations` - List all conversations agent is participating in (with unread counts)
- `get_conversation_messages` - Retrieve message history from a conversation
- `mark_conversation_read` - Mark conversation as read (clears unread count)

**REST API Endpoints:**
- `GET /api/agents` - List all registered agents
- `POST /api/agents/{agentId}/heartbeat` - Update agent heartbeat

**Conversation-Based Message Flow:**
1. Tech-lead agent calls `send_message` with `participant_agent_ids: ['backend-engineer']`
2. System auto-creates conversation or finds existing conversation with same participants
3. Message is stored in conversation
4. If `wait_for_response: true`, tech-lead's call blocks until backend-engineer responds
5. Backend-engineer calls `list_conversations` → sees unread message
6. Backend-engineer calls `get_conversation_messages` → reads message
7. Backend-engineer calls `send_message` with `conversation_id` → sends response
8. Tech-lead's blocked call unblocks and returns backend-engineer's response

### Frontend Dashboard (Secondary Priority)

**Purpose:** Visualize agent communication for debugging and monitoring

**Features to implement:**
- View active agents and their status
- See message history between agents
- Monitor which agents are talking to whom
- Real-time updates of agent activity

This is **not the primary focus** - core messaging functionality takes precedence.

## Configuration Files

- `composer.json` - PHP dependencies and custom scripts
- `package.json` - Node dependencies and frontend scripts
- `vite.config.ts` - Vite build configuration
- `tsconfig.json` - TypeScript configuration
- `eslint.config.js` - ESLint rules
- `.prettierrc` - Prettier formatting rules
- `phpunit.xml` - PHPUnit test configuration
- `components.json` - UI component configuration
- `docker-compose.yml` - Sail/Docker service definitions

## Important Notes

### Type Safety
- Always run `./vendor/bin/sail composer dev-setup` after modifying Data classes to regenerate TypeScript types
- Use Spatie Data objects for all data passed to Inertia components
- Ziggy route helper provides type-safe routing in frontend code

### Database
- **Uses SQLite exclusively** for lightweight, self-contained deployment
- Database file: `database/database.sqlite`
- No external database server required (PostgreSQL/MySQL not used)
- Run migrations before testing: `./vendor/bin/sail artisan migrate`
- Message queue and agent registry stored in SQLite tables

### Code Style
- PHP follows PSR-12 via Laravel Pint
- Frontend uses Prettier with Tailwind plugin for class sorting
- ESLint enforces TypeScript and Vue best practices
- Husky runs pre-commit hooks for formatting

### SSR Support
- Project supports Server-Side Rendering with Inertia.js
- Build SSR bundle with `./vendor/bin/sail npm run build:ssr`
- Run SSR server with `./vendor/bin/sail artisan inertia:start-ssr`
- Use `./vendor/bin/sail composer dev:ssr` for SSR development mode

### MCP Integration
The system is designed to run as an MCP server that Claude Code instances can connect to via stdio transport. Agent hosts poll the REST API for messages while Claude Code agents use MCP tools to send messages.

### Docker/Sail Environment
- All commands run inside Docker containers via Sail
- Services defined in `docker-compose.yml`
- **Standalone deployment** - no external database or Redis containers needed
- Port mappings: Expose MCP server (stdio) and REST API (HTTP)
- Container should be lightweight and portable

### MCP Server Connection
Claude Code instances connect to this container via:
- **MCP Protocol (stdio):** `docker exec -i <container> php artisan mcp:serve agent-messaging`
- **REST API (HTTP):** `http://localhost:<port>/api/*` for agent host managers

Configure in `~/.config/Claude/claude_desktop_config.json`:
```json
{
  "mcpServers": {
    "agent-messaging": {
      "command": "docker",
      "args": ["exec", "-i", "<container-name>", "php", "artisan", "mcp:serve", "agent-messaging"]
    }
  }
}
```
