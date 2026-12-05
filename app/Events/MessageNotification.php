<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageNotification implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public $broadcastQueue = 'chats';

    /**
     * Create a notification event for a conversation message.
     *
     * @param int $conversationId
     * @param int $recipientId
     * @param int $senderId
     * @param string $senderName
     */
    public function __construct(
        public int $conversationId,
        public int $recipientId,
        public int $senderId,
        public string $senderName
    ) {}

    /**
     * Get the channel the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('user-'.$this->recipientId)];
    }

    /**
     * Get the message-notification payload to broadcast.
     *
     * @return array<string, int|string>
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'sender_id' => $this->senderId,
            'sender_name' => $this->senderName,
        ];
    }
}
