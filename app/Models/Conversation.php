<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [];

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
        return $this->belongsToMany(User::class, 'conversation_participants');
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
}
