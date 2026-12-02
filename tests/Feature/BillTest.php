<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Estimate;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class BillTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{User, Project, Estimate} */
    private function context(): array
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('key', 'engineering-assistant')->firstOrFail());
        $project = Project::create([
            'name' => 'Sample water supply project',
            'contract_number' => 'RSC-C/P&D/CIVIL/RH/MEDADUMBARA/2026/99',
            'organizational_unit_id' => $owner->organizational_unit_id, 'created_by' => $owner->id,
        ]);
        $project->members()->attach($owner);
        $estimate = new Estimate;
        $estimate->forceFill([
            'project_id' => $project->id, 'estimate_number' => '001', 'title' => 'Sample estimate',
            'estimate_date' => '2026-12-01', 'status' => 'draft', 'created_by' => $owner->id,
        ])->save();

        return [$owner, $project, $estimate];
    }

    private function bill(Estimate $estimate, string $number = '01'): Bill
    {
        $bill = new Bill;
        $bill->forceFill(['estimate_id' => $estimate->id, 'bill_number' => $number, 'title' => 'General Items', 'lock_version' => 0])->save();
        $estimate->forceFill(['next_bill_number' => (int) $number + 1])->save();

        return $bill;
    }

    /** @return array<string, mixed> */
    private function heading(): array
    {
        return ['id' => null, 'row_type' => 'heading', 'item_number' => null, 'sls_code' => null, 'description' => 'CLASS A : GENERAL ITEMS', 'unit' => null, 'quantity' => null, 'rate' => null, 'amount' => null];
    }

    /** @return array<string, mixed> */
    private function lump(string $number = '1.01', string $amount = '99000.00'): array
    {
        return ['id' => null, 'row_type' => 'lump_sum', 'item_number' => $number, 'sls_code' => 'B9.6', 'description' => 'Provision for providing site safety barricades, danger sign boards etc. to the satisfaction of Engineer.', 'unit' => 'sum', 'quantity' => null, 'rate' => null, 'amount' => $amount];
    }

    /** @return array<string, mixed> */
    private function measured(string $number = '1.02', string $quantity = '4', string $rate = '37000.00'): array
    {
        return ['id' => null, 'row_type' => 'measured', 'item_number' => $number, 'sls_code' => 'B8.0.0', 'description' => 'Keeping the site clean during the construction period and removal debris, dust at the completion to the satisfaction of Engineer.', 'unit' => 'month', 'quantity' => $quantity, 'rate' => $rate, 'amount' => '0.01'];
    }

    /** @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function payload(Bill $bill, array $rows): array
    {
        return ['title' => 'General Items', 'version' => $bill->fresh()->lock_version, 'items' => $rows];
    }

    /** @return list<array<string, mixed>> */
    private function rows(Bill $bill): array
    {
        return $bill->items()->get()->map(fn (BillItem $item) => $item->only([
            'id', 'row_type', 'item_number', 'sls_code', 'description', 'unit', 'quantity', 'rate', 'amount',
        ]))->all();
    }

    public function test_create_first_and_second_bill_allocates_numbers_without_sample_items(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $this->actingAs($owner)->get(route('projects.estimates.bills.create', [$project, $estimate]))
            ->assertInertia(fn (Assert $page) => $page->where('defaultTitle', 'General Items'));
        foreach (['General Items', 'Civil Works'] as $title) {
            $this->post(route('projects.estimates.bills.store', [$project, $estimate]), ['title' => $title])
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(['01', '02'], $estimate->bills()->orderBy('id')->pluck('bill_number')->all());
        $this->assertDatabaseCount('bill_items', 0);
        $this->assertSame('0.00', $estimate->total());
    }

    public function test_sample_bill_round_trip_totals_reconcile_after_edits_and_restore(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->heading(), $this->lump(), $this->measured()]))
            ->assertSessionHasNoErrors();
        $this->assertSame('247000.00', $bill->fresh()->total());
        $this->assertSame('247000.00', $estimate->total());
        $rows = $this->rows($bill);
        $ids = array_column($rows, 'id');
        $this->assertNull($rows[0]['amount']);
        $this->assertSame('148000.00', $rows[2]['amount']);
        $rows[2]['quantity'] = '5';
        $this->put($url, $this->payload($bill, $rows))->assertSessionHasNoErrors();
        $this->assertSame('284000.00', $bill->fresh()->total());
        $this->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))
            ->assertInertia(fn (Assert $page) => $page->component('bills/show')
                ->where('bill.total', '284000.00')->where('estimateTotal', '284000.00')
                ->where('bill.items.2.quantity', '5.0000')->where('bill.items.2.amount', '185000.00'));
        $rows = $this->rows($bill);
        $this->assertSame($ids, array_column($rows, 'id'));
        $rows[2]['quantity'] = '4';
        $this->put($url, $this->payload($bill, $rows))->assertSessionHasNoErrors();
        $this->assertSame('247000.00', $bill->fresh()->total());
        $this->get(route('projects.estimates.show', [$project, $estimate]))->assertInertia(fn (Assert $page) => $page
            ->where('estimateTotal', '247000.00')->where('bills.0.total', '247000.00'));
    }

    public function test_zero_values_are_valid_and_missing_values_are_not_zero(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->lump('0.01', '0'), $this->measured('0.02', '0', '0')]))
            ->assertSessionHasNoErrors();
        $this->assertSame('0.00', $bill->fresh()->total());
        $bad = $this->measured();
        $bad['quantity'] = null;
        $this->put($url, $this->payload($bill, [$bad]))->assertSessionHasErrors('items.0.quantity');
        $this->assertSame(2, $bill->items()->count());
    }

    public function test_measured_amount_is_authoritative_and_half_up_rounding_is_per_line(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $first = $this->measured('A', '.0050', '1');
        $first['amount'] = '9999999999999999.99';
        $this->actingAs($owner)->put(route('projects.estimates.bills.update', [$project, $estimate, $bill]), $this->payload($bill, [
            $first, $this->measured('B', '0.0050', '1'), $this->measured('C', '0.0049', '1'),
        ]))->assertSessionHasNoErrors();
        $this->assertSame(['0.01', '0.01', '0.00'], array_column($this->rows($bill), 'amount'));
        $this->assertSame('0.02', $bill->fresh()->total());
    }

    public function test_large_exact_amounts_survive_sqlite_and_estimate_totals_use_exact_arithmetic(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $first = $this->bill($estimate);
        $second = $this->bill($estimate, '02');
        $this->actingAs($owner)->put(route('projects.estimates.bills.update', [$project, $estimate, $first]),
            $this->payload($first, [$this->lump('A', '9999999999999999.99')]))->assertSessionHasNoErrors();
        $this->assertSame('9999999999999999.99', DB::table('bill_items')->where('bill_id', $first->id)->value('amount'));
        $this->put(route('projects.estimates.bills.update', [$project, $estimate, $second]),
            $this->payload($second, [$this->lump('A', '0.01')]))->assertSessionHasNoErrors();
        $this->assertSame('10000000000000000.00', $estimate->total());
    }

    public function test_invalid_numbers_and_product_overflow_are_rejected_atomically(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner);
        foreach (['-1', '1e3', '0.00001', '100000000000', ['invalid'], 1.25] as $invalid) {
            $row = $this->measured();
            $row['quantity'] = $invalid;
            $this->put($url, $this->payload($bill, [$row]))->assertSessionHasErrors('items.0.quantity');
        }
        $this->put($url, $this->payload($bill, [$this->measured('A', '99999999999.9999', '99999999999.9999')]))
            ->assertSessionHasErrors('items.0.amount');
        $this->put($url, $this->payload($bill, [$this->lump('A', '1.234')]))->assertSessionHasErrors('items.0.amount');
        $this->assertDatabaseCount('bill_items', 0);
        $this->assertSame(0, $bill->fresh()->lock_version);
    }

    public function test_heading_fields_and_lump_sum_fields_are_validated(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $heading = $this->heading();
        $heading['amount'] = '0';
        $lump = $this->lump();
        $lump['quantity'] = '0';
        $lump['unit'] = 'month';
        $this->actingAs($owner)->put(route('projects.estimates.bills.update', [$project, $estimate, $bill]),
            $this->payload($bill, [$heading, $lump]))
            ->assertSessionHasErrors(['items.0.amount', 'items.1.quantity', 'items.1.unit']);
        $this->assertDatabaseCount('bill_items', 0);
    }

    public function test_duplicate_item_numbers_and_repeated_existing_row_ids_are_rejected(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->lump(), $this->measured('1.01')]))
            ->assertSessionHasErrors('items.1.item_number');
        $this->put($url, $this->payload($bill, [$this->lump()]))->assertSessionHasNoErrors();
        $row = $this->rows($bill)[0];
        $duplicate = [...$row, 'item_number' => '1.02'];
        $this->put($url, $this->payload($bill, [$row, $duplicate]))->assertSessionHasErrors('items.1.id');
        $this->assertSame(1, $bill->items()->count());
    }

    public function test_reordering_removal_and_swapping_numbers_preserve_row_ids(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->heading(), $this->lump(), $this->measured()]))
            ->assertSessionHasNoErrors();
        $rows = $this->rows($bill);
        $lump = [...$rows[1], 'item_number' => '1.02'];
        $measured = [...$rows[2], 'item_number' => '1.01'];
        $this->put($url, $this->payload($bill, [$measured, $lump]))->assertSessionHasNoErrors();
        $saved = $this->rows($bill);
        $this->assertSame([$rows[2]['id'], $rows[1]['id']], array_column($saved, 'id'));
        $this->assertSame(['1.01', '1.02'], array_column($saved, 'item_number'));
        $this->assertDatabaseMissing('bill_items', ['id' => $rows[0]['id']]);
        $this->assertSame('247000.00', $bill->fresh()->total());
    }

    public function test_foreign_row_ids_cannot_be_copied_or_modified(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $first = $this->bill($estimate);
        $second = $this->bill($estimate, '02');
        $this->actingAs($owner)->put(route('projects.estimates.bills.update', [$project, $estimate, $second]),
            $this->payload($second, [$this->lump()]))->assertSessionHasNoErrors();
        $foreign = $this->rows($second)[0];
        $this->put(route('projects.estimates.bills.update', [$project, $estimate, $first]),
            $this->payload($first, [$foreign]))->assertSessionHasErrors('items.0.id');
        $this->assertSame(0, $first->items()->count());
        $this->assertSame('99000.00', $second->fresh()->total());
    }

    public function test_stale_bill_save_is_rejected_without_overwriting_newer_changes(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $stale = $this->payload($bill, [$this->lump('A', '10')]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->lump('A', '20')]))->assertSessionHasNoErrors();
        $this->put($url, $stale)->assertSessionHasErrors('version');
        $this->assertSame('20.00', $bill->fresh()->total());
        $this->assertSame(1, $bill->fresh()->lock_version);
    }

    public function test_read_only_members_can_view_but_cannot_save_or_create_bills(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $reader = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $reader->roles()->attach(Role::where('key', 'engineer')->firstOrFail());
        $project->members()->attach($reader);
        $this->actingAs($reader)->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))
            ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
        $this->put(route('projects.estimates.bills.update', [$project, $estimate, $bill]), $this->payload($bill, []))->assertForbidden();
        $this->get(route('projects.estimates.bills.create', [$project, $estimate]))->assertForbidden();
        $this->post(route('projects.estimates.bills.store', [$project, $estimate]), ['title' => 'Forged bill'])->assertForbidden();
    }

    public function test_bill_permission_is_separate_from_estimate_viewing_and_administration(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $reader = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $reader->permissions()->attach(Permission::whereIn('key', ['projects.view', 'estimates.view'])->pluck('id'));
        $project->members()->attach($reader);
        $this->actingAs($reader)->get(route('projects.estimates.show', [$project, $estimate]))
            ->assertInertia(fn (Assert $page) => $page->where('canViewBills', false)->where('bills', null)->where('estimateTotal', null));
        $this->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))->assertForbidden();
        $admin = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $admin->roles()->attach(Role::where('key', 'system-administrator')->firstOrFail());
        $this->actingAs($admin)->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))->assertForbidden();
    }

    public function test_nested_bill_and_estimate_parent_mismatches_are_rejected(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        [, $otherProject, $otherEstimate] = $this->context();
        $otherProject->members()->attach($owner);
        $this->actingAs($owner)->get(route('projects.estimates.bills.show', [$project, $otherEstimate, $bill]))->assertNotFound();
        $this->get(route('projects.estimates.bills.show', [$otherProject, $otherEstimate, $bill]))->assertNotFound();
        $this->put(route('projects.estimates.bills.update', [$otherProject, $otherEstimate, $bill]), $this->payload($bill, []))->assertNotFound();
    }

    public function test_unrelated_users_and_removed_members_cannot_access_bills(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $unrelated = User::factory()->create(['organizational_unit_id' => $owner->organizational_unit_id]);
        $unrelated->roles()->attach(Role::where('key', 'engineering-assistant')->firstOrFail());
        $this->actingAs($unrelated)->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))->assertForbidden();
        $project->members()->detach($owner);
        $this->actingAs($owner)->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))->assertForbidden();
    }

    public function test_non_draft_estimate_blocks_bill_creation_and_saving(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $estimate->forceFill(['status' => 'approved'])->save();
        $this->actingAs($owner)->get(route('projects.estimates.bills.show', [$project, $estimate, $bill]))
            ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
        $this->put(route('projects.estimates.bills.update', [$project, $estimate, $bill]), $this->payload($bill, []))->assertForbidden();
        $this->post(route('projects.estimates.bills.store', [$project, $estimate]), ['title' => 'Forged bill'])->assertForbidden();
    }

    public function test_bill_save_audit_failure_rolls_back_items_title_and_version(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        AuditLog::creating(fn () => throw new RuntimeException('Simulated audit failure'));
        try {
            $this->withoutExceptionHandling()->actingAs($owner)->put(
                route('projects.estimates.bills.update', [$project, $estimate, $bill]),
                [...$this->payload($bill, [$this->lump()]), 'title' => 'Attempted title'],
            );
            $this->fail('Expected the audit write to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit failure', $exception->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertDatabaseCount('bill_items', 0);
        $this->assertSame(0, $bill->fresh()->lock_version);
        $this->assertSame('General Items', $bill->fresh()->title);
    }

    public function test_empty_bill_save_removes_items_and_audit_details_do_not_disclose_prices(): void
    {
        [$owner, $project, $estimate] = $this->context();
        $bill = $this->bill($estimate);
        $url = route('projects.estimates.bills.update', [$project, $estimate, $bill]);
        $this->actingAs($owner)->put($url, $this->payload($bill, [$this->lump()]))->assertSessionHasNoErrors();
        $details = AuditLog::where('action', 'bill.saved')->firstOrFail()->details;
        $this->assertArrayNotHasKey('amount', $details);
        $this->assertArrayNotHasKey('items', $details);
        $this->assertStringNotContainsString('99000', json_encode($details));
        $this->put($url, $this->payload($bill, []))->assertSessionHasNoErrors();
        $this->assertSame('0.00', $bill->fresh()->total());
        $this->assertSame(0, $bill->items()->count());
    }
}
