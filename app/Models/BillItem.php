<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $quantity
 * @property string|null $rate
 * @property string|null $amount
 */
#[Fillable(['row_type', 'item_number', 'sls_code', 'description', 'unit', 'quantity', 'rate', 'amount', 'sort_order'])]
class BillItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'rate' => 'decimal:4', 'amount' => 'decimal:2', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<Bill, $this> */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }
}
