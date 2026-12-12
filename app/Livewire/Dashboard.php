<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Dashboard extends Component
{
    use WithPagination;

    /**
     * @var array<string, int>
     */
    public array $data = [];

    /**
     * Retrieve tasks assigned to the current user in their projects.
     *
     * @return LengthAwarePaginator
     */
    #[Computed]
    public function tasks(): LengthAwarePaginator
    {
        return Auth::user()->assignedTasks()
            ->with([
                'status:id,status',
                'sprint:id,name,project_id',
                'sprint.project:id,title',
            ])
            ->orderByRaw("CASE priority WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(15);
    }

    /**
     * Retrieve the five nearest upcoming project deadlines and open sprint end dates.
     *
     * @return Collection
     */
    #[Computed]
    public function upcomingDeadlines(): Collection
    {
        $today = today()->toDateString();

        $projectDeadlines = Project::query()
            ->whereIn('projects.id', $this->userProjectsQuery()->select('projects.id'))
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', $today)
            ->orderBy('deadline')
            ->limit(5)
            ->get(['id', 'title', 'deadline'])
            ->map(static fn(Project $project): array => [
                'id' => 'project-' . $project->id,
                'project_id' => $project->id,
                'title' => $project->title,
                'description' => __('Project deadline'),
                'date' => (string)$project->deadline
            ]);

        $sprintDeadlines = Sprint::query()
            ->with('project:id,title')
            ->whereIn('project_id', $this->userProjectsQuery()->select('projects.id'))
            ->where('is_closed', false)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('end_date')
            ->limit(5)
            ->get(['id', 'name', 'project_id', 'end_date'])
            ->map(static fn(Sprint $sprint): array => [
                'id' => 'sprint-' . $sprint->id,
                'project_id' => $sprint->project_id,
                'title' => $sprint->name,
                'description' => __('Sprint ends') . ' · ' . $sprint->project->title,
                'date' => (string)$sprint->end_date,
            ]);

        return $projectDeadlines
            ->concat($sprintDeadlines)
            ->sortBy('date')
            ->take(5)
            ->values();
    }

    /**
     * Build a subquery from the authenticated user's project membership relationship.
     *
     * @return Builder
     */
    private function userProjectsQuery(): Builder
    {
        return Auth::user()->projects()->getQuery();
    }

    /**
     * Render the dashboard.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.dashboard');
    }
}
