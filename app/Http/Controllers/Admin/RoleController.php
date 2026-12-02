<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Role::class);

        return Inertia::render('admin/roles/index', [
            'roles' => Role::query()->where(fn ($query) => $query->whereNull('organizational_unit_id')
                ->orWhereIn('organizational_unit_id', Authorization::officeIds($request->user()->organizational_unit_id)))
                ->with('permissions')->orderByDesc('is_system')->orderBy('name')->get()
                ->map(fn (Role $role) => [
                    'id' => $role->id, 'name' => $role->name, 'is_system' => $role->is_system,
                    'permissions' => $role->permissions->pluck('key'),
                    'can_update' => Gate::allows('update', $role),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Role::class);

        return Inertia::render('admin/roles/form', $this->formData($request->user()));
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Role::class);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request): void {
            Gate::authorize('create', Role::class);
            $role = Role::create([
                'name' => $request->validated('name'), 'key' => 'custom-'.Str::ulid(),
                'is_system' => false, 'organizational_unit_id' => $actor->organizational_unit_id,
            ]);
            $this->savePermissions($actor, $role, $request->validated('permission_ids'));
            AuditLog::record($actor, 'role.created', $role, [
                'name' => $role->name, 'permissions' => $role->permissions()->pluck('key')->all(),
            ]);
        });

        return to_route('admin.roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        Gate::authorize('update', $role);

        return Inertia::render('admin/roles/form', $this->formData($request->user(), $role));
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request, $role): void {
            Gate::authorize('update', $role);
            $before = ['name' => $role->name, 'permissions' => $role->permissions()->pluck('key')->all()];
            $role->update(['name' => $request->validated('name')]);
            $this->savePermissions($actor, $role, $request->validated('permission_ids'));
            AuditLog::record($actor, 'role.updated', $role, [
                'before' => $before,
                'after' => ['name' => $role->name, 'permissions' => $role->permissions()->pluck('key')->all()],
            ]);
        });

        return to_route('admin.roles.index');
    }

    /** @param list<int> $permissionIds */
    private function savePermissions(User $actor, Role $role, array $permissionIds): void
    {
        $keys = Permission::query()->whereIn('id', $permissionIds)->pluck('key')->all();
        if (array_diff($keys, Authorization::grantable($actor))) {
            throw ValidationException::withMessages(['permission_ids' => 'You cannot grant permissions outside your delegation authority.']);
        }
        foreach ($role->users()->get() as $member) {
            if ($member->id === $actor->id && array_diff($keys, $role->permissions()->pluck('key')->all())) {
                throw ValidationException::withMessages(['permission_ids' => 'Another authorized administrator must increase permissions on a role assigned to you.']);
            }
            if (! in_array($member->organizational_unit_id, Authorization::officeIds($actor->organizational_unit_id), true)) {
                abort(403);
            }
            if (array_intersect($keys, Authorization::PREPARE) &&
                $member->roles()->whereIn('key', ['engineer', 'quantity-surveyor'])->exists()) {
                throw ValidationException::withMessages(['permission_ids' => 'Engineer and QS preparation exceptions have not been approved.']);
            }
        }
        $role->permissions()->sync($permissionIds);
    }

    /** @return array<string, mixed> */
    private function formData(User $actor, ?Role $role = null): array
    {
        return [
            'role' => $role ? ['id' => $role->id, 'name' => $role->name, 'permission_ids' => $role->permissions()->pluck('permissions.id')] : null,
            'permissions' => Permission::query()->whereIn('key', Authorization::grantable($actor))->orderBy('key')->get(),
        ];
    }
}
