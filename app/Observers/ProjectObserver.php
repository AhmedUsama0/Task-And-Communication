<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Project;
use App\Models\Task;

/**
 * The current title update runs outside a transaction, so after-commit handling
 * is unnecessary. ShouldHandleEventsAfterCommit would defer every handler in this
 * observer, including methods added later(saved,deleted..etc), not just updated(). Use it only if all
 * handlers should wait for their transaction to commit. For nested transactions,
 * handlers run only after the outermost transaction commits.
 */
class ProjectObserver
{
    /**
     * Reindex tasks when the project title changes because each task's searchable
     * document includes its project title. Scout reindexes the changed model, but
     * does not automatically reindex related models, so we use observer to handle that.
     *
     * @param Project $project
     *
     * @return void
     */
    public function updated(Project $project): void
    {
        if (! $project->wasChanged('title')) {
            return;
        }

        Task::query()
            ->whereHas('project', fn($query) => $query->whereKey($project->id))
            // Run one job per chunk(500 task)
            ->chunkById(500, function($tasks): void {
                $tasks->searchable();
            });
    }
}
