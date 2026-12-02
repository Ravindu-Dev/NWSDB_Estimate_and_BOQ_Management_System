<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Authorization;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('users.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission('users.manage');
    }

    public function update(User $actor, User $target): bool
    {
        return Authorization::mayManageUser($actor, $target);
    }
}
