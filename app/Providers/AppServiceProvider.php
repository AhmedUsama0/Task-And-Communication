<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Project;
use App\Models\User;
use App\Observers\ProjectObserver;
use App\Observers\UserObserver;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        Project::observe(ProjectObserver::class);
        User::observe(UserObserver::class);

        // Add this CORS code inside the boot method:
        if (app()->environment('local')) {
            try {
                $client = Storage::disk('s3')->getClient();
                $bucket = config('filesystems.disks.s3.bucket');

                $client->putBucketCors([
                    'Bucket' => $bucket,
                    'CORSConfiguration' => [
                        'CORSRules' => [
                            [
                                'AllowedOrigins' => ['http://localhost:84'],
                                'AllowedMethods' => ['PUT', 'GET', 'POST', 'DELETE', 'HEAD'],
                                'AllowedHeaders' => ['*'],
                                'ExposeHeaders' => ['ETag'],
                            ],
                        ],
                    ],
                ]);
            } catch (\Throwable $e) {
                // Fails silently if LocalStack isn't ready yet
            }
        }
    }
}
