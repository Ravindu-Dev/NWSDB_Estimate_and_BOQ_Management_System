<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Support\Authorization;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('roles.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission('roles.manage');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->hasPermission('roles.manage') && ! $role->is_system
            && in_array($role->organizational_unit_id, Authorization::officeIds($actor->organizational_unit_id), true)
            && array_diff($role->permissions()->pluck('key')->all(), Authorization::grantable($actor)) === [];
    }
}
