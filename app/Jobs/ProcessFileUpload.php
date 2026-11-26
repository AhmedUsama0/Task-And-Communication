<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessFileUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    /**
     * Create a job to upload a temporary file to its target path.
     *
     * @param string $tempPath
     * @param string $targetPath
     * @param string $mimeType
     * @return void
     */
    public function __construct(
        public string $tempPath,
        public string $targetPath,
        public string $mimeType
    ) {}

    /**
     * Upload the file to S3 and remove the local copy after success.
     *
     * @return void
     */
    public function handle(): void
    {
        $localStorage = Storage::disk('local');

        if (! $localStorage->exists($this->tempPath)) {
            return;
        }

        try {
            $fileData = $localStorage->get($this->tempPath);

            $isUploaded = Storage::disk('s3')->put($this->targetPath, $fileData, [
                'CacheControl' => 'max-age=31536000, public',
                'ContentType' => $this->mimeType,
            ]);

            if ($isUploaded) {
                $localStorage->delete($this->tempPath);
            }
        } catch (Throwable $e) {
            Log::error('File processing failed', [
                'error' => $e->getMessage(),
                'temp' => $this->tempPath,
            ]);

            throw $e;
        }
    }

    /**
     * Log a permanent failure and remove the temporary local file.
     *
     * @param Throwable $e
     * @return void
     */
    public function failed(Throwable $e): void
    {
        Log::error('File job failed permanently', ['error' => $e->getMessage()]);

        Storage::disk('local')->delete($this->tempPath);
    }
}
