import assert from 'node:assert/strict';
import test from 'node:test';
import {
    billPreview,
    formatMoney,
    lineAmount,
} from '../../resources/js/lib/boq.ts';

const measured = (quantity, rate) => ({
    row_type: 'measured',
    quantity,
    rate,
    amount: '999',
});
const lump = (amount) => ({ row_type: 'lump_sum', amount });

await test('guide sample totals and changed quantity match exact previews', () => {
    assert.equal(
        billPreview([
            { row_type: 'heading' },
            lump('99000'),
            measured('4', '37000'),
        ]),
        '247000.00',
    );
    assert.equal(
        billPreview([lump('99000'), measured('5', '37000')]),
        '284000.00',
    );
});

await test('positive half-up rounding happens on each line', () => {
    assert.equal(lineAmount(measured('0.0050', '1')), '0.01');
    assert.equal(lineAmount(measured('0.0049', '1')), '0.00');
    assert.equal(
        billPreview([measured('.0050', '1'), measured('.0050', '1')]),
        '0.02',
    );
});

await test('zero is an entered amount and empty values remain incomplete', () => {
    assert.equal(lineAmount(lump('0')), '0.00');
    assert.equal(lineAmount(measured('0', '37000')), '0.00');
    assert.equal(lineAmount(measured('', '37000')), null);
    assert.equal(billPreview([]), '0.00');
});

await test('values beyond JavaScript safe integers retain every decimal digit', () => {
    assert.equal(
        lineAmount(lump('9999999999999999.99')),
        '9999999999999999.99',
    );
    assert.equal(
        billPreview([lump('9999999999999999.99'), lump('0.01')]),
        '10000000000000000.00',
    );
    assert.equal(
        formatMoney('10000000000000000.00'),
        '10,000,000,000,000,000.00',
    );
});

await test('invalid decimal precision, signs, exponent notation and overflowing products are rejected', () => {
    for (const quantity of ['-1', '1e3', '0.00001', '100000000000']) {
        assert.equal(lineAmount(measured(quantity, '1')), null);
    }
    assert.equal(lineAmount(lump('1.234')), null);
    assert.equal(
        lineAmount(measured('99999999999.9999', '99999999999.9999')),
        null,
    );
});
