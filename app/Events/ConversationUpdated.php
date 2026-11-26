<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create an event describing a conversation membership change.
     *
     * @param int $conversationId
     * @param string $actionType
     * @param int|null $affectedUserId
     * @return void
     */
    public function __construct(
        public int $conversationId,
        public string $actionType,
        public ?int $affectedUserId = null
    ) {}

    /**
     * Get the private channel for the updated conversation.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation-'.$this->conversationId),
        ];
    }

    /**
     * Get the membership-change payload to broadcast.
     *
     * @return array<string, int|string|null>
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'action_type' => $this->actionType,
            'affected_user_id' => $this->affectedUserId,
        ];
    }
}
