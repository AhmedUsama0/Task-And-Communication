<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Search;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_searches_only_member_projects_and_renders_project_results(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $extraMembers = User::factory()->count(3)->create();

        $memberProject = Project::create([
            'title' => 'Shared member project',
            'deadline' => today()->addDays(10),
            'created_by' => $user->id,
        ]);
        $memberProject->team()->attach([$user->id, ...$extraMembers->modelKeys()]);

        $otherProject = Project::create([
            'title' => 'Shared other project',
            'deadline' => today()->addDays(10),
            'created_by' => $otherUser->id,
        ]);
        $otherProject->team()->attach($otherUser->id);

        $this->actingAs($user);

        Livewire::test(Search::class, ['query' => 'Shared'])
            ->assertSee('Shared member project')
            ->assertDontSee('Shared other project')
            ->assertSee('Project')
            ->assertSee($user->getFullName())
            ->assertSee('+1')
            ->assertSee('project-details');
    }

    public function test_it_searches_creator_names_and_renders_task_member_avatars(): void
    {
        $creator = User::factory()->create([
            'first_name' => 'Avery',
            'last_name' => 'Creatorsearch',
        ]);
        $assignee = User::factory()->create([
            'first_name' => 'Morgan',
            'last_name' => 'Assignee',
        ]);
        $project = Project::create([
            'title' => 'Team Project',
            'deadline' => today()->addDays(10),
            'created_by' => $creator->id,
        ]);
        $project->team()->attach([$creator->id, $assignee->id]);
        $sprint = Sprint::create([
            'name' => 'First sprint',
            'start_date' => today(),
            'end_date' => today()->addDays(5),
            'project_id' => $project->id,
        ]);
        $status = Status::create(['status' => 'To Do']);
        $project->statuses()->attach($status->id, ['sort_order' => 1]);
        Task::create([
            'title' => 'Creator searchable task',
            'description' => 'Task description',
            'status_id' => $status->id,
            'created_by' => $creator->id,
            'assigned_to' => $assignee->id,
            'sprint_id' => $sprint->id,
            'priority' => 'low',
        ]);

        $this->actingAs($creator);

        Livewire::test(Search::class, ['query' => 'Avery Creatorsearch'])
            ->assertSee('Creator searchable task')
            ->assertSee($creator->getFullName())
            ->assertSee($assignee->getFullName());
    }
}
