<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserObserver
{
    /**
     * Handle the User "updated" event.
     *
     * @param User $user
     *
     * @return void
     */
    public function updated(User $user): void
    {
        if (! $user->wasChanged()) {
            return;
        }

        $projects = $user->projects;
        foreach ($projects as $project) {
            Cache::tags(['project-' . $project->id])->flush();
        }

        if ($user->wasChanged(['first_name', 'last_name'])) {
            $userId = $user->id;
            $projectIds = $user->projects()->pluck('projects.id');

            DB::afterCommit(static function() use ($userId, $projectIds): void {
                if ($projectIds->isNotEmpty()) {
                    Project::query()
                        ->whereKey($projectIds)
                        ->chunkById(500, function($projects): void {
                            $projects->searchable();
                        });
                }

                Task::query()
                    ->where(function($query) use ($userId): void {
                        $query->where('created_by', $userId)
                            ->orWhere('assigned_to', $userId);
                    })
                    ->chunkById(500, function($tasks): void {
                        $tasks->searchable();
                    });
            });
        }
    }

    /**
     * Handle the User "deleted" event.
     *
     * @param User $user
     *
     * @return void
     */
    public function deleted(User $user): void
    {
        foreach ($user->projects as $project) {
            Cache::tags(['project-' . $project->id])->flush();
        }
    }
}
