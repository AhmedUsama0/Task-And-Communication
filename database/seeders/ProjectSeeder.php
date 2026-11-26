<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::query()->firstOrFail();
        $members = User::query()
            ->whereIn('email', [
                'grace.hopper@example.com',
                'katherine.johnson@example.com',
                'alan.turing@example.com',
                'margaret.hamilton@example.com',
            ])
            ->get()
            ->keyBy('email');
        $teamByProject = [
            'Website Redesign' => [
                'grace.hopper@example.com' => 'admin',
                'katherine.johnson@example.com' => 'member',
            ],
            'Mobile App Launch' => [
                'katherine.johnson@example.com' => 'admin',
                'alan.turing@example.com' => 'member',
            ],
            'Customer Portal Upgrade' => [
                'alan.turing@example.com' => 'admin',
                'margaret.hamilton@example.com' => 'member',
            ],
            'Marketing Campaign' => [
                'margaret.hamilton@example.com' => 'admin',
                'grace.hopper@example.com' => 'member',
            ],
            'Cloud Migration' => [
                'grace.hopper@example.com' => 'admin',
                'alan.turing@example.com' => 'member',
                'margaret.hamilton@example.com' => 'member',
            ],
        ];
        $statuses = Status::query()->orderBy('id')->pluck('id');
        $statusPivot = [];

        foreach ($statuses as $index => $statusId) {
            $statusPivot[$statusId] = ['sort_order' => $index + 1];
        }

        foreach ([
            'Website Redesign',
            'Mobile App Launch',
            'Customer Portal Upgrade',
            'Marketing Campaign',
            'Cloud Migration',
        ] as $title) {
            $project = Project::query()->updateOrCreate(
                ['title' => $title, 'created_by' => $owner->id],
                [
                    'deadline' => now()->addMonths(3)->toDateString(),
                    'is_private' => false,
                ],
            );

            $project->statuses()->sync($statusPivot);

            $teamPivot = [];

            foreach ($teamByProject[$title] as $email => $role) {
                $member = $members->get($email);

                if ($member) {
                    $teamPivot[$member->id] = [
                        'role' => $role,
                        'joined_at' => now(),
                    ];
                }
            }

            $project->team()->syncWithoutDetaching($teamPivot);
        }
    }
}
