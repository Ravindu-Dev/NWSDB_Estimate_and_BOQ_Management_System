<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Support\Authorization;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('projects.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('projects.create') && $user->hasPermission('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $user->hasPermission('projects.view')
            && $project->organizational_unit_id === $user->organizational_unit_id
            && $project->members()->where('users.id', $user->id)->exists();
    }

    public function update(User $user, Project $project): bool
    {
        return $this->view($user, $project) && $user->hasPermission('projects.update');
    }

    public function viewMemberships(User $user): bool
    {
        return $user->hasPermission('projects.members.manage');
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $user->hasPermission('projects.members.manage')
            && in_array($project->organizational_unit_id, Authorization::officeIds($user->organizational_unit_id), true);
    }
}
