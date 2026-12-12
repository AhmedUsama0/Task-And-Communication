<?php

declare(strict_types=1);

use App\Models\Task;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

// Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
//     return (int) $user->id === (int) $id;
// });

Broadcast::channel('task-{taskId}', function($user, $taskId) {
    $task = Task::with(['sprint:id,project_id'])->find($taskId);

    if (! $task) {
        return false;
    }

    $sprint = $task->sprint;

    if (! $sprint) {
        return false;
    }

    return DB::table('project_team')->where('project_id', $sprint->project_id)->where('user_id', $user->id)->exists();
});

// This checks if the user allowed to listen to the channel or not.
// Laravel echo sends a request to the private channel which trigger this logic inside.
Broadcast::channel('conversation-{conversationId}', function($user, $conversationId) {
    return $user->conversations()->where('conversations.id', $conversationId)->exists();
});

Broadcast::channel('user-{userId}', function($user, $userId) {
    return (int)$user->id === (int)$userId;
});
