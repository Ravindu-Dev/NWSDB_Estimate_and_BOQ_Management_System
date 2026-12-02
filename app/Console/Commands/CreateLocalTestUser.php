<?php

namespace App\Console\Commands;

use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateLocalTestUser extends Command
{
    protected $signature = 'estiboq:create-test-user {employee_number?} {--name=} {--office=Local Development}';

    protected $description = 'Create a local-only employee test account using a hidden temporary-password prompt';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('This command is only available in the local environment.');

            return self::FAILURE;
        }

        $number = $this->argument('employee_number') ?? $this->ask('Employee number');
        $name = $this->option('name') ?: $this->ask('Full name');
        $password = $this->secret('Temporary password (at least 12 characters)');
        $confirmation = $this->secret('Confirm temporary password');
        $data = [
            'employee_number' => $number,
            'name' => $name,
            'office' => $this->option('office'),
            'password' => $password,
            'password_confirmation' => $confirmation,
        ];
        $validator = Validator::make($data, [
            'employee_number' => ['required', 'string', 'max:255', 'regex:/\A[0-9]+\z/', Rule::unique('users')],
            'name' => ['required', 'string', 'max:255'],
            'office' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data): void {
            $office = OrganizationalUnit::firstOrCreate(['name' => $data['office']]);
            $user = new User;
            $user->forceFill([
                'employee_number' => $data['employee_number'],
                'name' => $data['name'],
                'email' => null,
                'organizational_unit_id' => $office->id,
                'password' => $data['password'],
                'is_active' => true,
                'must_change_password' => true,
            ])->save();
        });

        $this->info('Local test employee created. Sign in and change the temporary password before continuing.');

        return self::SUCCESS;
    }
}
