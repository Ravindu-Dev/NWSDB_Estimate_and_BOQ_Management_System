<?php

namespace App\Models;

use App\Support\BillMath;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title'])]
class Bill extends Model
{
    protected function casts(): array
    {
        return ['lock_version' => 'integer'];
    }

    /** @return BelongsTo<Estimate, $this> */
    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    /** @return HasMany<BillItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function total(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $amounts = [];
        foreach ($items as $item) {
            $amounts[] = $item->amount;
        }

        return BillMath::sum($amounts);
    }
}
