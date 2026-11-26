<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Database\Seeder;

class SprintSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (Project::query()->get() as $project) {
            foreach ([
                ['name' => 'Planning and Discovery', 'offset' => 0],
                ['name' => 'Implementation and Delivery', 'offset' => 2],
            ] as $sprintData) {
                $startDate = now()->addMonths($sprintData['offset'])->startOfMonth();

                Sprint::query()->updateOrCreate(
                    ['project_id' => $project->id, 'name' => $sprintData['name']],
                    [
                        'start_date' => $startDate->toDateString(),
                        'end_date' => $startDate->copy()->addWeeks(2)->toDateString(),
                        'is_closed' => false,
                    ],
                );
            }
        }
    }
}
