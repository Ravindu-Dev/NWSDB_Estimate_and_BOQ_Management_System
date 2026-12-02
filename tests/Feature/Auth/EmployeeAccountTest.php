<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_number_preserves_leading_zeros_and_email_is_optional(): void
    {
        $user = User::factory()->create(['employee_number' => '000123', 'email' => null]);

        $this->post(route('login.store'), [
            'employee_number' => '000123', 'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('000123', $user->fresh()->employee_number);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_employee_number_must_match_exactly(): void
    {
        User::factory()->create(['employee_number' => '000123']);
        $this->post(route('login.store'), [
            'employee_number' => '123', 'password' => 'password',
        ])->assertSessionHasErrors('employee_number');
        $this->assertGuest();
    }

    public function test_email_alone_cannot_be_used_to_sign_in(): void
    {
        $user = User::factory()->create();
        $this->post(route('login.store'), [
            'email' => $user->email, 'password' => 'password',
        ])->assertSessionHasErrors('employee_number');
        $this->assertGuest();
    }

    public function test_non_digit_and_numeric_employee_numbers_are_rejected(): void
    {
        foreach (['12a3', '123.0', '12 34', 1234] as $number) {
            $this->post(route('login.store'), [
                'employee_number' => $number, 'password' => 'password',
            ])->assertSessionHasErrors('employee_number');
            $this->assertGuest();
        }
    }

    public function test_inactive_employee_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->post(route('login.store'), [
            'employee_number' => $user->employee_number, 'password' => 'password',
        ])->assertSessionHasErrors('employee_number');
        $this->assertGuest();
    }

    public function test_deactivation_ends_an_existing_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_reset_revokes_sessions_remember_tokens_and_stale_session_versions(): void
    {
        $user = User::factory()->create();
        $oldToken = $user->remember_token;
        $oldVersion = $user->session_version;
        $this->actingAs($user);
        DB::table('sessions')->insert([
            'id' => 'other-device', 'user_id' => $user->id,
            'payload' => base64_encode(serialize([])), 'last_activity' => time(),
        ]);

        $user->forceFill(['password' => 'reset-password-123', 'must_change_password' => true])->save();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertNotSame($oldToken, $user->remember_token);
        $this->assertNotSame($oldVersion, $user->session_version);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_reactivation_does_not_restore_an_old_session(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();
        $user->forceFill(['is_active' => true])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_forced_password_change_blocks_pages_writes_and_security_management(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user);
        foreach (['dashboard', 'profile.edit', 'security.edit', 'appearance.edit'] as $route) {
            $this->get(route($route))->assertRedirect(route('employee-password.edit'));
        }
        $this->patch(route('profile.update'), ['name' => 'Bypassed'])
            ->assertRedirect(route('employee-password.edit'));
        $this->post('/user/two-factor-authentication')
            ->assertRedirect(route('employee-password.edit'));
        $this->getJson(route('dashboard'))->assertForbidden();
        $this->assertNotSame('Bypassed', $user->fresh()->name);
        $this->get(route('employee-password.edit'))->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('auth/change-password'),
        );
    }

    public function test_initial_login_goes_directly_to_required_password_change(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->post(route('login.store'), [
            'employee_number' => $user->employee_number, 'password' => 'password',
        ])->assertRedirect(route('employee-password.edit'));
    }

    public function test_required_password_change_saves_and_keeps_current_session_valid(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_current_password_or_confirmation_does_not_clear_required_flag(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user);
        foreach ([
            ['current_password' => 'incorrect', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'],
            ['current_password' => 'password', 'password' => 'new-password-123', 'password_confirmation' => 'mismatch'],
            ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'],
        ] as $input) {
            $this->put(route('user-password.update'), $input)->assertSessionHasErrors();
            $this->assertTrue($user->fresh()->must_change_password);
            $this->assertTrue(Hash::check('password', $user->fresh()->password));
        }
    }

    public function test_employee_awaiting_password_change_can_logout(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_disabled_public_authentication_endpoints_are_unavailable(): void
    {
        foreach (['/register', '/forgot-password', '/reset-password/token', '/email/verify'] as $url) {
            $this->get($url)->assertNotFound();
        }
        foreach (['/register', '/forgot-password', '/reset-password', '/email/verification-notification'] as $url) {
            $this->post($url, [
                'name' => 'Unexpected account', 'email' => 'unexpected@example.com',
                'password' => 'password', 'password_confirmation' => 'password',
            ])->assertNotFound();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_profile_cannot_change_employee_identity_or_account_controls(): void
    {
        $user = User::factory()->create();
        $number = $user->employee_number;
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Updated name', 'email' => null,
            'employee_number' => '999999', 'is_active' => false,
            'must_change_password' => false, 'organizational_unit_id' => 999,
        ])->assertSessionHasNoErrors();

        $this->assertSame($number, $user->fresh()->employee_number);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertNull($user->fresh()->email);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_pending_two_factor_login_is_invalidated_by_deactivation_or_password_reset(): void
    {
        foreach (['is_active' => false, 'password' => 'reset-password-123'] as $field => $value) {
            $user = User::factory()->withTwoFactor()->create();
            $this->post(route('login.store'), [
                'employee_number' => $user->employee_number, 'password' => 'password',
            ])->assertRedirect(route('two-factor.login'));

            $user->forceFill([$field => $value])->save();
            $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
                ->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_no_email_is_needed_for_profile_or_security_pages(): void
    {
        $user = User::factory()->create(['email' => null]);
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }
}
