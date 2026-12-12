<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\TaskPriority;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CreateTask extends Component
{
    /**
     * @var int
     */
    public int $sprintId = 0;

    /**
     * @var string
     */
    public string $title = '';

    /**
     * @var string
     */
    public string $description = '';

    /**
     * @var string
     */
    public string $priority = TaskPriority::Low->value;

    /**
     * @var int|null
     */
    public ?int $status_id = null;

    /**
     * @var int|null
     */
    public ?int $assignedTo = null;

    /**
     * @var Collection
     */
    public Collection $statuses;

    /**
     * @var Collection
     */
    public Collection $teamMembers;

    /**
     * CreateTask constructor.
     *
     * @param Collection $statuses
     * @param Collection $teamMembers
     */
    public function mount(?Collection $statuses, ?Collection $teamMembers): void
    {
        $this->statuses = $statuses;
        $this->teamMembers = $teamMembers;
    }

    /**
     * Get the validation rules.
     *
     * @param int $projectId
     *
     * @return array
     */
    protected function rules(int $projectId): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'status_id' => [
                'required',
                'integer',
                Rule::exists('project_status', 'status_id')->where('project_id', $projectId)
            ],
            'assignedTo' => [
                'nullable',
                'integer',
                Rule::exists('project_team', 'user_id')->where('project_id', $projectId)
            ],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => __('The task title is required.'),
            'title.max' => __('The task title may not be greater than 255 characters.'),
            'description.required' => __('The task description is required.'),
            'priority.required' => __('The task priority is required.'),
            'status_id.required' => __('The task status is required.'),
            'status_id.exists' => __('The selected status is invalid.'),
            'assignedTo.exists' => __('The selected user is invalid.')
        ];
    }

    /**
     * Create a new task.
     *
     * @return void
     */
    public function createTask(): void
    {
        $sprint = $this->canCreateTask();

        if (! $sprint) {
            return;
        }

        $validated = $this->validate($this->rules($sprint->project_id));

        Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status_id' => $validated['status_id'],
            'assigned_to' => $validated['assignedTo'],
            'sprint_id' => $this->sprintId,
            'created_by' => Auth::id(),
        ]);

        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->dispatch('notify', message: __('The task is created successfully!'), type: 'success');
        $this->dispatch('close-modal', name: 'create-task');
        $this->reset('title', 'description', 'priority', 'status_id', 'assignedTo');
        $this->resetValidation();
    }

    /**
     * Check whether the authenticated user can create a task in the sprint.
     *
     * @return Sprint|null
     */
    private function canCreateTask(): ?Sprint
    {
        if (! $this->sprintId) {
            $this->dispatch(
                'notify',
                message: __('Something went wrong. Please refresh the page and try again. If problem persisted please contact the support.'),
                type: 'error'
            );

            Log::error(sprintf('sprintId is not set in %s (sprintId: %s)', __CLASS__, $this->sprintId ?? 'null'));

            return null;
        }

        $sprint = Sprint::with('project')->find($this->sprintId);

        if (! $sprint || ! $sprint->project) {
            $this->dispatch(
                'notify',
                message: __('Something went wrong. Please refresh the page and ensure the sprint and project owns this task stil exist'),
                type: 'error'
            );

            Log::error(sprintf('sprint or project dont exist in %s (sprintId: %s)', __CLASS__, $this->sprintId ?? 'null'));

            return null;
        }

        if (! Gate::allows('update', $sprint->project)) {
            $this->dispatch(
                'notify',
                message: __('You do not have permission to create tasks in this sprint.'),
                type: 'error'
            );

            return null;
        }

        return $sprint;
    }

    /**
     * Render the create task component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.create-task');
    }
}
