<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstimateRequest;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Estimate;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EstimateController extends Controller
{
    public function create(Project $project): Response
    {
        Gate::authorize('create', [Estimate::class, $project]);

        return Inertia::render('estimates/form', [
            'project' => $this->projectData($project), 'estimate' => null,
            'defaultDate' => now('Asia/Colombo')->toDateString(),
        ]);
    }

    public function store(EstimateRequest $request, Project $project): RedirectResponse
    {
        $estimate = DB::transaction(function () use ($request, $project): Estimate {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $actor = $request->user()->refresh();
            Gate::authorize('create', [Estimate::class, $project]);
            $next = $project->next_estimate_number;
            if ($next >= 4294967295) {
                throw ValidationException::withMessages(['title' => 'This project has reached its estimate numbering limit.']);
            }
            $estimate = new Estimate;
            $estimate->forceFill([
                ...$request->validated(),
                'project_id' => $project->id,
                'estimate_number' => str_pad((string) $next, 3, '0', STR_PAD_LEFT),
                'status' => Estimate::DRAFT, 'created_by' => $actor->id,
            ])->save();
            $project->forceFill(['next_estimate_number' => $next + 1])->save();
            AuditLog::record($actor, 'estimate.created', $estimate, [
                'project_id' => $project->id, 'estimate_number' => $estimate->estimate_number,
            ], $project->organizational_unit_id);

            return $estimate;
        }, 3);

        return to_route('projects.estimates.show', [$project, $estimate]);
    }

    public function show(Request $request, Project $project, Estimate $estimate): Response
    {
        Gate::authorize('view', $estimate);

        return Inertia::render('estimates/show', [
            'project' => $this->projectData($project),
            'estimate' => [
                ...$this->estimateData($estimate), 'creator' => $estimate->creator->name,
            ],
            'canUpdate' => Gate::allows('update', $estimate),
            'canViewBills' => $request->user()->hasPermission('bills.view'),
            'canCreateBill' => Gate::allows('create', [Bill::class, $estimate]),
            'bills' => $request->user()->hasPermission('bills.view')
                ? $estimate->bills()->with('items')->orderBy('id')->get()->map(fn (Bill $bill) => [
                    ...$bill->only(['id', 'bill_number', 'title']), 'total' => $bill->total(),
                ])
                : null,
            'estimateTotal' => $request->user()->hasPermission('bills.view') ? $estimate->total() : null,
        ]);
    }

    public function edit(Project $project, Estimate $estimate): Response
    {
        Gate::authorize('update', $estimate);

        return Inertia::render('estimates/form', [
            'project' => $this->projectData($project), 'estimate' => $this->estimateData($estimate),
            'defaultDate' => now('Asia/Colombo')->toDateString(),
        ]);
    }

    public function update(EstimateRequest $request, Project $project, Estimate $estimate): RedirectResponse
    {
        DB::transaction(function () use ($request, $project, $estimate): void {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $estimate = $project->estimates()->whereKey($estimate->id)->lockForUpdate()->firstOrFail();
            $actor = $request->user()->refresh();
            Gate::authorize('update', $estimate);
            $estimate->fill($request->validated());
            $changed = array_keys($estimate->getDirty());
            $estimate->save();
            if ($changed !== []) {
                // Keep confidential estimate text out of administration audit history.
                AuditLog::record($actor, 'estimate.updated', $estimate, [
                    'project_id' => $project->id, 'estimate_number' => $estimate->estimate_number,
                    'changed_fields' => $changed,
                ], $project->organizational_unit_id);
            }
        }, 3);

        return to_route('projects.estimates.show', [$project, $estimate]);
    }

    /** @return array<string, mixed> */
    private function projectData(Project $project): array
    {
        return $project->only(['id', 'name', 'contract_number']);
    }

    /** @return array<string, mixed> */
    private function estimateData(Estimate $estimate): array
    {
        return [
            ...$estimate->only(['id', 'estimate_number', 'title', 'description', 'status']),
            'estimate_date' => $estimate->estimate_date->format('Y-m-d'),
        ];
    }
}
