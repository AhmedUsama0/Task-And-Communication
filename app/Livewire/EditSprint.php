<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Sprint;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EditSprint extends Component
{
    /**
     * @var int|null
     */
    public ?int $sprintId = null;

    /**
     * @var string
     */
    public string $name = '';

    /**
     * @var string
     */
    public string $startDate = '';

    /**
     * @var string
     */
    public string $endDate = '';

    /**
     * @var bool
     */
    public bool $isClosed = false;

    /**
     * Update the sprint record with validated form data.
     *
     * @return void
     */
    public function updateSprint(): void
    {
        $this->validate();

        $sprint = Sprint::find($this->sprintId);

        if (!$sprint) {
            $this->dispatch('notify', type: 'error', message: __('The sprint no longer exists.'));
            $this->reset();

            return;
        }

        $this->authorize('update', $sprint->project);

        $sprint->update([
            'name' => $this->name,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'is_closed' => $this->isClosed,
        ]);

        $this->dispatch('close-modal', name: 'edit-sprint');
        $this->dispatch('notify', message: __('Sprint updated successfully!'), type: 'success');
        $this->dispatch('project-updated');
        $this->dispatch('refresh')->to(ProjectDetails::class);
        $this->reset();
    }

    /**
     * Get validation rules for the sprint form.
     *
     * @return array<string, mixed[]>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after_or_equal:startDate'],
            'isClosed' => ['boolean'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => __('The sprint name is required.'),
            'name.string' => __('The sprint name must be a valid string.'),
            'name.max' => __('The sprint name may not be greater than 255 characters.'),
            'startDate.required' => __('The start date is required.'),
            'startDate.date' => __('The start date must be a valid date.'),
            'endDate.required' => __('The end date is required.'),
            'endDate.date' => __('The end date must be a valid date.'),
            'endDate.after_or_equal' => __('The end date must be on or after the start date.'),
            'isClosed.boolean' => __('The closed status must be true or false.'),
        ];
    }

    /**
     * Render the edit sprint component.
     * 
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.edit-sprint');
    }
}
