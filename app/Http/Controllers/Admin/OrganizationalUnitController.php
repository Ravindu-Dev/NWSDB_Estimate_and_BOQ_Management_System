<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrganizationalUnitRequest;
use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationalUnitController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', OrganizationalUnit::class);

        return Inertia::render('admin/organizations/index', [
            'offices' => OrganizationalUnit::query()
                ->whereIn('id', Authorization::officeIds($request->user()->organizational_unit_id))
                ->orderBy('name')->get(['id', 'name', 'parent_id']),
        ]);
    }

    public function store(OrganizationalUnitRequest $request): RedirectResponse
    {
        Gate::authorize('create', OrganizationalUnit::class);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request): void {
            Gate::authorize('create', OrganizationalUnit::class);
            $parent = $request->validated('parent_id');
            $parent = $parent === null ? null : (int) $parent;
            abort_unless(in_array($parent, Authorization::officeIds($actor->organizational_unit_id), true), 403);
            $unit = OrganizationalUnit::create($request->validated());
            AuditLog::record($actor, 'organization.created', $unit, $request->validated());
        });

        return to_route('admin.organizations.index');
    }

    public function update(OrganizationalUnitRequest $request, OrganizationalUnit $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);
        $actor = $request->user();
        Authorization::mutate($actor, function () use ($actor, $request, $organization): void {
            Gate::authorize('update', $organization);
            $parent = $request->validated('parent_id');
            $parent = $parent === null ? null : (int) $parent;
            if ($organization->id === $actor->organizational_unit_id) {
                if ($parent !== $organization->parent_id) {
                    throw ValidationException::withMessages(['parent_id' => 'You cannot move your own administration scope.']);
                }
            } else {
                abort_unless(in_array($parent, Authorization::officeIds($actor->organizational_unit_id), true), 403);
                if (in_array($parent, Authorization::officeIds($organization->id), true)) {
                    throw ValidationException::withMessages(['parent_id' => 'An office cannot be its own parent or a child of its descendants.']);
                }
            }
            $before = $organization->only(['name', 'parent_id']);
            $organization->update($request->validated());
            AuditLog::record($actor, 'organization.updated', $organization, [
                'before' => $before, 'after' => $organization->only(['name', 'parent_id']),
            ]);
        });

        return to_route('admin.organizations.index');
    }
}
