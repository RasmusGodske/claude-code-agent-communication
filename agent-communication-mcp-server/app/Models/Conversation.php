<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $title
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ConversationParticipant> $conversationParticipants
 * @property-read int|null $conversation_participants_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Message> $messages
 * @property-read int|null $messages_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Agent> $participants
 * @property-read int|null $participants_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Conversation whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Conversation extends Model
{
    protected $fillable = [
        'title',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at', 'asc');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'conversation_participants')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function conversationParticipants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function hasUnreadMessagesFor(Agent $agent): bool
    {
        $participant = $this->conversationParticipants()
            ->where('agent_id', $agent->id)
            ->first();

        if (! $participant) {
            return false;
        }

        $lastReadAt = $participant->last_read_at;

        if (! $lastReadAt) {
            return $this->messages()->exists();
        }

        return $this->messages()
            ->where('created_at', '>', $lastReadAt)
            ->where('agent_id', '!=', $agent->id)
            ->exists();
    }

    public function getUnreadCountFor(Agent $agent): int
    {
        $participant = $this->conversationParticipants()
            ->where('agent_id', $agent->id)
            ->first();

        if (! $participant) {
            return 0;
        }

        $lastReadAt = $participant->last_read_at;

        if (! $lastReadAt) {
            return $this->messages()->where('agent_id', '!=', $agent->id)->count();
        }

        return $this->messages()
            ->where('created_at', '>', $lastReadAt)
            ->where('agent_id', '!=', $agent->id)
            ->count();
    }
}
