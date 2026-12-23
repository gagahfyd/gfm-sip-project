import test from 'node:test';
import assert from 'node:assert/strict';
import {
    normalizeInitialRupiah,
    parseTypedRupiah,
    parsePastedRupiah,
    rupiahInput,
} from '../../resources/js/rupiah-input.js';

test('formats raw integer input with Rp prefix and Indonesian thousand separators', () => {
    assert.deepEqual(parseTypedRupiah('2000000'), {
        raw: '2000000',
        display: 'Rp 2.000.000',
    });

    assert.deepEqual(parseTypedRupiah('0'), {
        raw: '0',
        display: 'Rp 0',
    });

    assert.deepEqual(parseTypedRupiah('00500'), {
        raw: '500',
        display: 'Rp 500',
    });
});

test('supports up to 2 decimal digits while typing and keeps plain numeric raw value', () => {
    assert.deepEqual(parseTypedRupiah('2000000,'), {
        raw: '2000000',
        display: 'Rp 2.000.000,',
    });

    assert.deepEqual(parseTypedRupiah('2000000,5'), {
        raw: '2000000.5',
        display: 'Rp 2.000.000,5',
    });

    assert.deepEqual(parseTypedRupiah('2000000,50'), {
        raw: '2000000.50',
        display: 'Rp 2.000.000,50',
    });

    assert.deepEqual(parseTypedRupiah('2000000,567'), {
        raw: '2000000.56',
        display: 'Rp 2.000.000,56',
    });
});

test('backspacing across a thousand separator never corrupts into decimals', () => {
    assert.deepEqual(parseTypedRupiah('Rp 2.00'), {
        raw: '200',
        display: 'Rp 200',
    });

    assert.deepEqual(parseTypedRupiah('Rp 2.000.00'), {
        raw: '200000',
        display: 'Rp 200.000',
    });
});

test('clearing input yields empty display and empty raw value', () => {
    assert.deepEqual(parseTypedRupiah(''), { raw: '', display: '' });
    assert.deepEqual(parseTypedRupiah('Rp '), { raw: '', display: '' });
    assert.deepEqual(parseTypedRupiah('Rp'), { raw: '', display: '' });
});

test('normalizes initial server decimal strings cleanly', () => {
    assert.deepEqual(normalizeInitialRupiah(''), { raw: '', display: '' });
    assert.deepEqual(normalizeInitialRupiah(null), { raw: '', display: '' });
    assert.deepEqual(normalizeInitialRupiah('0.00'), { raw: '0', display: 'Rp 0' });
    assert.deepEqual(normalizeInitialRupiah('2000000.00'), { raw: '2000000', display: 'Rp 2.000.000' });
    assert.deepEqual(normalizeInitialRupiah('2000000.50'), { raw: '2000000.50', display: 'Rp 2.000.000,50' });
});

test('parses pasted Indonesian, plain decimal, and US-formatted values', () => {
    assert.deepEqual(parsePastedRupiah('Rp 2.000.000'), { raw: '2000000', display: 'Rp 2.000.000' });
    assert.deepEqual(parsePastedRupiah('Rp 2.000.000,50'), { raw: '2000000.50', display: 'Rp 2.000.000,50' });
    assert.deepEqual(parsePastedRupiah('2000000.50'), { raw: '2000000.50', display: 'Rp 2.000.000,50' });
    assert.deepEqual(parsePastedRupiah('2,000,000.50'), { raw: '2000000.50', display: 'Rp 2.000.000,50' });
    assert.deepEqual(parsePastedRupiah('not-a-number'), { raw: '', display: '' });
});

test('rupiahInput component handles input, caret placement, paste, and blur', () => {
    const component = rupiahInput('1500000.00');
    assert.equal(component.raw, '1500000');
    assert.equal(component.display, 'Rp 1.500.000');

    let caretRange = null;
    const mockInput = {
        value: 'Rp 15.500.000',
        selectionStart: 5,
        selectionEnd: 5,
        setSelectionRange(start, end) {
            caretRange = [start, end];
        },
    };

    component.onInput({ target: mockInput });
    assert.equal(component.raw, '15500000');
    assert.equal(component.display, 'Rp 15.500.000');
    assert.deepEqual(caretRange, [5, 5]);

    // Paste replaces selected range
    const pasteInput = {
        value: component.display,
        selectionStart: 0,
        selectionEnd: component.display.length,
        setSelectionRange(start, end) {
            caretRange = [start, end];
        },
    };
    component.onPaste({
        target: pasteInput,
        clipboardData: { getData: () => 'Rp 2.000.000,50' },
    });
    assert.equal(component.raw, '2000000.50');
    assert.equal(component.display, 'Rp 2.000.000,50');

    // Blur tidies trailing comma
    component.onInput({
        target: { value: 'Rp 2.000.000,', selectionStart: 13 },
    });
    assert.equal(component.display, 'Rp 2.000.000,');
    assert.equal(component.raw, '2000000');
    component.onBlur();
    assert.equal(component.display, 'Rp 2.000.000');
    assert.equal(component.raw, '2000000');
});
