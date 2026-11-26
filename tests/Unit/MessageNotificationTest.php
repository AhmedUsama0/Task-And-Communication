<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\MessageNotification;
use Illuminate\Broadcasting\PrivateChannel;
use PHPUnit\Framework\TestCase;

class MessageNotificationTest extends TestCase
{
    public function test_it_broadcasts_to_the_recipient_with_the_sender_details(): void
    {
        $event = new MessageNotification(
            conversationId: 12,
            recipientId: 8,
            senderId: 3,
            senderName: 'Alex',
        );

        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame('private-user-8', $channels[0]->name);
        $this->assertSame([
            'conversation_id' => 12,
            'sender_id' => 3,
            'sender_name' => 'Alex',
        ], $event->broadcastWith());
    }
}
