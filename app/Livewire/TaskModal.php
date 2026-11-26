<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Events\CommentPosted;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TaskModal extends Component
{
    /**
     * @var int
     */
    #[Locked]
    public int $activeTaskId = 0;

    /**
     * @var string
     */
    public string $taskTitle = '';

    /**
     * @var string
     */
    public string $taskDescription = '';

    /**
     * @var string
     */
    public string $taskStatus = '';

    /**
     * @var string
     */
    public string $taskPriority = '';

    /**
     * @var string
     */
    public string $taskCreatedBy = '';

    /**
     * @var string
     */
    public string $taskAssignedTo = '';

    /**
     * @var array<int|string, string>
     */
    public array $statuses = [];

    /**
     * @var bool
     */
    public bool $canEdit = false;

    /**
     * @var string
     */
    public string $comment = '';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $comments = [];

    /**
     * @var string
     */
    public string $editTitle = '';

    /**
     * @var string
     */
    public string $editDescription = '';

    /**
     * @var string
     */
    public string $editPriority = 'low';

    /**
     * @var int|null
     */
    public ?int $editAssignedTo = null;

    /**
     * @var bool
     */
    public bool $isEditing = false;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $editTeamMembers = [];

    /**
     * Populate the edit-form properties from a task.
     *
     * @param Task $task
     *
     * @return void
     */
    protected function loadEditData(Task $task): void
    {
        $this->editTitle = $task->title;
        $this->editDescription = $task->description;
        $this->editPriority = $task->priority->value;
        $this->editAssignedTo = $task->assigned_to;
        $this->editTeamMembers = $task->sprint->project->team()->get(['id', 'first_name', 'last_name'])->toArray();
    }

    /**
     * Load the task data into the modal.
     *
     * @param int $taskId
     *
     * @return void
     */
    public function openTask(int $taskId): void
    {
        $task = Task::with('sprint.project')->find($taskId);

        if (!$task) {
            $this->dispatch('notify', message: __('That task no longer exists in our records.'), type: 'error');

            return;
        }

        $this->authorize('view', $task->sprint->project);

        $this->activeTaskId = $taskId;
        $this->comments = Comment::where('task_id', $taskId)
            ->with(['comment_by:id,first_name,last_name,image'])
            ->latest()
            ->get()
            ->toArray();

        $this->canEdit = Gate::inspect('update', $task->sprint->project)->allowed();

        if ($this->canEdit) {
            $this->loadEditData($task);
        }
    }

    /**
     * Handle a new comment for a task in real time.
     *
     * @return void
     */
    public function handleNewComment(): void
    {
        $task = Task::with('sprint.project')->find($this->activeTaskId);

        if (!$task) {
            $this->dispatch('notify', message: __('That task no longer exists in our records.'), type: 'error');

            return;
        }

        $this->authorize('view', $task->sprint->project);

        $this->validate([
            'comment' => 'required|string',
        ]);

        $comment = Comment::create([
            'content' => trim($this->comment),
            'task_id' => $task->id,
            'created_by' => Auth::id(),
        ])->load(['comment_by:id,first_name,last_name,image']);

        array_unshift($this->comments, $comment->toArray());

        CommentPosted::dispatch($comment);
        $this->reset('comment');
    }

    /**
     * Change the active task's status.
     *
     * @param int $statusId
     *
     * @return void
     */
    public function changeTaskStatus(int $statusId): void
    {
        $task = Task::with('sprint.project')->find($this->activeTaskId);

        if (!$task) {
            $this->dispatch('notify', message: __('That task no longer exists in our records.'), type: 'error');

            return;
        }

        $this->authorize('view', $task->sprint->project);

        $status = $task->sprint->project->statuses()->whereKey($statusId)->first();

        if (!$status) {
            $this->dispatch('notify', message: __('The selected status is invalid.'), type: 'error');

            return;
        }

        $task->update(['status_id' => $status->id]);

        $this->taskStatus = $status->status;

        $this->dispatch('refresh')->to(ProjectDetails::class);
    }

    /**
     * Reveal the edit form.
     *
     * @return void
     */
    public function startEditing(): void
    {
        $task = Task::with('sprint.project')->find($this->activeTaskId);

        if (!$task) {
            $this->dispatch('notify', message: __('That task no longer exists in our records.'), type: 'error');
            return;
        }

        $this->authorize('update', $task->sprint->project);
        $this->loadEditData($task);
        $this->isEditing = true;
    }

    /**
     * Update the task with edited data.
     *
     * @return void
     */
    public function updateTask(): void
    {
        $task = Task::with('sprint.project')->find($this->activeTaskId);

        if (!$task) {
            return;
        }

        $this->authorize('update', $task->sprint->project);

        $validated = $this->validate([
            'editTitle' => ['required', 'string', 'max:255'],
            'editDescription' => ['required', 'string'],
            'editPriority' => ['required', 'string', 'in:low,medium,high,critical'],
            'editAssignedTo' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $task->update([
            'title' => $validated['editTitle'],
            'description' => $validated['editDescription'],
            'priority' => $validated['editPriority'],
            'assigned_to' => $validated['editAssignedTo'],
        ]);

        $this->dispatch('notify', message: __('Task updated successfully!'), type: 'success');
        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->isEditing = false;
    }

    /**
     * Delete the task.
     *
     * @return void
     */
    public function deleteTask(): void
    {
        $task = Task::with('sprint.project')->find($this->activeTaskId);

        if (!$task) {
            return;
        }

        $this->authorize('delete', $task->sprint->project);

        $task->delete();

        $this->dispatch('notify', message: __('Task deleted successfully!'), type: 'success');
        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->dispatch('close-modal', name: 'task-details');
    }

    /**
     * Cancel editing.
     *
     * @return void
     */
    public function cancelEdit(): void
    {
        $task = Task::find($this->activeTaskId);

        if ($task && $this->canEdit) {
            $this->loadEditData($task);
        }

        $this->isEditing = false;
        $this->resetValidation(['editTitle', 'editDescription', 'editPriority', 'editAssignedTo']);
    }

    /**
     * Define custom validation messages for properties.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'comment.required' => __('You cannot leave an empty comment.'),
            'activeTaskId.exists' => __('That task no longer exists in our records.'),
            'editTitle.required' => __('The task title is required.'),
            'editTitle.max' => __('The task title may not be greater than 255 characters.'),
            'editDescription.required' => __('The task description is required.'),
            'editPriority.required' => __('The task priority is required.'),
            'editAssignedTo.exists' => __('The selected user is invalid.'),
        ];
    }

    /**
     * Render the task modal component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.task-modal');
    }
}