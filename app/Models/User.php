<?php

namespace App\Models;

use App\Support\Authorization;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $employee_number
 * @property string $name
 * @property string|null $email
 * @property int $organizational_unit_id
 * @property bool $is_active
 * @property bool $must_change_password
 * @property string $session_version
 * @property string $password
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'session_version'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->session_version = Str::random(64);
        });

        static::saving(function (User $user): void {
            $number = $user->getAttribute('employee_number');
            if (! is_string($number) || ! preg_match('/\A[0-9]+\z/', $number)) {
                throw ValidationException::withMessages([
                    'employee_number' => 'The employee number must be a digit-only string.',
                ]);
            }
        });

        static::updating(function (User $user): void {
            if ($user->isDirty(['password', 'is_active'])) {
                $user->session_version = Str::random(64);
                $user->remember_token = Str::random(60);
            }
        });

        static::updated(function (User $user): void {
            if ($user->wasChanged(['password', 'is_active'])) {
                // In-memory sessions are used in tests; production/local sessions use the database.
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }
        });
    }

    /** @return BelongsToMany<Project, $this> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')->withTimestamps();
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** @return list<string> */
    public function effectivePermissionKeys(): array
    {
        return Authorization::effective($this);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active && in_array($permission, $this->effectivePermissionKeys(), true);
    }

    public function getPasskeyUsername(): string
    {
        return $this->employee_number;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<OrganizationalUnit, $this> */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }
}
