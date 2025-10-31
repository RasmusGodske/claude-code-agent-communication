<?php

namespace App\Data\Http\Controllers\Api\AgentController;

use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Represents an agent in API responses
 *
 * @property string $agent_id The unique agent identifier
 * @property string $name The agent's human-readable name
 * @property string|null $description Optional description of the agent's role
 * @property string $status The agent's current status (active/inactive)
 * @property string|null $last_heartbeat_at Last heartbeat timestamp
 * @property string|null $created_at Creation timestamp
 * @property string|null $updated_at Last update timestamp
 */
#[TypeScript()]
class AgentData extends Data
{
    public function __construct(
        #[Required]
        #[StringType]
        public string $agent_id,

        #[Required]
        #[StringType]
        public string $name,

        #[Nullable]
        #[StringType]
        public ?string $description = null,

        #[Required]
        #[StringType]
        public string $status = 'active',

        #[Nullable]
        #[StringType]
        public ?string $last_heartbeat_at = null,

        #[Nullable]
        #[StringType]
        public ?string $created_at = null,

        public Optional|null|string $updated_at = new Optional,
    ) {}

    public static function messages(): array
    {
        return [
            'agent_id.required' => 'The agent ID is required.',
            'agent_id.string' => 'The agent ID must be a string.',
            'name.required' => 'The agent name is required.',
            'name.string' => 'The agent name must be a string.',
            'status.required' => 'The agent status is required.',
            'status.string' => 'The agent status must be a string.',
        ];
    }
}
