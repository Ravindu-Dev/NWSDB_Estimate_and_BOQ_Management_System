<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BootstrapAdministrator extends Command
{
    protected $signature = 'estiboq:bootstrap-admin {employee_number}';

    protected $description = 'Provision the first office-scoped administrator from an existing active employee';

    public function handle(): int
    {
        try {
            DB::transaction(function (): void {
                $role = Role::query()->where('key', 'system-administrator')->lockForUpdate()->firstOrFail();
                if (User::query()->where('is_active', true)->get()->contains(
                    fn (User $user) => $user->hasPermission('users.manage') && $user->hasPermission('roles.manage'),
                )) {
                    throw ValidationException::withMessages(['administrator' => 'An active administrator already exists. Use authorized account management instead.']);
                }
                $user = User::query()->where('employee_number', $this->argument('employee_number'))->where('is_active', true)->firstOrFail();
                $user->roles()->syncWithoutDetaching([$role->id]);
                AuditLog::record($user, 'administrator.bootstrapped', $user, [
                    'role' => $role->key, 'scope' => 'own office and descendants',
                ]);
                $this->info('First administrator provisioned for the employee office and its descendants.');
            });
        } catch (ModelNotFoundException|ValidationException $exception) {
            $this->error($exception instanceof ValidationException ? $exception->getMessage()
                : 'Seed the authorization presets and supply an existing active employee number.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
