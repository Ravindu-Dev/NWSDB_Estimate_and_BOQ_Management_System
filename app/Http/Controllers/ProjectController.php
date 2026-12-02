<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\AuditLog;
use App\Models\Estimate;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);
        $search = mb_substr($request->string('search')->toString(), 0, 100);

        return Inertia::render('projects/index', [
            'projects' => Project::query()->visibleTo($request->user())
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')->orWhere('contract_number', 'like', '%'.$search.'%')))
                ->with('organizationalUnit:id,name')->orderBy('name')->orderBy('id')
                ->paginate(20)->withQueryString()->through(fn (Project $project) => [
                    'id' => $project->id, 'name' => $project->name, 'contract_number' => $project->contract_number,
                    'office' => $project->organizationalUnit->name, 'can_update' => Gate::allows('update', $project),
                ]),
            'search' => $search,
            'canCreate' => Gate::allows('create', Project::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('projects/form', [
            'project' => null, 'office' => $request->user()->organizationalUnit->name,
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = DB::transaction(function () use ($request): Project {
            $actor = $request->user()->refresh();
            Gate::authorize('create', Project::class);
            $project = Project::create([
                ...$request->validated(),
                'organizational_unit_id' => $actor->organizational_unit_id, 'created_by' => $actor->id,
            ]);
            $project->members()->attach($actor->id);
            AuditLog::record($actor, 'project.created', $project, [
                'name' => $project->name, 'contract_number' => $project->contract_number,
                'created_by' => $actor->id, 'member_added' => $actor->id,
            ], $project->organizational_unit_id);

            return $project;
        });

        return to_route('projects.show', $project);
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('projects/show', [
            'project' => [
                ...$project->only(['id', 'name', 'contract_number', 'location', 'description']),
                'office' => $project->organizationalUnit->name,
                'creator' => $project->creator->name,
            ],
            'canViewEstimates' => $request->user()->hasPermission('estimates.view'),
            'canCreateEstimate' => Gate::allows('create', [Estimate::class, $project]),
            'estimates' => $request->user()->hasPermission('estimates.view')
                ? $project->estimates()->orderByDesc('id')->paginate(10, ['*'], 'estimates_page')
                    ->withQueryString()->through(fn (Estimate $estimate) => [
                        ...$estimate->only(['id', 'estimate_number', 'title', 'status']),
                        'estimate_date' => $estimate->estimate_date->format('Y-m-d'),
                        'can_update' => Gate::allows('update', $estimate),
                    ])
                : null,
            'canUpdate' => Gate::allows('update', $project),
            'canManageMembers' => Gate::allows('manageMembers', $project),
        ]);
    }

    public function edit(Project $project): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('projects/form', [
            'project' => $project->only(['id', 'name', 'contract_number', 'location', 'description']),
            'office' => $project->organizationalUnit->name,
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        DB::transaction(function () use ($request, $project): void {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $actor = $request->user()->refresh();
            Gate::authorize('update', $project);
            $before = $project->only(['name', 'contract_number', 'location']);
            $project->fill($request->validated());
            $changed = array_keys($project->getDirty());
            $project->save();
            if ($changed !== []) {
                AuditLog::record($actor, 'project.updated', $project, [
                    'changed_fields' => $changed, 'before' => $before,
                    'after' => $project->only(['name', 'contract_number', 'location']),
                ], $project->organizational_unit_id);
            }
        });

        return to_route('projects.show', $project);
    }
}
