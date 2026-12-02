<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Http\Requests\Admin\ResetEmployeePasswordRequest;
use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();
        $search = mb_substr($request->string('search')->toString(), 0, 100);

        return Inertia::render('admin/users/index', [
            'users' => User::query()->whereIn('organizational_unit_id', Authorization::officeIds($actor->organizational_unit_id))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')->orWhere('employee_number', 'like', '%'.$search.'%')))
                ->with(['organizationalUnit', 'roles'])->orderBy('name')
                ->paginate(20)->withQueryString()->through(fn (User $user) => [
                    'id' => $user->id, 'name' => $user->name, 'employee_number' => $user->employee_number,
                    'office' => $user->organizationalUnit?->name, 'is_active' => $user->is_active,
                    'roles' => $user->roles->pluck('name'),
                    'can_update' => Gate::allows('update', $user),
                ]),
            'search' => $search,
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('admin/users/form', $this->formData($request->user()));
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request): void {
            Gate::authorize('create', User::class);
            $data = $request->validated();
            $data['organizational_unit_id'] = (int) $data['organizational_unit_id'];
            abort_unless(in_array($data['organizational_unit_id'], Authorization::officeIds($actor->organizational_unit_id), true), 403);
            $user = new User;
            $user->forceFill([
                'employee_number' => $data['employee_number'], 'name' => $data['name'],
                'email' => $data['email'] ?? null, 'organizational_unit_id' => $data['organizational_unit_id'],
                'is_active' => $data['is_active'], 'password' => $data['password'], 'must_change_password' => true,
            ])->save();
            if ($request->hasAny(['role_ids', 'permission_ids'])) {
                Authorization::syncUserAccess($actor, $user, $data['role_ids'] ?? [], $data['permission_ids'] ?? []);
            }
            AuditLog::record($actor, 'user.created', $user, $this->snapshot($user), $user->organizational_unit_id);
        });

        return to_route('admin.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('admin/users/form', $this->formData($request->user(), $user));
    }

    public function update(EmployeeRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request, $user): void {
            $user->refresh();
            Gate::authorize('update', $user);
            $data = $request->validated();
            $data['organizational_unit_id'] = (int) $data['organizational_unit_id'];
            abort_unless(in_array($data['organizational_unit_id'], Authorization::officeIds($actor->organizational_unit_id), true), 403);
            $before = $this->snapshot($user);
            $oldOffice = $user->organizational_unit_id;
            $user->forceFill([
                'name' => $data['name'], 'email' => $data['email'] ?? null,
                'organizational_unit_id' => $data['organizational_unit_id'], 'is_active' => $data['is_active'],
            ])->save();
            if ($request->hasAny(['role_ids', 'permission_ids']) || $oldOffice !== $user->organizational_unit_id) {
                Authorization::syncUserAccess(
                    $actor, $user,
                    $data['role_ids'] ?? $user->roles()->pluck('roles.id')->all(),
                    $data['permission_ids'] ?? $user->permissions()->pluck('permissions.id')->all(),
                );
            }
            AuditLog::record($actor, 'user.updated', $user, [
                'before' => $before, 'after' => $this->snapshot($user),
            ], $oldOffice);
        });

        return to_route('admin.users.index');
    }

    public function resetPassword(ResetEmployeePasswordRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request, $user): void {
            $user->refresh();
            Gate::authorize('update', $user);
            $user->forceFill([
                'password' => $request->validated('password'), 'must_change_password' => true,
            ])->save();
            AuditLog::record($actor, 'user.password_reset', $user, ['must_change_password' => true], $user->organizational_unit_id);
        });

        return to_route('admin.users.index');
    }

    /** @return array<string, mixed> */
    private function formData(User $actor, ?User $user = null): array
    {
        $ids = Authorization::officeIds($actor->organizational_unit_id);

        return [
            'employee' => $user ? [
                ...$this->snapshot($user), 'id' => $user->id,
                'effective_permissions' => $user->effectivePermissionKeys(),
                'inherited_permissions' => Authorization::effective($user, true),
            ] : null,
            'offices' => OrganizationalUnit::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
            'roles' => $actor->hasPermission('roles.manage') ? Role::query()
                ->where(fn ($query) => $query->whereNull('organizational_unit_id')->orWhereIn('organizational_unit_id', $ids))
                ->with('permissions')->get()->filter(fn (Role $role) => array_diff($role->permissions->pluck('key')->all(), Authorization::grantable($actor)) === [])
                ->map(fn (Role $role) => [
                    'id' => $role->id, 'name' => $role->name, 'key' => $role->key,
                    'permission_keys' => $role->permissions->pluck('key'),
                ])->values() : [],
            'permissions' => Permission::query()->whereIn('key', Authorization::grantable($actor))->orderBy('key')->get(),
            'canManageAccess' => $actor->hasPermission('roles.manage'),
        ];
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user): array
    {
        return [
            'employee_number' => $user->employee_number, 'name' => $user->name, 'email' => $user->email,
            'organizational_unit_id' => $user->organizational_unit_id, 'is_active' => $user->is_active,
            'role_ids' => $user->roles()->pluck('roles.id')->all(),
            'permission_ids' => $user->permissions()->pluck('permissions.id')->all(),
        ];
    }
}
