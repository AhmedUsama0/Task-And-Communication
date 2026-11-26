<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use App\Models\Task;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Illuminate\View\View;

class Search extends Component
{
    /**
     * @var string
     */
    public string $query;

    /**
     * Get task and project search results from the user's projects.
     *
     * @return Collection
     */
    #[Computed]
    public function results(): Collection
    {
        $userId = Auth::id();

        if ($userId === null) {
            return new Collection();
        }

        $taskResults = new Collection();

        try {
            $taskResults = Task::search($this->query)
                ->query(function ($query) use ($userId) {
                    return $query
                        ->whereHas('project.team', fn ($teamQuery) => $teamQuery->whereKey($userId))
                        ->with([
                            'assignedTo:id,first_name,last_name,image',
                            'createdBy:id,first_name,last_name,image',
                            'status:id,status',
                            'project:projects.id,projects.title',
                            'project.statuses:id,status',
                        ]);
                })
                ->get();
        } catch (Exception $exception) {
            Log::error(sprintf('Task search failed in %s: %s', __CLASS__, $exception->getMessage()));
        }

        $projectResults = new Collection();

        try {
            $projectResults = Project::search($this->query)
                ->query(fn ($query) => $query
                    ->whereHas('team', fn ($teamQuery) => $teamQuery->whereKey($userId))
                    ->with('team:id,first_name,last_name,image'))
                ->get();
        } catch (Exception $exception) {
            Log::error(sprintf('Project search failed in %s: %s', __CLASS__, $exception->getMessage()));
        }

        return $taskResults->concat($projectResults);
    }

    /**
     * Render the search component.
     *
     * @return View
     */
    public function render()
    {
        return view('livewire.components.search');
    }
}
