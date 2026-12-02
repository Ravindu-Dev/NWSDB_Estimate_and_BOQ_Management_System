<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $created_at
 * @property array<string, mixed> $details
 * @property-read User|null $actor
 */
#[Fillable(['actor_id', 'organizational_unit_id', 'action', 'target_type', 'target_id', 'details', 'created_at'])]
class AuditLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @param array<string, mixed> $details */
    public static function record(User $actor, string $action, Model $target, array $details, ?int $officeId = null): void
    {
        self::create([
            'actor_id' => $actor->id,
            'organizational_unit_id' => $officeId ?? $actor->organizational_unit_id,
            'action' => $action,
            'target_type' => $target->getMorphClass(),
            'target_id' => $target->getKey(),
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
