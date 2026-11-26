<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\CreateProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreateProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_refreshes_the_sidebar_and_opens_the_created_project(): void
    {
        $user = User::factory()->create();
        $member = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateProject::class)
            ->set('title', 'New project')
            ->set('deadline', today()->addDays(10)->toDateString())
            ->set('selectedMembersIds', [$member->id])
            ->set('sprints.0.name', 'First sprint')
            ->set('sprints.0.start_date', today()->toDateString())
            ->set('sprints.0.end_date', today()->addDays(5)->toDateString())
            ->call('saveProject')
            ->assertHasNoErrors()
            ->assertDispatched('refresh')
            ->assertDispatched(
                'switch-component',
                component: 'project-details',
                data: ['project_id' => Project::query()->where('title', 'New project')->value('id')],
            )
            ->assertDispatched('close-modal', name: 'create-project');

        $project = Project::query()->where('title', 'New project')->firstOrFail();

        $this->assertDatabaseHas('project_team', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('project_team', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('sprints', [
            'project_id' => $project->id,
            'name' => 'First sprint',
        ]);
    }

    public function test_it_does_not_dispatch_navigation_events_when_validation_fails(): void
    {
        Livewire::test(CreateProject::class)
            ->call('saveProject')
            ->assertHasErrors(['title', 'deadline', 'selectedMembersIds', 'sprints.0.name'])
            ->assertNotDispatched('refresh')
            ->assertNotDispatched('switch-component');
    }
}
