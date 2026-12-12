<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserTyping implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @var string
     */
    public string $broadcastQueue = 'chats';

    /**
     * UserTyping constructor.
     *
     * @param int  $conversationId
     * @param int  $userId
     * @param bool $typing
     */
    public function __construct(
        public int $conversationId,
        public int $userId,
        public bool $typing,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation-' . $this->conversationId),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        $user = User::find($this->userId);

        return [
            'typing' => $this->typing,
            'user' => $user ? [
                'id' => $user->id,
                'first_name' => $user->first_name,
            ] : null,
        ];
    }
}
