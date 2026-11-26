<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statusIds = Status::query()->pluck('id', 'status');

        $tasks = [
            ['title' => 'Gather stakeholder requirements', 'status' => 'Done'],
            ['title' => 'Create initial wireframes', 'status' => 'In Review'],
            ['title' => 'Build the responsive dashboard', 'status' => 'In Progress'],
            ['title' => 'Add user authentication', 'status' => 'To Do'],
            ['title' => 'Prepare release notes', 'status' => 'To Do'],
        ];

        foreach (Project::query()->with(['owner', 'sprints'])->get() as $project) {
            foreach ($project->sprints as $sprint) {
                foreach ($tasks as $taskData) {
                    Task::query()->updateOrCreate(
                        ['sprint_id' => $sprint->id, 'title' => $taskData['title']],
                        [
                            'description' => $taskData['title'] . ' for ' . $project->title . '.',
                            'status_id' => $statusIds[$taskData['status']],
                            'created_by' => $project->created_by,
                            'assigned_to' => $project->owner->id,
                        ],
                    );
                }
            }
        }
    }
}
