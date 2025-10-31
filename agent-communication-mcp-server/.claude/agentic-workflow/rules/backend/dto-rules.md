# DTO Rules for Backend Engineers

## Core Principle: Avoid Unnecessary Abstraction

**Default Behavior:** Use Eloquent models directly in Inertia responses unless there's a compelling reason not to.

## When NOT to Create Dedicated Data Classes

❌ **DO NOT create dedicated Data classes when:**

1. **The model already provides the needed data structure**
   - If you're just passing an Agent model to the frontend, use the Agent model directly
   - Eloquent models serialize cleanly to JSON and TypeScript types can be generated from them

2. **You're simply adding a count or relationship**
   - Use `withCount()` on the model query instead of creating a wrapper Data class
   - Example: `Agent::withCount('conversations')->get()` - just use the Agent model

3. **An existing Data class can be reused**
   - Before creating `AgentListItemData`, check if `AgentData` or the `Agent` model itself works
   - Reuse is always better than duplication

4. **The transformation is trivial**
   - If the only difference is date formatting or excluding one field, use API resources or model `$hidden`/`$appends` instead

## When TO Create Dedicated Data Classes

✅ **DO create dedicated Data classes when:**

1. **Complex transformation is required**
   - Aggregating data from multiple models
   - Performing calculations or business logic
   - Reshaping data in a non-trivial way

2. **Strong type validation is needed**
   - When you need strict validation rules beyond what the model provides
   - When frontend needs guarantees about data shape

3. **The shape is significantly different from the model**
   - Creating summary views that combine multiple sources
   - Nested structures that don't match database relationships

4. **Reusing across multiple contexts**
   - A Data class that's used by multiple controllers/tools
   - Example: `ConversationWithUnreadData` is used by both MCP tools and controllers

## Preferred Patterns

### ✅ Good: Use models directly

```php
public function index()
{
    $agents = Agent::withCount('conversations')
        ->orderBy('agent_id')
        ->get();

    return Inertia::render('Agents/Index', [
        'agents' => $agents,
    ]);
}
```

### ✅ Good: Reuse existing Data classes

```php
public function show(string $agentId)
{
    $agent = Agent::where('agent_id', $agentId)->firstOrFail();

    $conversations = $agent->conversations()
        ->with(['participants', 'messages' => fn($q) => $q->latest()->limit(1)])
        ->withCount('messages')
        ->get()
        ->map(fn($conv) => ConversationListItemData::fromModel($conv));

    return Inertia::render('Agents/Show', [
        'agent' => $agent,
        'conversations' => $conversations,
    ]);
}
```

### ❌ Bad: Creating unnecessary wrapper Data classes

```php
// DON'T DO THIS - AgentListItemData is unnecessary
public function index()
{
    $agents = Agent::withCount('conversations')
        ->get()
        ->map(fn($agent) => AgentListItemData::fromModel($agent)); // Wasteful!

    return Inertia::render('Agents/Index', ['agents' => $agents]);
}
```

## Guidelines for Inertia Props

1. **Default to models** - Pass Eloquent models directly to Inertia
2. **Use relationships** - Eager load with `with()` and `withCount()` instead of creating Data classes
3. **Reuse Data classes** - If a Data class exists that fits, use it
4. **Only create new Data classes** when transformation is non-trivial

## TypeScript Type Generation

- Eloquent models automatically generate TypeScript types via IDE helper
- Data classes generate types via `spatie/laravel-typescript-transformer`
- Both approaches work - prefer the simpler one (models) unless you need Data class features

## Review Checklist

Before creating a new Data class, ask:

- [ ] Can I use the model directly?
- [ ] Can I reuse an existing Data class?
- [ ] Is the transformation complex enough to justify a new class?
- [ ] Will this Data class be reused in multiple places?

If you answer "no" to most of these, you probably don't need a new Data class.
