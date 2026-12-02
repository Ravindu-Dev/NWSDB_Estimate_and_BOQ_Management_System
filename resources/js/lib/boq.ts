import type { BillRow } from '@/types/bills';

const maximumAmount = 999999999999999999n;

function scaled(
    value: string | null,
    scale: number,
    integerDigits: number,
): bigint | null {
    const text = (value ?? '').trim();
    const pattern = new RegExp(
        '^(?:[0-9]+(?:\\.[0-9]{1,' + scale + '})?|\\.[0-9]{1,' + scale + '})$',
    );
    if (text.length > 64 || !pattern.test(text)) {
        return null;
    }
    const [whole, fraction = ''] = text.split('.');
    const number =
        BigInt(whole || '0') * 10n ** BigInt(scale) +
        BigInt(fraction.padEnd(scale, '0'));
    const maximum = 10n ** BigInt(integerDigits + scale) - 1n;
    return number > maximum ? null : number;
}

function money(cents: bigint): string {
    return (
        (cents / 100n).toString() +
        '.' +
        (cents % 100n).toString().padStart(2, '0')
    );
}

export function lineAmount(row: BillRow): string | null {
    if (row.row_type === 'heading') {
        return null;
    }
    if (row.row_type === 'lump_sum') {
        const amount = scaled(row.amount, 2, 16);
        return amount === null ? null : money(amount);
    }
    const quantity = scaled(row.quantity, 4, 11);
    const rate = scaled(row.rate, 4, 11);
    if (quantity === null || rate === null) {
        return null;
    }
    const cents = (quantity * rate + 500000n) / 1000000n;
    return cents > maximumAmount ? null : money(cents);
}

export function billPreview(rows: BillRow[]): string | null {
    let total = 0n;
    for (const row of rows) {
        if (row.row_type === 'heading') {
            continue;
        }
        const amount = lineAmount(row);
        if (amount === null) {
            return null;
        }
        total += BigInt(amount.replace('.', ''));
    }
    return money(total);
}

export function formatMoney(value: string): string {
    const [whole, fraction = '00'] = value.split('.');
    return whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '.' + fraction;
}
