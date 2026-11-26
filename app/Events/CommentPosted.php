<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Comment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentPosted implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    // Define the queue for the job to be placed which is created from this event
    public $broadcastQueue = 'comments';

    /**
     * CommentPosted constructor.
     */
    public function __construct(public Comment $comment) {}

    /**
     * Broadcast the dispatched event to the private channel for the task.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('task-'.$this->comment->task_id),
        ];
    }

    /**
     * Use a stable event name for the Echo listener.
     */
    public function broadcastAs(): string
    {
        return 'comment.posted';
    }

    /**
     * Send only the comment data required by the task modal.
     */
    public function broadcastWith(): array
    {
        $commenter = $this->comment->comment_by;

        return [
            'comment' => [
                'id' => $this->comment->id,
                'task_id' => $this->comment->task_id,
                'content' => $this->comment->content,
                'created_by' => $this->comment->created_by,
                'comment_by' => [
                    'id' => $commenter->id,
                    'first_name' => $commenter->first_name,
                    'last_name' => $commenter->last_name,
                    'image' => $commenter->image,
                ],
            ],
        ];
    }
}
