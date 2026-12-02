<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectMemberRequest;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProjectMembershipController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewMemberships', Project::class);
        $search = mb_substr($request->string('search')->toString(), 0, 100);

        return Inertia::render('admin/project-memberships/index', [
            'projects' => Project::query()
                ->whereIn('organizational_unit_id', Authorization::officeIds($request->user()->organizational_unit_id))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')->orWhere('contract_number', 'like', '%'.$search.'%')))
                ->with('organizationalUnit:id,name')->withCount('members')->orderBy('name')->orderBy('id')
                ->paginate(20)->withQueryString()->through(fn (Project $project) => [
                    'id' => $project->id, 'name' => $project->name, 'contract_number' => $project->contract_number,
                    'office' => $project->organizationalUnit->name, 'members_count' => $project->members_count,
                ]),
            'search' => $search,
        ]);
    }

    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('manageMembers', $project);
        $search = mb_substr($request->string('search')->toString(), 0, 100);
        $members = $project->members()->orderBy('name')->get();

        return Inertia::render('admin/project-memberships/edit', [
            'project' => [
                ...$project->only(['id', 'name', 'contract_number']), 'office' => $project->organizationalUnit->name,
            ],
            'members' => $members->map(fn (User $member) => [
                'id' => $member->id, 'name' => $member->name, 'employee_number' => $member->employee_number,
                'has_access' => $member->hasPermission('projects.view') &&
                    $member->organizational_unit_id === $project->organizational_unit_id,
            ]),
            'candidates' => User::query()->where('organizational_unit_id', $project->organizational_unit_id)
                ->where('is_active', true)->whereNotIn('id', $members->modelKeys())
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')->orWhere('employee_number', 'like', '%'.$search.'%')))
                ->orderBy('name')->get()->filter(fn (User $user) => $user->hasPermission('projects.view'))
                ->take(50)->map(fn (User $user) => $user->only(['id', 'name', 'employee_number']))->values(),
            'search' => $search, 'canOpenProject' => Gate::allows('view', $project),
        ]);
    }

    public function store(ProjectMemberRequest $request, Project $project): RedirectResponse
    {
        DB::transaction(function () use ($request, $project): void {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $actor = $request->user()->refresh();
            Gate::authorize('manageMembers', $project);
            $member = User::query()->whereKey($request->validated('user_id'))->lockForUpdate()->firstOrFail();
            if (! $member->is_active || $member->organizational_unit_id !== $project->organizational_unit_id
                || ! $member->hasPermission('projects.view')) {
                throw ValidationException::withMessages(['user_id' => 'Select an active employee in this project office with project viewing permission.']);
            }
            $changes = $project->members()->syncWithoutDetaching([$member->id]);
            if ($changes['attached'] !== []) {
                AuditLog::record($actor, 'project.member_added', $project, [
                    'user_id' => $member->id, 'employee_number' => $member->employee_number,
                ], $project->organizational_unit_id);
            }
        });

        return to_route('admin.project-memberships.edit', $project);
    }

    public function destroy(Request $request, Project $project, User $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);
        DB::transaction(function () use ($request, $project, $member): void {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $actor = $request->user()->refresh();
            Gate::authorize('manageMembers', $project);
            abort_unless($project->members()->where('users.id', $member->id)->exists(), 404);
            $project->members()->detach($member->id);
            AuditLog::record($actor, 'project.member_removed', $project, [
                'user_id' => $member->id, 'employee_number' => $member->employee_number,
            ], $project->organizational_unit_id);
        });

        return to_route('admin.project-memberships.edit', $project);
    }
}
