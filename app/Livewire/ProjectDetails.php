<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ProjectDetails extends Component
{
    /**
     * The reactive project data payload passed from the parent component.
     * Avoids full component destruction/re-creation when switching projects.
     * 
     * @var array<string, int>
     */
    #[Reactive]
    public array $data;

    /**
     * @var string
     */
    public string $searchQuery = '';

    /**
     * @var array<string, string>
     */
    protected $listeners = [
        'refresh' => '$refresh'
    ];

    /**
     * Get the current project instance based on the reactive project ID.
     * 
     * @return Project
     */
    #[Computed]
    public function project(): Project
    {
        $project = Project::findOrFail($this->data['project_id']);

        $this->authorize('view', $project);

        return $project;
    }

    /**
     * Determine if the authenticated user has administrative privileges for the project.
     * 
     * @return bool
     */
    #[Computed]
    public function canEdit(): bool
    {
        return $this->project->isAdmin(Auth::id());
    }

    /**
     * Retrieve the workflow statuses configured for this project, ordered by sort sequence.
     * 
     * @return Collection<int, \App\Models\Status>
     */
    #[Computed]
    public function statuses(): Collection
    {
        return $this->project
            ->statuses()
            ->select('id', 'status', 'sort_order')
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Retrieve the team members belonging to this project.
     * 
     * @return Collection<int, User>
     */
    #[Computed]
    public function teamMembers(): Collection
    {
        return Cache::tags(['project-' . $this->data['project_id']])
            ->remember('team_members_user_' . Auth::id(), 86400, function () {
                return $this->project
                    ->team()
                    ->select('id', 'first_name', 'last_name', 'image')
                    ->with(['conversations' => function ($query) {
                        $query->select('id')->whereHas('users', fn($q) => $q->where('id', Auth::id()));
                    }])
                    ->get()->map(function ($member) {
                        if ($member->id === Auth::id()) {
                            $member->setRelation('conversations', collect());
                        }

                        return $member;
                    });
            });
    }

    /**
     * Retrieve all sprints associated with the project.
     * 
     * @return Collection<int, \App\Models\Sprint>
     */
    #[Computed]
    public function sprints(): Collection
    {
        return $this->project
            ->sprints()
            ->select('id', 'name', 'start_date', 'end_date', 'is_closed')
            ->with([
                'tasks:id,title,description,sprint_id,assigned_to,created_by,status_id,priority',
                'tasks.assignedTo:id,first_name,last_name,image',
                'tasks.createdBy:id,first_name,last_name,image',
                'tasks.status:id,status',
            ])->get()->map(function ($sprint) {
            $sprint->setRelation('tasks', $sprint->tasks->groupBy('status.status'));

            return $sprint;
        });
    }

    /**
     * Perform a searchable lookup for users matching the current search input string.
     *
     * @return Collection<int, User>|null
     */
    #[Computed]
    public function searchResults(): ?Collection
    {
        if (strlen($this->searchQuery) < 2) {
            return null;
        }

        return User::search($this->searchQuery)
            ->query(fn ($query) => $query
                ->select('id', 'first_name', 'last_name', 'image')
                ->whereDoesntHave('projects', fn ($projects) => $projects->whereKey($this->project->id)))
            ->get();
    }

    /**
     * Attach a new user to the project team.
     * 
     * @param int $userId
     * 
     * @return void
     */
    public function addTeamMember(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->authorize('manageMembers', $this->project);

        if (!$this->project->team()->where('users.id', $userId)->exists()) {
            $this->project->team()->attach($userId, ['role' => 'member']);
            $this->project->syncSearchIndexAfterCommit();
            Cache::tags(['project-' . $this->project->id])->flush();
        }

        $this->searchQuery = '';
    }

    /**
     * Remove a user from the project team.
     * 
     * @param int $userId
     * 
     * @return void
     */
    public function removeTeamMember(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->authorize('manageMembers', $this->project);
        $projectId = $this->project->id;

        DB::transaction(function () use ($userId, $projectId): void {
            $this->project->team()->detach($userId);

            $tasks = Task::query()
                ->whereHas('sprint', static function ($query) use ($projectId): void {
                    $query->where('project_id', $projectId);
                })
                ->where('assigned_to', $userId);
            $taskIds = (clone $tasks)->pluck('id');

            $tasks->update(['assigned_to' => null]);

            if ($taskIds->isNotEmpty()) {
                DB::afterCommit(static function () use ($taskIds): void {
                    foreach ($taskIds->chunk(500) as $taskIdChunk) {
                        Task::whereKey($taskIdChunk)->get()->searchable();
                    }
                });
            }

            $this->project->syncSearchIndexAfterCommit();
        });

        // Flush the project's Redis cache tag to immediately reflect the removed member
        Cache::tags(['project-' . $this->project->id])->flush();
        $this->dispatch('notify', message: __('The member is deleted successfuly'), type: 'success');
    }

    /**
     * Render the project details component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.project-details');
    }
}
