<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $key
 * @property int|null $organizational_unit_id
 * @property list<string>|null $delegable_permissions
 */
#[Fillable(['key', 'name', 'is_system', 'organizational_unit_id', 'delegable_permissions'])]
class Role extends Model
{
    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'delegable_permissions' => 'array'];
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
