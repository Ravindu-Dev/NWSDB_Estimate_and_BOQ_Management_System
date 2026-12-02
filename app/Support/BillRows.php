<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class BillRows
{
    /**
     * @param  list<array{id?: int|null, row_type: string, item_number?: string|null, sls_code?: string|null, description: string, unit?: string|null, quantity?: mixed, rate?: mixed, amount?: mixed}>  $rows
     * @return list<array{id: int|null, row_type: string, item_number: string|null, sls_code: string|null, description: string, unit: string|null, quantity: string|null, rate: string|null, amount: string|null, sort_order: int}>
     */
    public static function normalize(array $rows): array
    {
        $errors = [];
        $normalized = [];
        $numbers = [];
        $ids = [];
        foreach ($rows as $index => $row) {
            $type = $row['row_type'];
            $number = $row['item_number'] ?? null;
            $code = $row['sls_code'] ?? null;
            $unit = $row['unit'] ?? null;
            $quantity = null;
            $rate = null;
            $amount = null;
            $id = isset($row['id']) ? (int) $row['id'] : null;
            if ($id !== null && in_array($id, $ids, true)) {
                $errors['items.'.$index.'.id'] = 'The same saved row cannot appear twice.';
            }
            if ($id !== null) {
                $ids[] = $id;
            }
            if ($type === 'heading') {
                foreach (['item_number', 'sls_code', 'unit', 'quantity', 'rate', 'amount'] as $field) {
                    if (! self::blank($row[$field] ?? null)) {
                        $errors['items.'.$index.'.'.$field] = 'Headings must not contain item codes, units or financial values.';
                    }
                }
            } else {
                if (self::blank($number)) {
                    $errors['items.'.$index.'.item_number'] = 'Enter an item number.';
                } elseif (in_array($number, $numbers, true)) {
                    $errors['items.'.$index.'.item_number'] = 'Item numbers must be unique within this bill.';
                } else {
                    $numbers[] = $number;
                }
                if (self::blank($unit)) {
                    $errors['items.'.$index.'.unit'] = 'Enter a unit.';
                }
                if ($type === 'measured') {
                    $quantity = BillMath::decimal($row['quantity'] ?? null, 15, 4);
                    $rate = BillMath::decimal($row['rate'] ?? null, 15, 4);
                    if ($quantity === null) {
                        $errors['items.'.$index.'.quantity'] = 'Enter a nonnegative quantity with up to 11 integer and 4 decimal digits.';
                    }
                    if ($rate === null) {
                        $errors['items.'.$index.'.rate'] = 'Enter a nonnegative rate with up to 11 integer and 4 decimal digits.';
                    }
                    if ($quantity !== null && $rate !== null) {
                        // The browser amount is deliberately ignored for measured rows.
                        $amount = BillMath::measured($quantity, $rate);
                        if ($amount === null) {
                            $errors['items.'.$index.'.amount'] = 'The calculated amount exceeds the supported line amount.';
                        }
                    }
                } else {
                    if ($unit !== 'sum') {
                        $errors['items.'.$index.'.unit'] = 'The unit for a lump sum must be sum.';
                    }
                    foreach (['quantity', 'rate'] as $field) {
                        if (! self::blank($row[$field] ?? null)) {
                            $errors['items.'.$index.'.'.$field] = 'Leave quantity and rate empty for a lump sum.';
                        }
                    }
                    $amount = BillMath::decimal($row['amount'] ?? null, 18, 2);
                    if ($amount === null) {
                        $errors['items.'.$index.'.amount'] = 'Enter a nonnegative lump-sum amount with up to 16 integer and 2 decimal digits.';
                    }
                }
            }
            $normalized[] = [
                'id' => $id, 'row_type' => $type,
                'item_number' => $type === 'heading' ? null : $number,
                'sls_code' => $type === 'heading' ? null : $code,
                'description' => $row['description'], 'unit' => $type === 'heading' ? null : $unit,
                'quantity' => $quantity, 'rate' => $rate, 'amount' => $amount, 'sort_order' => $index,
            ];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || $value === '';
    }
}
