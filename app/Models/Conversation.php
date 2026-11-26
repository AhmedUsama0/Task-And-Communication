<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConversationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = ['name', 'type', 'created_by'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => ConversationType::class,
    ];

    /**
     * Get the messages in the conversation.
     *
     * @return HasMany
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the users participating in the conversation.
     *
     * @return BelongsToMany
     */
    public function users(): BelongsToMany
    {
        // we use withPivot to get other non standard columns from the pivot table
        // because laravel many to many relationship can not get other non standard columns from the pivot table
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot('role', 'joined_at', 'last_read_at');
    }

    /**
     * Get the user who created the conversation.
     *
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the most recently created message in the conversation.
     *
     * @return HasOne
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Determine whether the conversation is a group conversation.
     *
     * @return bool
     */
    public function isGroup(): bool
    {
        return $this->type === ConversationType::Group;
    }

    /**
     * Determine whether the conversation is a direct conversation.
     *
     * @return bool
     */
    public function isDirect(): bool
    {
        return $this->type === ConversationType::Direct;
    }

    /**
     * Determine whether the given user participates in the conversation.
     *
     * @param int $userId
     * @return bool
     */
    public function isParticipant(int $userId): bool
    {
        return $this->users()->where('users.id', $userId)->exists();
    }

    /**
     * Determine whether the given user can administer the conversation.
     *
     * @param int $userId
     * @return bool
     */
    public function isAdmin(int $userId): bool
    {
        if ($this->created_by === $userId) {
            return true;
        }

        $participant = $this->users()->where('users.id', $userId)->first();
        return $participant && $participant->pivot->role === 'admin';
    }
}
