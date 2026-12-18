import assert from 'node:assert/strict';
import test from 'node:test';
import { formatNumberValue, parseNumberValue } from '../../resources/js/number-format.js';

test('formats Indonesian thousands separators and keeps submitted integers numeric', () => {
    const examples = [
        ['15000', '15.000'],
        ['125000', '125.000'],
        ['1500000', '1.500.000'],
        ['25000000', '25.000.000'],
    ];

    for (const [rawValue, formattedValue] of examples) {
        assert.equal(formatNumberValue(rawValue, 'integer'), formattedValue);
        assert.equal(parseNumberValue(formattedValue, 'integer'), rawValue);
    }
});

test('formats decimal quantities without changing their canonical decimal value', () => {
    assert.equal(formatNumberValue('15000.5', 'decimal'), '15.000,5');
    assert.equal(formatNumberValue('0.001', 'decimal'), '0,001');
    assert.equal(parseNumberValue('15.000,5', 'decimal'), '15000.5');
});

test('accepts a period as a typed decimal separator and ignores non-numeric characters', () => {
    assert.equal(parseNumberValue('1.5', 'decimal', true), '1.5');
    assert.equal(parseNumberValue('15.000', 'decimal'), '15000');
    assert.equal(parseNumberValue('Rp 15.000', 'integer'), '15000');
});
