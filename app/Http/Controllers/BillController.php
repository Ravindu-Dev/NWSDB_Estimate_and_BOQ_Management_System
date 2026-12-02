<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBillRequest;
use App\Http\Requests\StoreBillRequest;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Estimate;
use App\Models\Project;
use App\Support\BillRows;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    public function create(Project $project, Estimate $estimate): Response
    {
        Gate::authorize('create', [Bill::class, $estimate]);

        return Inertia::render('bills/create', [
            'project' => $project->only(['id', 'name', 'contract_number']),
            'estimate' => $estimate->only(['id', 'estimate_number', 'title']),
            'defaultTitle' => $estimate->bills()->exists() ? '' : 'General Items',
        ]);
    }

    public function store(StoreBillRequest $request, Project $project, Estimate $estimate): RedirectResponse
    {
        $bill = DB::transaction(function () use ($request, $project, $estimate): Bill {
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $estimate = $project->estimates()->whereKey($estimate->id)->lockForUpdate()->firstOrFail();
            $actor = $request->user()->refresh();
            Gate::authorize('create', [Bill::class, $estimate]);
            $next = $estimate->next_bill_number;
            if ($next >= 4294967295) {
                throw ValidationException::withMessages(['title' => 'This estimate has reached its bill numbering limit.']);
            }
            $bill = new Bill;
            $bill->forceFill([
                'estimate_id' => $estimate->id, 'bill_number' => str_pad((string) $next, 2, '0', STR_PAD_LEFT),
                'title' => $request->validated('title'), 'lock_version' => 0,
            ])->save();
            $estimate->forceFill(['next_bill_number' => $next + 1])->save();
            AuditLog::record($actor, 'bill.created', $bill, [
                'project_id' => $project->id, 'estimate_id' => $estimate->id, 'bill_number' => $bill->bill_number,
            ], $project->organizational_unit_id);

            return $bill;
        }, 3);

        return to_route('projects.estimates.bills.show', [$project, $estimate, $bill]);
    }

    public function show(Project $project, Estimate $estimate, Bill $bill): Response
    {
        Gate::authorize('view', $bill);
        $bill->load('items');

        return Inertia::render('bills/show', [
            'project' => $project->only(['id', 'name', 'contract_number']),
            'estimate' => $estimate->only(['id', 'estimate_number', 'title']),
            'bill' => [
                ...$bill->only(['id', 'bill_number', 'title', 'lock_version']),
                'items' => $bill->items->map(fn (BillItem $item) => $item->only([
                    'id', 'row_type', 'item_number', 'sls_code', 'description', 'unit', 'quantity', 'rate', 'amount',
                ])),
                'total' => $bill->total(),
            ],
            'estimateTotal' => $estimate->total(),
            'canUpdate' => Gate::allows('update', $bill),
        ]);
    }

    public function update(SaveBillRequest $request, Project $project, Estimate $estimate, Bill $bill): RedirectResponse
    {
        DB::transaction(function () use ($request, $project, $estimate, $bill): void {
            Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $estimate = $project->estimates()->whereKey($estimate->id)->lockForUpdate()->firstOrFail();
            $bill = $estimate->bills()->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            $actor = $request->user()->refresh();
            Gate::authorize('update', $bill);
            if ((int) $request->validated('version') !== $bill->lock_version) {
                throw ValidationException::withMessages(['version' => 'This bill was saved by someone else. Reload it before making further changes.']);
            }
            $rows = BillRows::normalize($request->validated('items'));
            $existing = $bill->items()->get()->keyBy('id');
            foreach ($rows as $index => $row) {
                if ($row['id'] !== null && ! $existing->has($row['id'])) {
                    throw ValidationException::withMessages(['items.'.$index.'.id' => 'The saved row does not belong to this bill.']);
                }
            }
            // Free the numbers first so swapping two existing item numbers is valid.
            $bill->items()->update(['item_number' => null]);
            $existing = $bill->items()->get()->keyBy('id');
            $kept = [];
            foreach ($rows as $row) {
                $id = $row['id'];
                unset($row['id']);
                $item = $id === null ? new BillItem : $existing->get($id);
                if ($item === null) {
                    throw ValidationException::withMessages(['items' => 'A saved row is unavailable. Reload the bill.']);
                }
                $item->fill($row);
                $item->bill_id = $bill->id;
                $item->save();
                $kept[] = $item->id;
            }
            $bill->items()->whereNotIn('id', $kept)->delete();
            $bill->forceFill(['title' => $request->validated('title'), 'lock_version' => $bill->lock_version + 1])->save();
            AuditLog::record($actor, 'bill.saved', $bill, [
                'project_id' => $project->id, 'estimate_id' => $estimate->id,
                'row_count' => count($rows), 'version' => $bill->lock_version,
            ], $project->organizational_unit_id);
        }, 3);

        return to_route('projects.estimates.bills.show', [$project, $estimate, $bill]);
    }
}
