<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LocalTestAccountCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_is_unavailable_outside_local_environment(): void
    {
        $this->artisan('estiboq:create-test-user')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_local_command_creates_an_employee_with_required_password_change(): void
    {
        $this->app->instance('env', 'local');

        $this->artisan('estiboq:create-test-user', ['employee_number' => '000123', '--name' => 'Test Employee'])
            ->expectsQuestion('Temporary password (at least 12 characters)', 'Local-test-123!')
            ->expectsQuestion('Confirm temporary password', 'Local-test-123!')
            ->assertSuccessful();

        $user = User::where('employee_number', '000123')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->organizationalUnit);
        $this->assertTrue(Hash::check('Local-test-123!', $user->password));
    }
}
