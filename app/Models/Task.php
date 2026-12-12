<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Collection as BaseCollection;
use Laravel\Scout\Searchable;

class Task extends Model
{
    use HasFactory;
    use Searchable;

    protected $fillable = [
        'title',
        'description',
        'completed',
        'priority',
        'status_id',
        'assigned_to',
        'sprint_id',
        'created_by',
    ];

    protected $casts = [
        'priority' => TaskPriority::class,
    ];

    /**
     * Define the data send to the meilisearch.
     * Every time you change the data, you need to restart the redis worker to pick up the new definition.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'project' => $this->project?->title,
            'assigned_to' => $this->assignedTo?->getFullName() ?? '',
            'created_by' => $this->createdBy?->getFullName()
        ];
    }

    /**
     * Customize Scout's bulk query before it fetches model chunks (for example, during scout:import).
     * Select only the Task columns needed to build search documents and load their relationships.
     *
     * @param Builder $query
     */
    public function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query
            ->select('id', 'title', 'sprint_id', 'assigned_to', 'created_by');
    }

    /**
     * Scout calls this after fetching models and before sending them to the search engine.
     * Eager-load the document's relationships for the whole collection to avoid one lazy query per Task.
     * For individual indexing, the collection contains one Task.
     *
     * @param BaseCollection $models
     *
     * @return BaseCollection
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        if ($models instanceof EloquentCollection) {
            $models->load([
                'project:projects.id,projects.title',
                'assignedTo:id,first_name,last_name',
                'createdBy:id,first_name,last_name',
            ]);
        }

        return $models;
    }

    /**
     * Define the index name of the task model in meiliserach.
     *
     * @return string
     */
    public function searchableAs(): string
    {
        return 'tasks_index';
    }

    /**
     * One to one relationship between the user assigned to a task and the task itself.
     *
     * @return BelongsTo
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * One to one relationship between the user created a taks and the task itself.
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * One to many relationship between statuses and tasks.
     * BelongsTo means rleated Model (status) belongs to the Task model so the Task Model has status_id foregin key.
     *
     * @return BelongsTo
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /**
     * One to many relationship between sprints and tasks.
     *
     * @return BelongsTo
     */
    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    /**
     * Get the project model from the task model through the sprint model.
     *
     * @return HasOneThrough
     */
    public function project(): HasOneThrough
    {
        return $this->hasOneThrough(
            Project::class, // Final destination model
            Sprint::class, // Intermediate model
            'id', // Primary key of the intermediate model (Sprint)
            'id', // Primary key of the final model (Project)
            'sprint_id', // Foreign key on the current model (Task)
            'project_id' // Foreign key on the intermediate model (Sprint)
        );
    }
}
