<?php

namespace App\Policies;

use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\Authorization;

class OrganizationalUnitPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('organizations.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission('organizations.manage');
    }

    public function update(User $actor, OrganizationalUnit $unit): bool
    {
        return $actor->hasPermission('organizations.manage')
            && in_array($unit->id, Authorization::officeIds($actor->organizational_unit_id), true);
    }
}
