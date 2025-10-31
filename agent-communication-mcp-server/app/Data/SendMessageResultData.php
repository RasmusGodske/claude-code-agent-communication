<?php

namespace App\Data;

use App\Models\Conversation;
use App\Models\Message;
use Spatie\LaravelData\Data;

class SendMessageResultData extends Data
{
    public function __construct(
        public Message $message,
        public Conversation $conversation,
        public ?Message $response = null,
        public bool $timedOut = false,
    ) {}
}
