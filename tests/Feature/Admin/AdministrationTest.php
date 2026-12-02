<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Authorization;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(?int $officeId = null): User
    {
        $user = User::factory()->create($officeId ? ['organizational_unit_id' => $officeId] : []);
        $user->roles()->attach(Role::where('key', 'system-administrator')->firstOrFail());

        return $user;
    }

    /** @return array<string, mixed> */
    private function employeeData(int $officeId): array
    {
        return [
            'employee_number' => '000777', 'name' => 'New Employee', 'email' => null,
            'organizational_unit_id' => $officeId, 'is_active' => true,
            'password' => 'Temporary-test-123!', 'password_confirmation' => 'Temporary-test-123!',
            'role_ids' => [], 'permission_ids' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function updateData(User $user): array
    {
        return [
            'name' => $user->name, 'email' => $user->email,
            'organizational_unit_id' => $user->organizational_unit_id, 'is_active' => $user->is_active,
            'role_ids' => $user->roles()->pluck('roles.id')->all(),
            'permission_ids' => $user->permissions()->pluck('permissions.id')->all(),
        ];
    }

    public function test_nine_presets_and_fourteen_permissions_are_seeded_idempotently(): void
    {
        $this->seed(AuthorizationSeeder::class);
        $this->assertDatabaseCount('roles', 9);
        $this->assertDatabaseCount('permissions', 14);
        $this->assertSame(9, Role::where('is_system', true)->count());
    }

    public function test_administrator_delegation_does_not_grant_estimate_content_access(): void
    {
        $admin = $this->administrator();
        foreach (Authorization::ADMIN as $key) {
            $this->assertTrue($admin->hasPermission($key));
        }
        foreach ([...Authorization::READ, ...Authorization::PREPARE] as $key) {
            $this->assertFalse($admin->hasPermission($key));
            $this->assertFalse(Gate::forUser($admin)->allows($key));
        }
        $this->assertContains('estimates.create', Authorization::grantable($admin));
    }

    public function test_engineering_assistants_prepare_but_engineers_and_qs_do_not(): void
    {
        foreach (['engineering-assistant', 'engineer', 'quantity-surveyor'] as $key) {
            $user = User::factory()->create();
            $user->roles()->attach(Role::where('key', $key)->firstOrFail());
            $this->assertTrue($user->hasPermission('estimates.view'));
            $this->assertSame($key === 'engineering-assistant', $user->hasPermission('estimates.create'));
        }
    }

    public function test_ordinary_employees_are_denied_administration_pages_and_mutations(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['admin.users.index', 'admin.users.create', 'admin.roles.index', 'admin.roles.create', 'admin.organizations.index', 'admin.audit.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->post(route('admin.users.store'), $this->employeeData($user->organizational_unit_id))->assertForbidden();
        $this->post(route('admin.roles.store'), ['name' => 'Escalation', 'permission_ids' => []])->assertForbidden();
        $this->post(route('admin.organizations.store'), ['name' => 'Escalation', 'parent_id' => $user->organizational_unit_id])->assertForbidden();
    }

    public function test_administrator_creates_employee_and_assigns_preparer_without_gaining_content_access(): void
    {
        $admin = $this->administrator();
        $data = $this->employeeData($admin->organizational_unit_id);
        $data['role_ids'] = [Role::where('key', 'engineering-assistant')->value('id')];
        $this->actingAs($admin)->post(route('admin.users.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $employee = User::where('employee_number', '000777')->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $employee->password));
        $this->assertTrue($employee->must_change_password);
        $this->assertNull($employee->email);
        $this->assertTrue($employee->hasPermission('estimates.create'));
        $this->assertFalse($admin->hasPermission('estimates.view'));
        $log = AuditLog::where('action', 'user.created')->firstOrFail();
        $this->assertStringNotContainsString($data['password'], json_encode($log->details));
        $this->assertArrayNotHasKey('password', $log->details);
    }

    public function test_office_scope_applies_to_lists_direct_urls_and_account_creation(): void
    {
        $admin = $this->administrator();
        $outsider = User::factory()->create();
        $child = OrganizationalUnit::create(['name' => 'Child office', 'parent_id' => $admin->organizational_unit_id]);
        $member = User::factory()->create(['organizational_unit_id' => $child->id]);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 2)->where('users.data', fn ($data) => ! collect($data)->pluck('id')->contains($outsider->id)));
        $this->get(route('admin.users.edit', $member))->assertOk();
        $this->get(route('admin.users.edit', $outsider))->assertForbidden();
        $this->put(route('admin.users.update', $outsider), $this->updateData($outsider))->assertForbidden();
        $this->post(route('admin.users.store'), $this->employeeData($outsider->organizational_unit_id))->assertForbidden();
        $this->assertDatabaseMissing('users', ['employee_number' => '000777']);
    }

    public function test_account_manager_cannot_grant_roles_or_direct_permissions_without_access_authority(): void
    {
        $manager = User::factory()->create();
        $manager->permissions()->attach(Permission::where('key', 'users.manage')->firstOrFail());
        $this->actingAs($manager)->post(route('admin.users.store'), $this->employeeData($manager->organizational_unit_id))
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['employee_number' => '000777']);
    }

    public function test_limited_role_manager_cannot_grant_permissions_they_cannot_delegate(): void
    {
        $manager = User::factory()->create();
        $manager->permissions()->attach(Permission::whereIn('key', ['users.manage', 'roles.manage'])->pluck('id'));
        $this->actingAs($manager)->post(route('admin.roles.store'), [
            'name' => 'Forged preparer', 'permission_ids' => [Permission::where('key', 'estimates.create')->value('id')],
        ])->assertSessionHasErrors('permission_ids');
        $this->assertDatabaseMissing('roles', ['name' => 'Forged preparer']);
    }

    public function test_individual_grant_revocation_preserves_inherited_permissions(): void
    {
        $admin = $this->administrator();
        $employee = User::factory()->create(['organizational_unit_id' => $admin->organizational_unit_id]);
        $employee->roles()->attach(Role::where('key', 'engineer')->firstOrFail());
        $employee->permissions()->attach(Permission::whereIn('key', ['estimates.view', 'audit_logs.view'])->pluck('id'));
        $this->actingAs($admin)->put(route('admin.users.update', $employee), [
            ...$this->updateData($employee), 'permission_ids' => [],
        ])->assertSessionHasNoErrors();

        $this->assertTrue($employee->hasPermission('estimates.view'));
        $this->assertFalse($employee->hasPermission('audit_logs.view'));
        $this->get(route('admin.users.edit', $employee))->assertInertia(fn (Assert $page) => $page
            ->where('employee.effective_permissions', ['bills.view', 'estimates.view', 'projects.view'])
            ->where('employee.permission_ids', []));
    }

    public function test_preparation_grants_to_engineer_or_qs_are_rejected_and_rolled_back(): void
    {
        $admin = $this->administrator();
        foreach (['engineer', 'quantity-surveyor'] as $key) {
            $employee = User::factory()->create(['organizational_unit_id' => $admin->organizational_unit_id]);
            $this->actingAs($admin)->put(route('admin.users.update', $employee), [
                ...$this->updateData($employee),
                'role_ids' => [Role::where('key', $key)->value('id')],
                'permission_ids' => [Permission::where('key', 'estimates.create')->value('id')],
            ])->assertSessionHasErrors('permission_ids');
            $this->assertFalse($employee->hasPermission('estimates.create'));
            $this->assertSame(0, $employee->roles()->count());
        }
    }

    public function test_last_active_administrator_cannot_be_deactivated_or_demoted(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            ...$this->updateData($admin), 'is_active' => false,
        ])->assertSessionHasErrors('administration');
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->put(route('admin.users.update', $admin), [
            ...$this->updateData($admin), 'role_ids' => [],
        ])->assertSessionHasErrors('administration');
        $this->assertTrue($admin->hasPermission('roles.manage'));
    }

    public function test_administrator_cannot_add_permissions_to_their_own_account(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            ...$this->updateData($admin),
            'permission_ids' => [Permission::where('key', 'estimates.view')->value('id')],
        ])->assertSessionHasErrors('role_ids');
        $this->assertFalse($admin->hasPermission('estimates.view'));
    }

    public function test_another_administrator_can_be_deactivated_when_backup_remains(): void
    {
        $admin = $this->administrator();
        $other = $this->administrator($admin->organizational_unit_id);
        $oldVersion = $other->session_version;
        $this->actingAs($admin)->put(route('admin.users.update', $other), [
            ...$this->updateData($other), 'is_active' => false,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);
        $this->assertNotSame($oldVersion, $other->fresh()->session_version);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.updated', 'target_id' => $other->id]);
    }

    public function test_admin_password_reset_requires_change_revokes_sessions_and_never_logs_the_secret(): void
    {
        $admin = $this->administrator();
        $employee = User::factory()->create(['organizational_unit_id' => $admin->organizational_unit_id]);
        $oldVersion = $employee->session_version;
        $this->actingAs($admin)->put(route('admin.users.password', $employee), [
            'password' => 'Reset-temporary-123!', 'password_confirmation' => 'Reset-temporary-123!',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $this->assertTrue($employee->fresh()->must_change_password);
        $this->assertTrue(Hash::check('Reset-temporary-123!', $employee->fresh()->password));
        $this->assertNotSame($oldVersion, $employee->fresh()->session_version);
        $log = AuditLog::where('action', 'user.password_reset')->firstOrFail();
        $this->assertSame(['must_change_password' => true], $log->details);
    }

    public function test_custom_role_edits_apply_immediately_and_presets_cannot_be_modified(): void
    {
        $admin = $this->administrator();
        $permission = Permission::where('key', 'bills.view')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Local bill reader', 'permission_ids' => [$permission->id],
        ])->assertSessionHasNoErrors();
        $role = Role::where('name', 'Local bill reader')->firstOrFail();
        $employee = User::factory()->create(['organizational_unit_id' => $admin->organizational_unit_id]);
        $employee->roles()->attach($role);
        $this->assertTrue($employee->hasPermission('bills.view'));
        $this->put(route('admin.roles.update', $role), [
            'name' => 'Local bill reader', 'permission_ids' => [],
        ])->assertSessionHasNoErrors();
        $this->assertFalse($employee->hasPermission('bills.view'));

        $preset = Role::where('key', 'engineer')->firstOrFail();
        $this->put(route('admin.roles.update', $preset), [
            'name' => 'Changed preset', 'permission_ids' => [],
        ])->assertForbidden();
    }

    public function test_custom_role_cannot_be_used_to_bypass_qs_preparation_restriction(): void
    {
        $admin = $this->administrator();
        $role = Role::create(['name' => 'Local reader', 'key' => 'local-reader', 'organizational_unit_id' => $admin->organizational_unit_id]);
        $employee = User::factory()->create(['organizational_unit_id' => $admin->organizational_unit_id]);
        $employee->roles()->attach([$role->id, Role::where('key', 'quantity-surveyor')->value('id')]);
        $this->actingAs($admin)->put(route('admin.roles.update', $role), [
            'name' => $role->name, 'permission_ids' => [Permission::where('key', 'estimates.create')->value('id')],
        ])->assertSessionHasErrors('permission_ids');
        $this->assertFalse($employee->hasPermission('estimates.create'));
    }

    public function test_offices_can_be_created_but_cycles_and_out_of_scope_parents_are_rejected(): void
    {
        $admin = $this->administrator();
        $outsider = OrganizationalUnit::create(['name' => 'Other region']);
        $this->actingAs($admin)->post(route('admin.organizations.store'), [
            'name' => 'Child unit', 'parent_id' => $admin->organizational_unit_id,
        ])->assertSessionHasNoErrors();
        $child = OrganizationalUnit::where('name', 'Child unit')->firstOrFail();
        $this->put(route('admin.organizations.update', $child), [
            'name' => 'Child unit', 'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
        $this->post(route('admin.organizations.store'), [
            'name' => 'Unauthorized unit', 'parent_id' => $outsider->id,
        ])->assertForbidden();
        $this->put(route('admin.organizations.update', $outsider), [
            'name' => 'Unauthorized rename', 'parent_id' => $admin->organizational_unit_id,
        ])->assertForbidden();
    }

    public function test_audit_history_is_scoped_and_administration_responses_hide_secrets(): void
    {
        $admin = $this->administrator();
        $outsider = $this->administrator();
        AuditLog::record($outsider, 'outside.action', $outsider, ['note' => 'Outside scope']);
        AuditLog::record($admin, 'inside.action', $admin, ['note' => 'Within scope']);

        $this->actingAs($admin)->get(route('admin.audit.index'))->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)->where('logs.data.0.action', 'inside.action'));
        $this->get(route('admin.users.edit', $admin))->assertInertia(fn (Assert $page) => $page
            ->missing('employee.password')->missing('employee.remember_token')->missing('employee.session_version')
            ->missing('auth.user.password')->missing('auth.user.session_version'));
    }

    public function test_bootstrap_provisions_only_the_first_active_administrator_and_is_audited(): void
    {
        $user = User::factory()->create(['employee_number' => '000001']);
        $this->artisan('estiboq:bootstrap-admin', ['employee_number' => '000001'])->assertSuccessful();
        $this->assertTrue($user->hasPermission('users.manage'));
        $this->assertFalse($user->hasPermission('estimates.view'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'administrator.bootstrapped']);
        $this->artisan('estiboq:bootstrap-admin', ['employee_number' => '000001'])->assertFailed();
    }
}
