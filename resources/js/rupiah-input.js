const MAX_DECIMALS = 2;

function formatIntegerPart(digits) {
    if (!digits) {
        return '';
    }

    const normalized = digits.replace(/^0+(?=\d)/, '');

    return normalized.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function formatRupiahDisplay(integerDigits, decimalDigits = '', hasTrailingComma = false) {
    if (!integerDigits && !decimalDigits && !hasTrailingComma) {
        return '';
    }

    const intPart = formatIntegerPart(integerDigits || '0');

    if (decimalDigits) {
        return `Rp ${intPart},${decimalDigits}`;
    }

    if (hasTrailingComma) {
        return `Rp ${intPart},`;
    }

    return `Rp ${intPart}`;
}

export function toPlainNumeric(integerDigits, decimalDigits = '') {
    if (!integerDigits && !decimalDigits) {
        return '';
    }

    const intPart = (integerDigits || '0').replace(/^0+(?=\d)/, '') || '0';

    if (decimalDigits) {
        return `${intPart}.${decimalDigits}`;
    }

    return intPart;
}

export function normalizeInitialRupiah(value) {
    if (value === null || value === undefined) {
        return { raw: '', display: '' };
    }

    const str = String(value).trim();

    if (str === '') {
        return { raw: '', display: '' };
    }

    const numericMatch = str.match(/^(\d+)(?:\.(\d+))?$/);

    if (numericMatch) {
        const intDigits = numericMatch[1].replace(/^0+(?=\d)/, '') || '0';
        const rawDecimals = (numericMatch[2] || '').slice(0, MAX_DECIMALS);
        const decimalDigits = /^0+$/.test(rawDecimals) ? '' : rawDecimals;

        return {
            raw: toPlainNumeric(intDigits, decimalDigits),
            display: formatRupiahDisplay(intDigits, decimalDigits, false),
        };
    }

    return parsePastedRupiah(str);
}

export function parseTypedRupiah(value) {
    if (value === null || value === undefined) {
        return { raw: '', display: '' };
    }

    const cleaned = String(value).replace(/[^\d,]/g, '');

    if (cleaned === '') {
        return { raw: '', display: '' };
    }

    const commaIndex = cleaned.indexOf(',');

    if (commaIndex === -1) {
        const intDigits = cleaned.replace(/\D/g, '');

        if (intDigits === '') {
            return { raw: '', display: '' };
        }

        return {
            raw: toPlainNumeric(intDigits),
            display: formatRupiahDisplay(intDigits),
        };
    }

    const intDigits = cleaned.slice(0, commaIndex).replace(/\D/g, '') || '0';
    const decimalDigits = cleaned.slice(commaIndex + 1).replace(/\D/g, '').slice(0, MAX_DECIMALS);

    return {
        raw: toPlainNumeric(intDigits, decimalDigits),
        display: formatRupiahDisplay(intDigits, decimalDigits, true),
    };
}

export function parsePastedRupiah(value) {
    if (value === null || value === undefined) {
        return { raw: '', display: '' };
    }

    const cleaned = String(value).replace(/[^\d.,]/g, '');

    if (cleaned === '') {
        return { raw: '', display: '' };
    }

    const lastComma = cleaned.lastIndexOf(',');
    const lastDot = cleaned.lastIndexOf('.');
    let decimalSeparatorIndex = -1;

    if (lastComma !== -1 && lastDot !== -1) {
        decimalSeparatorIndex = Math.max(lastComma, lastDot);
    } else if (lastComma !== -1) {
        const commaCount = (cleaned.match(/,/g) || []).length;
        const afterComma = cleaned.slice(lastComma + 1);

        if (commaCount === 1 && afterComma.length >= 1 && afterComma.length <= MAX_DECIMALS) {
            decimalSeparatorIndex = lastComma;
        }
    } else if (lastDot !== -1) {
        const dotCount = (cleaned.match(/\./g) || []).length;
        const afterDot = cleaned.slice(lastDot + 1);

        if (dotCount === 1 && afterDot.length >= 1 && afterDot.length <= MAX_DECIMALS) {
            decimalSeparatorIndex = lastDot;
        }
    }

    if (decimalSeparatorIndex === -1) {
        const intDigits = cleaned.replace(/\D/g, '');

        if (intDigits === '') {
            return { raw: '', display: '' };
        }

        return {
            raw: toPlainNumeric(intDigits),
            display: formatRupiahDisplay(intDigits),
        };
    }

    const intDigits = cleaned.slice(0, decimalSeparatorIndex).replace(/\D/g, '') || '0';
    const rawDecimals = cleaned.slice(decimalSeparatorIndex + 1).replace(/\D/g, '').slice(0, MAX_DECIMALS);
    const decimalDigits = /^0+$/.test(rawDecimals) ? '' : rawDecimals;

    return {
        raw: toPlainNumeric(intDigits, decimalDigits),
        display: formatRupiahDisplay(intDigits, decimalDigits, false),
    };
}

function countSignificantChars(str) {
    return (str.match(/[\d,]/g) || []).length;
}

function caretPositionForSignificantCount(formatted, targetCount) {
    if (targetCount <= 0) {
        return formatted.startsWith('Rp ') ? 3 : 0;
    }

    let seen = 0;

    for (let i = 0; i < formatted.length; i++) {
        if (/[\d,]/.test(formatted[i])) {
            seen++;

            if (seen === targetCount) {
                return i + 1;
            }
        }
    }

    return formatted.length;
}

export function rupiahInput(initialValue = '') {
    const initial = normalizeInitialRupiah(initialValue);

    return {
        raw: initial.raw,
        display: initial.display,

        onInput(event) {
            const input = event.target;
            const selectionStart = input.selectionStart ?? input.value.length;
            const significantBeforeCaret = countSignificantChars(input.value.slice(0, selectionStart));

            const parsed = parseTypedRupiah(input.value);
            this.raw = parsed.raw;
            this.display = parsed.display;
            input.value = parsed.display;

            const nextCaret = caretPositionForSignificantCount(parsed.display, significantBeforeCaret);

            if (typeof input.setSelectionRange === 'function') {
                input.setSelectionRange(nextCaret, nextCaret);
            }
        },

        onPaste(event) {
            const pastedText = event.clipboardData?.getData('text') ?? '';
            const input = event.target;
            const start = input.selectionStart ?? 0;
            const end = input.selectionEnd ?? input.value.length;
            const nextValue = input.value.slice(0, start) + pastedText + input.value.slice(end);

            const parsed = parsePastedRupiah(nextValue);
            this.raw = parsed.raw;
            this.display = parsed.display;
            input.value = parsed.display;

            if (typeof input.setSelectionRange === 'function') {
                input.setSelectionRange(parsed.display.length, parsed.display.length);
            }
        },

        onBlur() {
            const normalized = normalizeInitialRupiah(this.raw);
            this.raw = normalized.raw;
            this.display = normalized.display;
        },
    };
}
