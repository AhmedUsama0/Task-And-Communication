<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['To Do', 'In Progress', 'In Review', 'Done'] as $status) {
            Status::query()->updateOrCreate(['status' => $status]);
        }
    }
}
