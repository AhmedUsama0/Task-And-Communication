<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection as BaseCollection;
use Laravel\Scout\Searchable;
use Illuminate\Database\Eloquent\Builder;

class Project extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['title', 'deadline', 'is_private', 'created_by'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_private' => 'boolean',
    ];

    /**
     * Get the fields included in the project's search document.
     *
     * @return array<string, int|string>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'team' => implode(',', $this->team->map(fn($user) => $user->getFullName())->toArray())
        ];
    }

    /**
     * Customize the query used by Scout's makeAllSearchable() operation, including scout:import.
     * Team loading is handled by makeSearchableUsing() for both bulk and individual indexing.
     * It runs before the collection is fetched.
     *
     * @param Builder $query
     * 
     * @return Builder
     */
    public function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->select('id', 'title');
    }

    /**
     * Eager-load team members before Scout builds search documents for individual or bulk indexing.
     * This hook is not used when models are removed from the index.
     * It fetches the team relationship for each task in the collection in one single query after the tasks collection
     * is fetched.
     *
     * @param BaseCollection<int, Project> $models
     * 
     * @return BaseCollection<int, Project>
     */
    public function makeSearchableUsing(BaseCollection $models): BaseCollection
    {
        if ($models instanceof EloquentCollection) {
            $models->load('team');
        }

        return $models;
    }

    /**
     * Get the users who belong to the project.
     *
     * @return BelongsToMany
     */
    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_team')->withPivot('role', 'joined_at');
    }

    /**
     * Get the user who created the project.
     *
     * @return BelongsTo
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the sprints associated with the project.
     *
     * @return HasMany
     */
    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class);
    }

    /**
     * Get the workflow statuses associated with the project.
     *
     * @return BelongsToMany
     */
    public function statuses(): BelongsToMany
    {
        return $this->belongsToMany(Status::class);
    }
    
    /**
     * Determine whether the given user created the project.
     *
     * @param int $userId
     * @return bool
     */
    public function isOwner(int $userId): bool
    {
        return $this->created_by === $userId;
    }
    
    /**
     * Determine whether the given user belongs to the project team.
     *
     * @param int $userId
     * @return bool
     */
    public function isMember(int $userId): bool
    {
        return $this->team()->where('users.id', $userId)->exists();
    }

    /**
     * Determine whether the given user can administer the project.
     *
     * @param int $userId
     * @return bool
     */
    public function isAdmin(int $userId): bool
    {
        // Check if user is the project owner (creator)
        if ($this->isOwner($userId)) {
            return true;
        }

        // Check if user has admin role in the project team
        $member = $this->team()->where('users.id', $userId)->first();

        return $member && $member->pivot->role === 'admin';
    }
    
    /**
     * Determine whether the given user can access the project.
     *
     * @param int $userId
     * @return bool
     */
    public function isAccessibleBy(int $userId): bool
    {
        return !$this->is_private || $this->isOwner($userId) || $this->isMember($userId);
    }
    
    /**
     * Add a user to the project team if they are not already a member.
     *
     * @param int $userId
     * @param string $role
     * @return void
     */
    public function addMember(int $userId, string $role = 'member'): void
    {
        if (!$this->team()->where('users.id', $userId)->exists()) {
            $this->team()->attach($userId, ['role' => $role]);
            $this->syncSearchIndexAfterCommit();
        }
    }
    
    /**
     * Remove a user from the project team and schedule a search-index sync.
     *
     * @param int $userId
     * @return void
     */
    public function removeMember(int $userId): void
    {
        $this->team()->detach($userId);
        $this->syncSearchIndexAfterCommit();
    }

    /**
     * Schedule the project search-index sync after the current transaction commits.
     *
     * @return void
     */
    public function syncSearchIndexAfterCommit(): void
    {
        DB::afterCommit(function (): void {
            $this->searchable();
        });
    }
}
