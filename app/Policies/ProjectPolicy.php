<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Determine whether the user can view the project.
     *
     * @param User    $user
     * @param Project $project
     *
     * @return bool
     */
    public function view(User $user, Project $project): bool
    {
        return $project->isAccessibleBy($user->id);
    }

    /**
     * Determine whether the user can update the project.
     *
     * @param User    $user
     * @param Project $project
     *
     * @return bool
     */
    public function update(User $user, Project $project): bool
    {
        return $project->isAdmin($user->id);
    }

    /**
     * Determine whether the user can delete the project.
     *
     * @param User    $user
     * @param Project $project
     *
     * @return bool
     */
    public function delete(User $user, Project $project): bool
    {
        return $project->isAdmin($user->id);
    }

    /**
     * Determine whether the user can manage the project's team members.
     *
     * @param User    $user
     * @param Project $project
     *
     * @return bool
     */
    public function manageMembers(User $user, Project $project): bool
    {
        return $project->isAdmin($user->id);
    }
}
