<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statusIds = Status::query()->pluck('id', 'status');

        // Get the developer user (ID 1)
        $devUser = User::query()->where('email', 'developer@example.com')->firstOrFail();

        $tasks = [
            ['title' => 'Gather stakeholder requirements', 'status' => 'Done'],
            ['title' => 'Create initial wireframes', 'status' => 'In Review'],
            ['title' => 'Build the responsive dashboard', 'status' => 'In Progress'],
            ['title' => 'Add user authentication', 'status' => 'To Do'],
            ['title' => 'Prepare release notes', 'status' => 'To Do'],
        ];

        foreach (Project::query()->with(['owner', 'sprints'])->get() as $project) {
            // Ensure developer user is a team member of this project (so they can see assigned tasks)
            if (! $project->team()->where('users.id', $devUser->id)->exists()) {
                $project->team()->attach($devUser->id, ['role' => 'admin', 'joined_at' => now()]);
            }

            foreach ($project->sprints as $sprint) {
                foreach ($tasks as $taskData) {
                    // Assign tasks to the developer user so they appear in their dashboard
                    Task::query()->updateOrCreate(
                        ['sprint_id' => $sprint->id, 'title' => $taskData['title']],
                        [
                            'description' => $taskData['title'] . ' for ' . $project->title . '.',
                            'status_id' => $statusIds[$taskData['status']],
                            'created_by' => $project->created_by,
                            'assigned_to' => $devUser->id,
                        ],
                    );
                }
            }
        }
    }
}
