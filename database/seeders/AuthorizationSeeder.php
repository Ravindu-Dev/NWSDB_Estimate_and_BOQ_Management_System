<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Authorization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (Authorization::PERMISSIONS as $key => $description) {
                Permission::updateOrCreate(['key' => $key], ['description' => $description]);
            }

            $roles = [
                'engineering-assistant' => 'Engineering Assistant',
                'quantity-surveyor' => 'Quantity Surveyor',
                'engineer' => 'Engineer',
                'chief-engineer' => 'Chief Engineer',
                'agm-development' => 'AGM (Development)',
                'agm-operations-maintenance' => 'AGM (Operations & Maintenance)',
                'dgm-central' => 'DGM (Central)',
                'regional-additional-general-manager' => 'Regional Additional General Manager',
                'system-administrator' => 'System Administrator',
            ];
            foreach ($roles as $key => $name) {
                $role = Role::updateOrCreate(['key' => $key], [
                    'name' => $name, 'is_system' => true, 'organizational_unit_id' => null,
                    'delegable_permissions' => $key === 'system-administrator' ? array_keys(Authorization::PERMISSIONS) : [],
                ]);
                $keys = match ($key) {
                    'system-administrator' => Authorization::ADMIN,
                    'engineering-assistant' => [...Authorization::READ, ...Authorization::PREPARE],
                    default => Authorization::READ,
                };
                $role->permissions()->sync(Permission::query()->whereIn('key', $keys)->pluck('id'));
            }
        });
    }
}
