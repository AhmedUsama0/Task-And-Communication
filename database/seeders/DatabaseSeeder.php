<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ─────────────────────────────────────────────────────────────
        //  DEVELOPER TEST USER — use this to log in and explore everything
        //  Email:    developer@example.com
        //  Password: password
        // ─────────────────────────────────────────────────────────────
        $devUser = User::query()->updateOrCreate(
            ['email' => 'developer@example.com'],
            [
                'first_name' => 'Test',
                'last_name' => 'Developer',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ],
        );

        // Historical figures (kept for variety in team assignment)
        foreach ([
            ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada.lovelace@example.com'],
            ['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace.hopper@example.com'],
            ['first_name' => 'Katherine', 'last_name' => 'Johnson', 'email' => 'katherine.johnson@example.com'],
            ['first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan.turing@example.com'],
            ['first_name' => 'Margaret', 'last_name' => 'Hamilton', 'email' => 'margaret.hamilton@example.com'],
        ] as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'first_name' => $userData['first_name'],
                    'last_name' => $userData['last_name'],
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ],
            );
        }

        // Seed statuses first (needed by projects)
        $this->call(StatusSeeder::class);

        // Ensure the developer user owns at least one project and is admin on others
        // so they can test all permissions (create/edit/delete projects, manage members, etc.)
        $this->seedDeveloperProjects($devUser);

        $this->call([
            ProjectSeeder::class,
            SprintSeeder::class,
            TaskSeeder::class,
            CommentSeeder::class,
        ]);

        // Seed direct conversations for the developer user with other users
        $this->seedDeveloperConversations($devUser);

        // Now seed messages (conversations exist)
        $this->call(MessageSeeder::class);
    }

    /**
     * Create a dedicated project owned by the developer user,
     * and make them admin on all other seeded projects.
     *
     * @param User $devUser
     */
    private function seedDeveloperProjects(User $devUser): void
    {
        $statuses = Status::query()->orderBy('id')->pluck('id');
        $statusPivot = $statuses->mapWithKeys(fn($id, $index) => [$id => ['sort_order' => $index + 1]])->toArray();

        // 1. A project the developer OWNS (full access via created_by)
        $ownedProject = Project::query()->updateOrCreate(
            ['title' => 'Developer Sandbox', 'created_by' => $devUser->id],
            [
                'deadline' => now()->addMonths(6)->toDateString(),
            ],
        );
        $ownedProject->statuses()->sync($statusPivot);
        $ownedProject->team()->syncWithoutDetaching([
            $devUser->id => ['role' => 'admin', 'joined_at' => now()],
        ]);

        // 2. Make developer an ADMIN on all other projects (for testing member management)
        $otherProjects = Project::query()->where('created_by', '!=', $devUser->id)->get();
        foreach ($otherProjects as $project) {
            $project->team()->syncWithoutDetaching([
                $devUser->id => ['role' => 'admin', 'joined_at' => now()],
            ]);
        }
    }

    /**
     * Create direct conversations between the developer user and all other users
     * so they can test real-time messaging immediately.
     *
     * @param User $devUser
     */
    private function seedDeveloperConversations(User $devUser): void
    {
        $otherUsers = User::query()->where('id', '!=', $devUser->id)->get();

        foreach ($otherUsers as $user) {
            // Check if a direct conversation already exists between these two users
            $existingConversation = Conversation::query()
                ->whereHas('users', fn($q) => $q->where('users.id', $devUser->id))
                ->whereHas('users', fn($q) => $q->where('users.id', $user->id))
                ->first();

            if (! $existingConversation) {
                $conversation = Conversation::create();

                $conversation->users()->attach([$devUser->id, $user->id]);
            }
        }
    }
}
