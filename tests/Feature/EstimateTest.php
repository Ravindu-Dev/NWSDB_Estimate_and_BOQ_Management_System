<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Estimate;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class EstimateTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $role = 'engineering-assistant', ?int $office = null): User
    {
        $user = User::factory()->create($office ? ['organizational_unit_id' => $office] : []);
        $user->roles()->attach(Role::where('key', $role)->firstOrFail());

        return $user;
    }

    private function project(User $owner): Project
    {
        $project = Project::create([
            'name' => 'Water supply project', 'contract_number' => 'NWSDB-2026-01',
            'organizational_unit_id' => $owner->organizational_unit_id, 'created_by' => $owner->id,
        ]);
        $project->members()->attach($owner);

        return $project;
    }

    private function draft(Project $project): Estimate
    {
        $estimate = new Estimate;
        $estimate->forceFill([
            'project_id' => $project->id, 'estimate_number' => '001',
            'title' => 'Confidential estimate title', 'description' => 'Confidential estimate description',
            'estimate_date' => '2026-12-01', 'status' => 'draft', 'created_by' => $project->created_by,
        ])->save();

        return $estimate;
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return ['title' => 'Draft estimate', 'estimate_date' => '2026-12-01', 'description' => 'Confidential estimate notes'];
    }

    public function test_preparer_creates_and_reopens_a_draft_with_empty_bills_and_zero_total(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner)->post(route('projects.estimates.store', $project), $this->payload())
            ->assertSessionHasNoErrors();
        $estimate = Estimate::firstOrFail();
        $this->assertSame('001', $estimate->estimate_number);
        $this->assertSame('draft', $estimate->status);
        $this->assertSame($owner->id, $estimate->created_by);
        $this->assertSame($project->id, $estimate->project_id);
        $this->assertSame(2, $project->fresh()->next_estimate_number);
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertInertia(fn (Assert $page) => $page
            ->component('estimates/show')->where('estimate.title', 'Draft estimate')
            ->where('estimate.estimate_date', '2026-12-01')->where('estimate.status', 'draft')
            ->where('bills', [])->where('estimateTotal', '0.00')->where('canUpdate', true));
        $this->get(route('projects.show', $project))->assertInertia(fn (Assert $page) => $page
            ->has('estimates.data', 1)->where('estimates.data.0.estimate_number', '001')
            ->where('canCreateEstimate', true));
    }

    public function test_estimate_numbers_increase_within_each_project_and_restart_for_another_project(): void
    {
        $owner = $this->employee();
        $first = $this->project($owner);
        $second = $this->project($owner);
        $this->actingAs($owner);
        foreach ([$first, $first, $second] as $project) {
            $this->post(route('projects.estimates.store', $project), $this->payload())->assertSessionHasNoErrors();
        }
        $this->assertSame(['001', '002'], $first->estimates()->orderBy('id')->pluck('estimate_number')->all());
        $this->assertSame(['001'], $second->estimates()->pluck('estimate_number')->all());
    }

    public function test_duplicate_estimate_numbers_in_a_project_are_rejected_by_the_database(): void
    {
        $project = $this->project($this->employee());
        $this->draft($project);
        $this->expectException(QueryException::class);
        $this->draft($project);
    }

    public function test_estimate_ownership_status_number_and_parent_are_server_owned(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner);
        foreach ([
            ['estimate_number' => '999'], ['status' => 'approved'],
            ['project_id' => 999], ['created_by' => 999], ['status' => null],
        ] as $forgery) {
            $this->post(route('projects.estimates.store', $project), [...$this->payload(), ...$forgery])
                ->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('estimates', 0);
        $this->assertSame(1, $project->fresh()->next_estimate_number);
    }

    public function test_read_only_member_can_view_but_cannot_prepare_or_edit_estimates(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $reader = $this->employee('engineer', $owner->organizational_unit_id);
        $project->members()->attach($reader);
        $this->actingAs($reader)->get(route('projects.estimates.show', [$project, $estimate]))
            ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
        $this->get(route('projects.show', $project))->assertInertia(fn (Assert $page) => $page->where('canCreateEstimate', false));
        $this->get(route('projects.estimates.create', $project))->assertForbidden();
        $this->post(route('projects.estimates.store', $project), $this->payload())->assertForbidden();
        $this->get(route('projects.estimates.edit', [$project, $estimate]))->assertForbidden();
        $this->put(route('projects.estimates.update', [$project, $estimate]), $this->payload())->assertForbidden();
    }

    public function test_unrelated_and_cross_office_users_cannot_open_or_update_estimates(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        foreach ([$this->employee('engineering-assistant', $owner->organizational_unit_id), $this->employee()] as $outsider) {
            $this->actingAs($outsider)->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
            $this->put(route('projects.estimates.update', [$project, $estimate]), $this->payload())->assertForbidden();
        }
    }

    public function test_scoped_binding_rejects_an_estimate_from_another_project(): void
    {
        $owner = $this->employee();
        $first = $this->project($owner);
        $second = $this->project($owner);
        $estimate = $this->draft($first);
        $this->actingAs($owner)->get(route('projects.estimates.show', [$second, $estimate]))->assertNotFound();
        $this->get(route('projects.estimates.edit', [$second, $estimate]))->assertNotFound();
        $this->put(route('projects.estimates.update', [$second, $estimate]), $this->payload())->assertNotFound();
        $this->assertSame('Confidential estimate title', $estimate->fresh()->title);
    }

    public function test_administrator_does_not_gain_estimate_content_access_from_membership_management(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $admin = $this->employee('system-administrator', $owner->organizational_unit_id);
        $project->members()->attach($admin);
        $this->actingAs($admin)->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
        $this->get(route('projects.estimates.create', $project))->assertForbidden();
        $this->get(route('admin.project-memberships.edit', $project))->assertOk();
    }

    public function test_project_view_permission_alone_does_not_expose_estimate_metadata(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $user = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $user->permissions()->attach(Permission::where('key', 'projects.view')->firstOrFail());
        $project->members()->attach($user);
        $this->actingAs($user)->get(route('projects.show', $project))->assertInertia(fn (Assert $page) => $page
            ->where('canViewEstimates', false)->where('canCreateEstimate', false)->where('estimates', null));
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
    }

    public function test_permitted_preparer_updates_draft_details_without_mutating_number_or_status(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $this->actingAs($owner)->put(route('projects.estimates.update', [$project, $estimate]), [
            'title' => 'Revised draft', 'estimate_date' => '2026-12-02', 'description' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('projects.estimates.show', [$project, $estimate]));
        $this->assertSame('Revised draft', $estimate->fresh()->title);
        $this->assertSame('2026-12-02', $estimate->fresh()->estimate_date->format('Y-m-d'));
        $this->assertNull($estimate->fresh()->description);
        $this->assertSame('001', $estimate->fresh()->estimate_number);
        $this->assertSame('draft', $estimate->fresh()->status);
        $this->assertSame($owner->id, $estimate->fresh()->created_by);
        $log = AuditLog::where('action', 'estimate.updated')->firstOrFail();
        $this->assertStringNotContainsString('Revised draft', json_encode($log->details));
        $this->assertStringNotContainsString('Confidential', json_encode($log->details));
    }

    public function test_only_draft_estimates_can_be_edited(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $estimate->forceFill(['status' => 'approved'])->save();
        $this->actingAs($owner)->get(route('projects.estimates.edit', [$project, $estimate]))->assertForbidden();
        $this->put(route('projects.estimates.update', [$project, $estimate]), $this->payload())->assertForbidden();
        $this->assertSame('Confidential estimate title', $estimate->fresh()->title);
    }

    public function test_invalid_dates_and_empty_titles_do_not_consume_estimate_numbers(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $this->actingAs($owner)->post(route('projects.estimates.store', $project), [
            ...$this->payload(), 'estimate_date' => '2026-02-30',
        ])->assertSessionHasErrors('estimate_date');
        $this->post(route('projects.estimates.store', $project), [
            ...$this->payload(), 'title' => '   ',
        ])->assertSessionHasErrors('title');
        $this->assertDatabaseCount('estimates', 0);
        $this->assertSame(1, $project->fresh()->next_estimate_number);
    }

    public function test_membership_or_permission_revocation_blocks_existing_estimate_urls(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $this->actingAs($owner);
        $project->members()->detach($owner);
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
        $project->members()->attach($owner);
        $owner->roles()->detach();
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
        $owner->roles()->attach(Role::where('key', 'engineering-assistant')->firstOrFail());
        $otherOffice = OrganizationalUnit::create(['name' => 'Different office']);
        $owner->forceFill(['organizational_unit_id' => $otherOffice->id])->save();
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertForbidden();
    }

    public function test_estimate_preparation_permissions_do_not_require_project_edit_permission(): void
    {
        $user = User::factory()->create();
        $user->permissions()->attach(Permission::whereIn('key', [
            'projects.view', 'estimates.view', 'estimates.create', 'estimates.update',
        ])->pluck('id'));
        $project = $this->project($user);
        $this->actingAs($user)->post(route('projects.estimates.store', $project), $this->payload())->assertSessionHasNoErrors();
        $estimate = Estimate::firstOrFail();
        $this->get(route('projects.edit', $project))->assertForbidden();
        $this->get(route('projects.estimates.edit', [$project, $estimate]))->assertOk();
    }

    public function test_audit_failure_rolls_back_the_estimate_and_its_allocated_number(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        AuditLog::creating(fn () => throw new RuntimeException('Simulated audit failure'));
        try {
            $this->withoutExceptionHandling()->actingAs($owner)->post(route('projects.estimates.store', $project), $this->payload());
            $this->fail('Expected audit failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit failure', $exception->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertDatabaseCount('estimates', 0);
        $this->assertSame(1, $project->fresh()->next_estimate_number);
        $this->post(route('projects.estimates.store', $project), $this->payload())->assertSessionHasNoErrors();
        $this->assertSame('001', Estimate::firstOrFail()->estimate_number);
    }

    public function test_estimate_workspace_uses_current_parent_project_information(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $project->update(['name' => 'Renamed project', 'contract_number' => 'REVISED-2026-01']);
        $this->actingAs($owner)->get(route('projects.estimates.show', [$project, $estimate]))->assertInertia(fn (Assert $page) => $page
            ->where('project.name', 'Renamed project')->where('project.contract_number', 'REVISED-2026-01'));
    }

    public function test_estimate_deletion_is_not_exposed(): void
    {
        $owner = $this->employee();
        $project = $this->project($owner);
        $estimate = $this->draft($project);
        $this->actingAs($owner)->delete('/projects/'.$project->id.'/estimates/'.$estimate->id)->assertMethodNotAllowed();
        $this->assertNotNull($estimate->fresh());
    }

    public function test_signed_in_home_redirects_to_the_real_dashboard(): void
    {
        $this->actingAs($this->employee())->get(route('home'))->assertRedirect(route('dashboard'));
    }
}
