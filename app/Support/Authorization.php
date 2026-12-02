<?php

namespace App\Support;

use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Authorization
{
    public const ADMIN = ['users.manage', 'roles.manage', 'organizations.manage', 'projects.members.manage', 'audit_logs.view'];

    public const READ = ['projects.view', 'estimates.view', 'bills.view'];

    public const PREPARE = ['projects.create', 'projects.update', 'estimates.create', 'estimates.update', 'bills.create', 'bills.update'];

    public const PERMISSIONS = [
        'users.manage' => 'Create and manage employee accounts',
        'roles.manage' => 'Manage roles and individual permission grants',
        'organizations.manage' => 'Manage organizational units',
        'projects.members.manage' => 'Manage project membership',
        'audit_logs.view' => 'View the administration audit history',
        'projects.view' => 'View assigned projects',
        'projects.create' => 'Create projects',
        'projects.update' => 'Edit authorized projects',
        'estimates.view' => 'View authorized estimates',
        'estimates.create' => 'Create draft estimates',
        'estimates.update' => 'Edit draft estimates',
        'bills.view' => 'View authorized bills',
        'bills.create' => 'Create draft bills',
        'bills.update' => 'Edit draft bills and items',
    ];

    /** @return list<string> */
    public static function effective(User $user, bool $inheritedOnly = false): array
    {
        $roles = $user->roles()->with('permissions')->get()
            ->filter(fn (Role $role) => $role->organizational_unit_id === null ||
                in_array($user->organizational_unit_id, self::officeIds($role->organizational_unit_id), true));
        $keys = [];
        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                $keys[] = $permission->key;
            }
        }
        if (! $inheritedOnly) {
            foreach ($user->permissions()->get() as $permission) {
                $keys[] = $permission->key;
            }
        }
        if ($roles->contains(fn (Role $role) => in_array($role->key, ['engineer', 'quantity-surveyor'], true))) {
            $keys = array_diff($keys, self::PREPARE);
        }
        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /** @return list<string> */
    public static function grantable(User $actor): array
    {
        if (! $actor->hasPermission('roles.manage')) {
            return [];
        }
        $keys = $actor->effectivePermissionKeys();
        foreach ($actor->roles()->get() as $role) {
            if ($role->organizational_unit_id === null ||
                in_array($actor->organizational_unit_id, self::officeIds($role->organizational_unit_id), true)) {
                foreach ($role->delegable_permissions ?? [] as $key) {
                    $keys[] = $key;
                }
            }
        }
        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /** @return list<int> */
    public static function officeIds(int $rootId): array
    {
        $units = OrganizationalUnit::query()->get(['id', 'parent_id']);
        $ids = [$rootId];
        do {
            $before = count($ids);
            foreach ($units as $unit) {
                if (in_array($unit->parent_id, $ids, true) && ! in_array($unit->id, $ids, true)) {
                    $ids[] = $unit->id;
                }
            }
        } while (count($ids) !== $before);
        sort($ids);

        return $ids;
    }

    public static function mayManageUser(User $actor, User $target): bool
    {
        $authorized = array_unique([...self::grantable($actor), ...$actor->effectivePermissionKeys()]);

        return $actor->hasPermission('users.manage')
            && in_array($target->organizational_unit_id, self::officeIds($actor->organizational_unit_id), true)
            && array_diff($target->effectivePermissionKeys(), $authorized) === [];
    }

    /**
     * @param  list<int>  $roleIds
     * @param  list<int>  $permissionIds
     */
    public static function syncUserAccess(User $actor, User $target, array $roleIds, array $permissionIds): void
    {
        abort_unless($actor->hasPermission('roles.manage'), 403);
        $roles = Role::query()->whereIn('id', $roleIds)->with('permissions')->get();
        $permissions = Permission::query()->whereIn('id', $permissionIds)->get();
        $keys = $roles->flatMap(fn (Role $role) => $role->permissions->pluck('key'))
            ->merge($permissions->pluck('key'))->unique()->all();

        if (array_diff($keys, self::grantable($actor))) {
            throw ValidationException::withMessages(['role_ids' => 'You cannot grant permissions outside your delegation authority.']);
        }
        if ($target->id === $actor->id &&
            (array_diff($roleIds, $actor->roles()->pluck('roles.id')->all()) ||
                array_diff($permissionIds, $actor->permissions()->pluck('permissions.id')->all()))) {
            throw ValidationException::withMessages(['role_ids' => 'Another authorized administrator must grant additional access to your own account.']);
        }
        foreach ($roles as $role) {
            if ($role->organizational_unit_id !== null &&
                ! in_array($role->organizational_unit_id, self::officeIds($actor->organizational_unit_id), true)) {
                throw ValidationException::withMessages(['role_ids' => 'The selected role is outside your administration scope.']);
            }
            if ($role->organizational_unit_id !== null &&
                ! in_array($target->organizational_unit_id, self::officeIds($role->organizational_unit_id), true)) {
                throw ValidationException::withMessages(['role_ids' => 'A selected role is outside this employee office scope.']);
            }
        }
        if ($roles->contains(fn (Role $role) => in_array($role->key, ['engineer', 'quantity-surveyor'], true))
            && array_intersect($keys, self::PREPARE)) {
            throw ValidationException::withMessages(['permission_ids' => 'Engineer and QS preparation exceptions have not been approved.']);
        }
        $target->roles()->sync($roleIds);
        $target->permissions()->sync($permissionIds);
    }

    public static function mutate(User $actor, Closure $callback): mixed
    {
        return DB::transaction(function () use ($actor, $callback) {
            $ids = self::officeIds($actor->organizational_unit_id);
            OrganizationalUnit::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $before = self::adminOfficeIds($ids);
            $result = $callback();
            if (array_diff($before, self::adminOfficeIds($ids))) {
                throw ValidationException::withMessages([
                    'administration' => 'Keep at least one active administrator with account and role management in each affected office.',
                ]);
            }

            return $result;
        });
    }

    /** @param list<int> $ids
     * @return list<int>
     */
    private static function adminOfficeIds(array $ids): array
    {
        $offices = [];
        foreach (User::query()->whereIn('organizational_unit_id', $ids)->where('is_active', true)->get() as $user) {
            if ($user->hasPermission('users.manage') && $user->hasPermission('roles.manage')) {
                $offices[] = $user->organizational_unit_id;
            }
        }

        return array_values(array_unique($offices));
    }
}
