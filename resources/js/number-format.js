const integerFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const groupSeparator = integerFormatter.formatToParts(1000).find(part => part.type === 'group')?.value ?? '.';

function cleanInteger(value) {
    const digits = value.replace(/\D/g, '');

    return digits.replace(/^0+(?=\d)/, '');
}

function formatInteger(value) {
    const digits = cleanInteger(value);

    if (digits === '') {
        return '';
    }

    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, groupSeparator);
}

function parseCanonicalDecimal(value) {
    const [integerPart = '', fractionPart = ''] = value.split('.');
    const integer = cleanInteger(integerPart);
    const fraction = fractionPart.replace(/\D/g, '');

    return {
        integer,
        fraction,
        hasDecimal: value.includes('.'),
        decimalCharacter: '.',
    };
}

function parseLocalizedDecimal(value, allowDotDecimal = false) {
    let decimalCharacter = value.includes(',') ? ',' : null;

    if (decimalCharacter === null && allowDotDecimal) {
        const dotIndex = value.indexOf('.');
        const hasOneDot = dotIndex !== -1 && dotIndex === value.lastIndexOf('.');
        const fractionLength = hasOneDot ? value.slice(dotIndex + 1).replace(/\D/g, '').length : 0;

        if (hasOneDot && fractionLength !== 3) {
            decimalCharacter = '.';
        }
    }

    const decimalIndex = decimalCharacter === null ? -1 : value.indexOf(decimalCharacter);
    const integerPart = decimalIndex === -1 ? value : value.slice(0, decimalIndex);
    const fractionPart = decimalIndex === -1 ? '' : value.slice(decimalIndex + 1);

    return {
        integer: cleanInteger(integerPart),
        fraction: fractionPart.replace(/\D/g, ''),
        hasDecimal: decimalIndex !== -1,
        decimalCharacter,
    };
}

function formatDecimal(parts, trimFraction = false) {
    let integer = parts.integer;
    let fraction = parts.fraction;

    if (trimFraction) {
        fraction = fraction.replace(/0+$/, '');
    }

    if (integer === '' && fraction === '' && !parts.hasDecimal) {
        return '';
    }

    integer = formatInteger(integer || '0');

    return integer + (parts.hasDecimal && (fraction !== '' || !trimFraction) ? `,${fraction}` : '');
}

function canonicalValue(parts) {
    if (parts.integer === '' && parts.fraction === '') {
        return '';
    }

    return (parts.integer || '0') + (parts.fraction === '' ? '' : `.${parts.fraction}`);
}

export function formatNumberValue(value, format) {
    if (format === 'integer') {
        return formatInteger(value);
    }

    return formatDecimal(parseCanonicalDecimal(String(value)), true);
}

export function parseNumberValue(value, format, allowDotDecimal = false) {
    if (format === 'integer') {
        return cleanInteger(value);
    }

    return canonicalValue(parseLocalizedDecimal(value, allowDotDecimal));
}

function logicalCursor(value, position, format, decimalCharacter) {
    const prefix = value.slice(0, position);

    if (format === 'integer') {
        return { integerDigits: prefix.replace(/\D/g, '').length, afterDecimal: false, fractionDigits: 0 };
    }

    const decimalIndex = decimalCharacter === null ? -1 : prefix.indexOf(decimalCharacter);

    if (decimalIndex === -1) {
        return { integerDigits: prefix.replace(/\D/g, '').length, afterDecimal: false, fractionDigits: 0 };
    }

    return {
        integerDigits: prefix.slice(0, decimalIndex).replace(/\D/g, '').length,
        afterDecimal: true,
        fractionDigits: prefix.slice(decimalIndex + 1).replace(/\D/g, '').length,
    };
}

function cursorForLogicalPosition(value, logical, format) {
    let integerDigits = 0;

    for (let index = 0; index < value.length; index += 1) {
        if (/\d/.test(value[index])) {
            integerDigits += 1;
        }

        if (integerDigits >= logical.integerDigits && logical.integerDigits > 0) {
            if (!logical.afterDecimal || format === 'integer') {
                return index + 1;
            }

            break;
        }
    }

    if (!logical.afterDecimal || format === 'integer') {
        return logical.integerDigits === 0 ? 0 : value.length;
    }

    const decimalIndex = value.indexOf(',');
    if (decimalIndex === -1) {
        return value.length;
    }

    let fractionDigits = 0;
    for (let index = decimalIndex + 1; index < value.length; index += 1) {
        if (/\d/.test(value[index])) {
            fractionDigits += 1;
            if (fractionDigits >= logical.fractionDigits) {
                return index + 1;
            }
        }
    }

    return decimalIndex + 1;
}

function initializeInput(input) {
    const format = input.dataset.numberFormat;
    const name = input.name;
    const initialValue = input.value;
    const minimum = input.getAttribute('min');
    const maximum = input.getAttribute('max');

    if (!name || (format !== 'integer' && format !== 'decimal')) {
        return;
    }

    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = name;
    hiddenInput.value = format === 'integer'
        ? cleanInteger(initialValue)
        : canonicalValue(parseCanonicalDecimal(initialValue));
    hiddenInput.disabled = input.disabled;
    input.insertAdjacentElement('afterend', hiddenInput);
    input.removeAttribute('name');

    input.type = 'text';
    input.inputMode = format === 'integer' ? 'numeric' : 'decimal';
    input.autocomplete = 'off';
    input.value = format === 'integer'
        ? formatInteger(initialValue)
        : formatDecimal(parseCanonicalDecimal(initialValue), true);

    function syncValue(trimFraction = false, event = null) {
        const allowDotDecimal = format === 'decimal'
            && (event?.data === '.' || (event?.inputType === 'insertFromPaste' && event.data?.includes('.')));
        const parts = format === 'integer'
            ? null
            : parseLocalizedDecimal(input.value, allowDotDecimal);
        if (trimFraction && parts !== null) {
            parts.fraction = parts.fraction.replace(/0+$/, '');
            parts.hasDecimal = parts.hasDecimal && parts.fraction !== '';
        }
        const selectionStart = input.selectionStart ?? input.value.length;
        const selectionEnd = input.selectionEnd ?? selectionStart;
        const startLogical = logicalCursor(input.value, selectionStart, format, parts?.decimalCharacter ?? null);
        const endLogical = logicalCursor(input.value, selectionEnd, format, parts?.decimalCharacter ?? null);
        const rawValue = format === 'integer' ? cleanInteger(input.value) : canonicalValue(parts);
        const formattedValue = format === 'integer'
            ? formatInteger(rawValue)
            : formatDecimal(parts, trimFraction);

        hiddenInput.value = rawValue;
        input.value = formattedValue;

        const numericValue = rawValue === '' ? null : Number(rawValue);
        let validationMessage = '';

        if (format === 'decimal' && parts.fraction.length > 3) {
            validationMessage = 'Maksimal 3 angka di belakang koma.';
        } else if (numericValue !== null && minimum !== null && numericValue < Number(minimum)) {
            validationMessage = `Nilai minimal ${minimum}.`;
        } else if (numericValue !== null && maximum !== null && numericValue > Number(maximum)) {
            validationMessage = `Nilai maksimal ${maximum}.`;
        }

        input.setCustomValidity(validationMessage);

        if (!trimFraction && event?.inputType !== 'insertFromPaste') {
            input.setSelectionRange(
                cursorForLogicalPosition(formattedValue, startLogical, format),
                cursorForLogicalPosition(formattedValue, endLogical, format),
            );
        }
    }

    input.addEventListener('input', event => syncValue(false, event));
    input.addEventListener('change', () => syncValue(true));
    input.addEventListener('blur', () => syncValue(true));
    input.form?.addEventListener('submit', () => syncValue(true));
}

function initializeNumberFormatting() {
    document.querySelectorAll('[data-number-format]').forEach(initializeInput);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeNumberFormatting, { once: true });
    } else {
        initializeNumberFormatting();
    }
}
