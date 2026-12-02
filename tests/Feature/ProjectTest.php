<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\OrganizationalUnit;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $role = 'engineering-assistant', ?int $officeId = null): User
    {
        $user = User::factory()->create($officeId ? ['organizational_unit_id' => $officeId] : []);
        $user->roles()->attach(Role::where('key', $role)->firstOrFail());

        return $user;
    }

    private function project(User $owner, string $name = 'Water supply improvement'): Project
    {
        $project = Project::create([
            'name' => $name, 'contract_number' => 'NWSDB-2026-01',
            'location' => 'Central region', 'description' => 'Private project description',
            'organizational_unit_id' => $owner->organizational_unit_id, 'created_by' => $owner->id,
        ]);
        $project->members()->attach($owner);

        return $project;
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'name' => 'New water supply project', 'contract_number' => 'NWSDB-2026-02',
            'location' => 'Kandy', 'description' => 'Project scope and notes',
        ];
    }

    public function test_preparer_creates_project_with_atomic_creator_membership_and_can_reopen_it(): void
    {
        $owner = $this->employee();
        $this->actingAs($owner)->post(route('projects.store'), $this->payload())->assertSessionHasNoErrors();
        $project = Project::firstOrFail();
        $this->assertSame($owner->id, $project->created_by);
        $this->assertSame($owner->organizational_unit_id, $project->organizational_unit_id);
        $this->assertTrue($project->members()->where('users.id', $owner->id)->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.created', 'target_id' => $project->id]);

        $this->get(route('projects.show', $project))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')->where('project.description', 'Project scope and notes')
            ->where('canUpdate', true)->where('canManageMembers', false));
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 1)->where('projects.data.0.id', $project->id)->where('canCreate', true));
    }

    public function test_project_creator_and_office_cannot_be_forged_even_as_null_values(): void
    {
        $owner = $this->employee();
        $other = $this->employee();
        $this->actingAs($owner);
        foreach ([
            ['created_by' => $other->id], ['organizational_unit_id' => $other->organizational_unit_id],
            ['created_by' => null], ['member_ids' => [$other->id]],
        ] as $forgery) {
            $this->post(route('projects.store'), [...$this->payload(), ...$forgery])->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_members', 0);
    }

    public function test_permitted_member_edits_details_without_changing_project_identity(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => 'Updated project', 'contract_number' => '', 'location' => '', 'description' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.show', $project));

        $this->assertSame('Updated project', $project->fresh()->name);
        $this->assertNull($project->fresh()->contract_number);
        $this->assertSame($owner->id, $project->fresh()->created_by);
        $this->assertSame($owner->organizational_unit_id, $project->fresh()->organizational_unit_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.updated']);
    }

    public function test_invalid_project_input_is_rejected_without_partial_changes(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner)->post(route('projects.store'), ['name' => '   '])->assertSessionHasErrors('name');
        $this->put(route('projects.update', $project), [
            'name' => 'Attempted update', 'description' => str_repeat('x', 10001),
        ])->assertSessionHasErrors('description');
        $this->assertSame('Water supply improvement', $project->fresh()->name);
        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_guests_must_sign_in_before_opening_projects_or_memberships(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        foreach (['projects.index', 'projects.create', 'admin.project-memberships.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->get(route('projects.show', $project))->assertRedirect(route('login'));
        $this->get(route('admin.project-memberships.edit', $project))->assertRedirect(route('login'));
    }

    public function test_read_only_member_can_open_but_cannot_create_or_edit_projects(): void
    {
        $reader = $this->employee('engineer');
        $project = $this->project($reader);
        $this->actingAs($reader)->get(route('projects.show', $project))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false));
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('canCreate', false));
        $this->get(route('projects.create'))->assertForbidden();
        $this->post(route('projects.store'), $this->payload())->assertForbidden();
        $this->get(route('projects.edit', $project))->assertForbidden();
        $this->put(route('projects.update', $project), $this->payload())->assertForbidden();
    }

    public function test_unrelated_same_office_user_cannot_list_open_or_edit_a_project(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $unrelated = $this->employee('engineering-assistant', $owner->organizational_unit_id);
        $this->actingAs($unrelated)->get(route('projects.index', ['search' => 'NWSDB-2026-01']))
            ->assertInertia(fn (Assert $page) => $page->has('projects.data', 0));
        $this->get(route('projects.show', $project))->assertForbidden();
        $this->get(route('projects.edit', $project))->assertForbidden();
        $this->put(route('projects.update', $project), $this->payload())->assertForbidden();
    }

    public function test_membership_does_not_bypass_office_scope_even_for_a_senior_role(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $outsider = $this->employee('dgm-central');
        $project->members()->attach($outsider);
        $this->actingAs($outsider)->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 0));
        $this->get(route('projects.show', $project))->assertForbidden();
    }

    public function test_administrator_manages_metadata_without_project_content_access(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $this->actingAs($admin)->get(route('projects.index'))->assertForbidden();
        $this->get(route('projects.show', $project))->assertForbidden();
        $this->get(route('admin.project-memberships.index'))->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 1)->missing('projects.data.0.description')->missing('projects.data.0.location'));
        $this->get(route('admin.project-memberships.edit', $project))->assertInertia(fn (Assert $page) => $page
            ->where('project.id', $project->id)->where('canOpenProject', false)
            ->missing('project.description')->missing('project.location')->missing('project.estimates')
            ->missing('members.0.password'));
    }

    public function test_authorized_administrator_adds_reader_and_duplicate_add_is_idempotent(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $reader = $this->employee('engineer', $owner->organizational_unit_id);
        $this->actingAs($admin);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('admin.project-memberships.store', $project), ['user_id' => $reader->id])
                ->assertSessionHasNoErrors()->assertRedirect(route('admin.project-memberships.edit', $project));
        }
        $this->assertSame(2, $project->members()->count());
        $this->assertSame(1, AuditLog::where('action', 'project.member_added')->count());
        $this->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($reader)->get(route('projects.show', $project))->assertOk();
    }

    public function test_creator_has_no_implicit_membership_management_permission(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $reader = $this->employee('engineer', $owner->organizational_unit_id);
        $this->actingAs($owner)->get(route('admin.project-memberships.edit', $project))->assertForbidden();
        $this->post(route('admin.project-memberships.store', $project), ['user_id' => $reader->id])->assertForbidden();
        $this->delete(route('admin.project-memberships.destroy', [$project, $owner]))->assertForbidden();
    }

    public function test_member_removal_revokes_view_and_edit_access_immediately(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $this->actingAs($admin)->delete(route('admin.project-memberships.destroy', [$project, $owner]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.member_removed', 'target_id' => $project->id]);

        $this->actingAs($owner)->get(route('projects.show', $project))->assertForbidden();
        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->has('projects.data', 0));
        $this->put(route('projects.update', $project), $this->payload())->assertForbidden();
        $this->actingAs($admin)->post(route('admin.project-memberships.store', $project), ['user_id' => $owner->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk();
    }

    public function test_forged_member_parent_does_not_remove_members_from_another_project(): void
    {
        $owner = $this->employee();
        $first = $this->project($owner, 'First project');
        $second = $this->project($owner, 'Second project');
        $reader = $this->employee('engineer', $owner->organizational_unit_id);
        $second->members()->attach($reader);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $this->actingAs($admin)->delete(route('admin.project-memberships.destroy', [$first, $reader]))->assertNotFound();
        $this->assertTrue($second->members()->where('users.id', $reader->id)->exists());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_inactive_out_of_office_and_unpermitted_members_cannot_be_added(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $inactive = $this->employee('engineer', $owner->organizational_unit_id);
        $inactive->forceFill(['is_active' => false])->save();
        $outsider = $this->employee('engineer');
        $unpermitted = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $this->actingAs($admin);
        foreach ([$inactive, $outsider, $unpermitted, $admin] as $invalid) {
            $this->post(route('admin.project-memberships.store', $project), ['user_id' => $invalid->id])
                ->assertSessionHasErrors('user_id');
        }
        $this->assertSame(1, $project->members()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_membership_administration_does_not_cross_office_boundaries(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $admin = $this->employee('system-administrator');
        $this->actingAs($admin)->get(route('admin.project-memberships.index'))->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 0));
        $this->get(route('admin.project-memberships.edit', $project))->assertForbidden();
        $this->post(route('admin.project-memberships.store', $project), ['user_id' => $owner->id])->assertForbidden();
        $this->delete(route('admin.project-memberships.destroy', [$project, $owner]))->assertForbidden();
    }

    public function test_parent_office_administrator_can_manage_child_metadata_but_not_content(): void
    {
        $admin = $this->employee('system-administrator');
        $office = OrganizationalUnit::create(['name' => 'Child office', 'parent_id' => $admin->organizational_unit_id]);
        $owner = $this->employee('engineering-assistant', $office->id);
        $project = $this->project($owner);
        $reader = $this->employee('engineer', $office->id);
        $this->actingAs($admin)->get(route('admin.project-memberships.edit', $project))->assertOk();
        $this->post(route('admin.project-memberships.store', $project), ['user_id' => $reader->id])->assertSessionHasNoErrors();
        $this->get(route('projects.show', $project))->assertForbidden();
    }

    public function test_permission_revocation_and_office_reassignment_override_stale_membership(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner);
        $owner->roles()->detach();
        $this->get(route('projects.show', $project))->assertForbidden();
        $owner->roles()->attach(Role::where('key', 'engineering-assistant')->firstOrFail());
        $otherOffice = OrganizationalUnit::create(['name' => 'Another office']);
        $owner->forceFill(['organizational_unit_id' => $otherOffice->id])->save();
        $this->get(route('projects.show', $project))->assertForbidden();
        $this->assertTrue($project->members()->where('users.id', $owner->id)->exists());
    }

    public function test_project_deletion_is_not_exposed(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner)->delete('/projects/'.$project->id)->assertMethodNotAllowed();
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_audit_failure_rolls_back_project_and_creator_membership(): void
    {
        $owner = $this->employee();
        AuditLog::creating(fn () => throw new RuntimeException('Simulated audit failure'));
        try {
            $this->withoutExceptionHandling()->actingAs($owner)->post(route('projects.store'), $this->payload());
            $this->fail('Expected the audit write to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit failure', $exception->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_members', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
