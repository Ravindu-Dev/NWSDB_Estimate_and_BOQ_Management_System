<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Authorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        return Inertia::render('admin/audit/index', [
            'logs' => AuditLog::query()->whereIn('organizational_unit_id', Authorization::officeIds($request->user()->organizational_unit_id))
                ->with('actor:id,name,employee_number')->latest('id')->paginate(25)->through(fn (AuditLog $log) => [
                    'id' => $log->id, 'action' => $log->action, 'actor' => $log->actor->name ?? 'Removed account',
                    'target_type' => class_basename($log->target_type), 'target_id' => $log->target_id,
                    'details' => $log->details, 'created_at' => $log->created_at->toIso8601String(),
                ]),
        ]);
    }
}
