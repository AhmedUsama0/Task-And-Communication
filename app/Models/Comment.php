<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['task_id', 'content', 'created_by'];

    /**
     * Get the user who wrote the comment.
     *
     * @return BelongsTo
     */
    public function comment_by(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
