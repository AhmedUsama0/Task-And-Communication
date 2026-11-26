<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use Livewire\Component;
use Illuminate\Contracts\View\View;

class EditProject extends Component
{
    /**
     * @var Project|null
     */
    public ?Project $project = null;

    /**
     * @var string
     */
    public string $title = '';

    /**
     * @var string
     */
    public string $deadline = '';

    /**
     * @var bool
     */
    public bool $is_private = false;

    /**
     * @var array<string, mixed>
     */
    public array $newSprint = [
        'name' => '',
        'start_date' => '',
        'end_date' => '',
        'is_closed' => 0
    ];

    /**
     * EditProject constructor.
     */
    public function mount(): void
    {
        $this->title = $this->project->title;
        $this->deadline = $this->project->deadline;
        $this->is_private = $this->project->is_private;
    }

    /**
     * Get validation rules for project details.
     *
     * @return array<string, mixed>
     */
    protected function rulesForProjectDetails(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'is_private' => ['boolean'],
        ];
    }

    /**
     * Get validation rules for new sprint.
     *
     * @return array<string, mixed>
     */
    protected function rulesForNewSprint(): array
    {
        return [
            'newSprint.name' => ['required', 'string', 'max:255'],
            'newSprint.start_date' => ['required', 'date'],
            'newSprint.end_date' => ['required', 'date', 'after_or_equal:newSprint.start_date'],
            'newSprint.is_closed' => ['boolean'],
        ];
    }

    /**
     * Get validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => __('The project title is required.'),
            'title.max' => __('The project title may not exceed 255 characters.'),
            'deadline.date' => __('The deadline must be a valid date.'),
            'newSprint.name.required' => __('The sprint name is required.'),
            'newSprint.name.max' => __('The sprint name may not exceed 255 characters.'),
            'newSprint.start_date.required' => __('The sprint start date is required.'),
            'newSprint.start_date.date' => __('The sprint start date must be a valid date.'),
            'newSprint.end_date.required' => __('The sprint end date is required.'),
            'newSprint.end_date.date' => __('The sprint end date must be a valid date.'),
            'newSprint.end_date.after_or_equal' => __('The sprint end date must be after or equal to the start date.')
        ];
    }

    /**
     * Update the project's basic settings.
     *
     * @return void
     */
    public function updateProjectDetails(): void
    {
        $this->authorize('update', $this->project);

        $validated = $this->validate($this->rulesForProjectDetails());

        $this->project->update([
            'title' => $validated['title'],
            'deadline' => $validated['deadline'],
            'is_private' => $validated['is_private'],
        ]);

        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->dispatch('notify', type: 'success', message: __('Project details updated successfully.'));
    }

    /**
     * Add a new sprint to the project.
     *
     * @return void
     */
    public function addSprint(): void
    {
        $this->authorize('update', $this->project);

        $validated = $this->validate($this->rulesForNewSprint());

        $this->project->sprints()->create([
            'name' => $validated['newSprint']['name'],
            'start_date' => $validated['newSprint']['start_date'],
            'end_date' => $validated['newSprint']['end_date'],
            'is_closed' => $validated['newSprint']['is_closed'],
        ]);

        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->dispatch('notify', type: 'success', message: __('Sprint added successfully.'));
    }

    /**
     * Render the edit project component.
     * 
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.edit-project');
    }
}
