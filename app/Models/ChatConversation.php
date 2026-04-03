<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'name', 'department', 'created_by'];

    // --- Relationships ---

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_participants')
            ->withPivot('last_read_at', 'is_admin_observer')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    // --- Scopes ---

    public function scopeForUser($query, $userId)
    {
        return $query->whereHas('participants', fn($q) => $q->where('user_id', $userId));
    }

    /**
     * Scope to append unread_count for a specific user using a subquery.
     */
    public function scopeWithUnreadCount($query, $userId)
    {
        return $query->addSelect(['unread_count_sub' => ChatMessage::selectRaw('count(*)')
            ->whereColumn('chat_conversation_id', 'chat_conversations.id')
            ->where('sender_id', '!=', $userId)
            ->where(function ($q) use ($userId) {
                $q->whereRaw('created_at > (SELECT last_read_at FROM chat_participants WHERE chat_conversation_id = chat_conversations.id AND user_id = ? LIMIT 1)', [$userId])
                  ->orWhereRaw('(SELECT last_read_at FROM chat_participants WHERE chat_conversation_id = chat_conversations.id AND user_id = ? LIMIT 1) IS NULL', [$userId]);
            })
        ]);
    }

    // --- Helpers ---

    public function getOtherParticipants($userId)
    {
        return $this->participants->where('id', '!=', $userId);
    }

    public function unreadCountFor($userId): int
    {
        // This is the old slow version; controller should now use the scope property 'unread_count_sub'
        $participant = $this->participants()->where('user_id', $userId)->first();
        if (!$participant || !$participant->pivot->last_read_at) {
            return $this->messages()->where('sender_id', '!=', $userId)->count();
        }
        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('created_at', '>', $participant->pivot->last_read_at)
            ->count();
    }
}
