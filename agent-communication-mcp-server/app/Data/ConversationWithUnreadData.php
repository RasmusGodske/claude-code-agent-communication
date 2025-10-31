<?php

namespace App\Data;

use App\Models\Conversation;
use App\Models\Message;
use Spatie\LaravelData\Data;

class ConversationWithUnreadData extends Data
{
    public function __construct(
        public Conversation $conversation,
        public int $unread_count,
        public ?Message $last_message = null,
    ) {}
}
