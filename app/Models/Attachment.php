<?php
declare(strict_types=1);

namespace App\Models;

use App\Enums\AttachmentType;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class Attachment extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = ['message_id', 'path', 'original_name', 'mime_type', 'size', 'type'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => AttachmentType::class,
    ];

    /**
     * Determine whether the attachment is an image.
     *
     * @return bool
     */
    public function isImage(): bool
    {
        return $this->type === AttachmentType::Image;
    }

    /**
     * Determine whether the attachment is a document.
     *
     * @return bool
     */
    public function isDocument(): bool
    {
        return $this->type === AttachmentType::Document;
    }

    /**
     * Get the attachment size formatted as a human-readable string.
     *
     * @return string
     */
    public function getFormattedSizeAttribute(): string
    {
        if (!$this->size) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($this->size, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Get a temporary URL for the attachment, or an empty string if unavailable.
     *
     * @return string
     */
    public function getPathAttribute(): string
    {
        $path = $this->getRawOriginal('path') ?? null;

        if (! $path) {
            return '';
        }
        
        $cacheKey = 'attachment-url-' . $this->id;

        try {
            $cacheUrl = Cache::get($cacheKey);
            if ($cacheUrl) {
                return $cacheUrl;
            }
        } catch (Exception $e) {
            Log::warning(sprintf('Failed to get the cache for attachment in %s: %s', __CLASS__, $e->getMessage()));
        }

        try {
            $url = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(30));
            $url = str_replace('host.docker.internal', 'localhost', $url);
            
            try {
                // Cache for 28 minutes to allow a 2 minute buffer before expiration
                Cache::put($cacheKey, $url, now()->addMinutes(28));
            } catch (Exception $e) {
                Log::warning(sprintf('Failed to cache attachment url in %s: %s', __CLASS__, $e->getMessage()));
            }
            
            return $url;
        } catch (Exception $e) {
            Log::error(sprintf('failed to generate URL for an attachment in %s: %s', __CLASS__, $e->getMessage()));
        }

        return '';
    }
}
