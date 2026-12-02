<?php

namespace App\Policies;

use App\Models\Estimate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class EstimatePolicy
{
    public function view(User $user, Estimate $estimate): bool
    {
        return $user->hasPermission('estimates.view')
            && Gate::forUser($user)->allows('view', $estimate->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->hasPermission('estimates.create')
            && $user->hasPermission('estimates.view')
            && Gate::forUser($user)->allows('view', $project);
    }

    public function update(User $user, Estimate $estimate): bool
    {
        return $estimate->status === Estimate::DRAFT && $user->hasPermission('estimates.update')
            && $this->view($user, $estimate);
    }
}
