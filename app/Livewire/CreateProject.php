<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Component;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CreateProject extends Component
{
    /**
     * @var int
     */
    public int $step = 1;

    /**
     * @var string $title
     */
    public string $title = '';

    /**
     * @var string $deadline
     */
    public string $deadline = '';

    /**
     * @var int $is_private
     */
    public int $is_private = 0;

    /**
     * @var array<int, int>
     */
    public array $selectedMembersIds = [];

    /**
     * @var string
     */
    public string $search = '';

    /**
     * @var array<int, array{name: string, start_date: string, end_date: string}>
     */
    public array $sprints = [];

    /**
     * CreateProject constructor.
     */
    public function mount()
    {
        $this->addSprint();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
            'is_private' => ['boolean'],
            'selectedMembersIds' => ['required', 'array'],
            'selectedMembersIds.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')],
            'sprints' => ['required', 'array', 'min:1'],
            'sprints.*.name' => ['required', 'string', 'max:255'],
            'sprints.*.start_date' => ['required', 'date', 'after_or_equal:today'],
            'sprints.*.end_date' => ['required', 'date', 'after_or_equal:sprints.*.start_date'],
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
            'selectedMembersIds.required' => __('Please select at least one member.'),
            'selectedMembersIds.*.integer' => __('Selected members must be valid users.'),
            'selectedMembersIds.*.distinct' => __('A member can only be selected once.'),
            'selectedMembersIds.*.exists' => __('One or more selected members are invalid.'),
            'sprints.*.name.required' => __('The sprint name is required.'),
            'sprints.*.start_date.required' => __('The sprint start date is required.'),
            'sprints.*.end_date.required' => __('The sprint end date is required.'),
            'sprints.*.end_date.after_or_equal' => __('The end date must be after or equal to the start date.')
        ];
    }

    /**
     * Add a new sprint.
     *
     * @return void
     */
    public function addSprint(): void
    {
        $this->sprints[] =  [
            'id' => uniqid(),
            'name' => '',
            'start_date' => '',
            'end_date' => ''
        ];
    }

    /**
     * Validate the current form and move to the next step.
     * 
     * @return void
     */
    public function nextStep(): void
    {
        $this->validate([
            'title' => $this->rules()['title'],
            'deadline' => $this->rules()['deadline'],
            'is_private' => $this->rules()['is_private'],
            'selectedMembersIds' => $this->rules()['selectedMembersIds'],
            'selectedMembersIds.*' => $this->rules()['selectedMembersIds.*'],
        ]);

        if ($this->step === 1) {
           $this->step = 2;
        }
    }

    /**
     * Handle moving back to the previous step.
     * 
     * @return void
     */
    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    /**
     * Create a new project.
     * 
     * @return void
     */
    public function saveProject(): void
    {
        $validated = $this->validate();

        $pivotData = [Auth::id() => ['role' => 'admin']];

        foreach($validated['selectedMembersIds'] as $memberId) {
            $pivotData[$memberId] = ['role' => 'member'];
        }

        $project = DB::transaction(function() use ($validated, $pivotData) {
            $project = Project::create([
                'title' => $validated['title'],
                'deadline' => $validated['deadline'],
                'is_private' => $validated['is_private'],
                'created_by' => Auth::id()
            ]);

            $project->team()->attach($pivotData);
            Sprint::insert(collect($validated['sprints'])->map(static fn($sprint) => [...array_diff_key($sprint, ['id' => true]), 'project_id' => $project->id])->toArray());

            $statusesPivot = [];
            $allStatuses = Status::all('id');
            $sort_order = 0;

            foreach($allStatuses as $status) {
                $statusesPivot[$status->id] = ['sort_order' => $sort_order + 1];
            }

            $project->statuses()->attach($statusesPivot);
            $project->syncSearchIndexAfterCommit();

            return $project;
        });

        $this->dispatch('notify', message: __('The project is created successfully!'), type: 'success');
        $this->dispatch('refresh')->to(Sidebar::class);
        $this->dispatch('switch-component', component: 'project-details', data: ['project_id' => $project->id]);
        $this->reset();
        $this->dispatch('close-modal', name: 'create-project');
    }

    /**
     * Render the create project component.
     * 
     * @return View
     */
    public function render(): View
    {
        return view('livewire.components.create-project', [
            'users' => !empty($this->search)
                ? User::search($this->search)
                ->query(fn($query) => $query->select('id', 'first_name', 'last_name', 'image')->whereNotIn('id', [Auth::id()]))
                ->get()
                : collect()
        ]);
    }
}
