<?php

namespace App\Models;

use App\Support\BillMath;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonInterface $estimate_date */
#[Fillable(['title', 'description', 'estimate_date'])]
class Estimate extends Model
{
    public const DRAFT = 'draft';

    protected function casts(): array
    {
        return ['estimate_date' => 'date'];
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function total(): string
    {
        $totals = [];
        foreach ($this->bills()->with('items')->get() as $bill) {
            $totals[] = $bill->total();
        }

        return BillMath::sum($totals);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
