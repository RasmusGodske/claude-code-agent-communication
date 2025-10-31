<?php

namespace App\Data\Inertia;

use App\Models\Conversation;
use App\Models\Message;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Conversation list item for dashboard display
 *
 * @property Conversation $conversation The conversation details
 * @property int $message_count Total number of messages
 * @property Message|null $last_message The most recent message
 */
#[TypeScript()]
class ConversationListItemData extends Data
{
    public function __construct(
        #[Required]
        public Conversation $conversation,

        #[Required]
        #[IntegerType]
        public int $message_count,

        #[Nullable]
        public ?Message $last_message,
    ) {}

    public static function fromModel(Conversation $conversation): self
    {
        $lastMessage = $conversation->messages->first();

        return new self(
            conversation: $conversation,
            message_count: $conversation->messages_count ?? 0,
            last_message: $lastMessage,
        );
    }
}
