export function normalizeCurrencyDigits(value: string | number): string {
    return String(value).replace(/\D/g, '').replace(/^0+(?=\d)/, '');
}

export function formatCurrency(value: string | number): string {
    const digits = normalizeCurrencyDigits(value);
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function handleCurrencyInput(
    event: Event,
    setValue: (digits: string) => void,
): void {
    if (!(event.target instanceof HTMLInputElement)) {
        return;
    }

    const input = event.target;
    const originalValue = input.value;
    const cursor = input.selectionStart;
    const digitsBeforeCursor = cursor === null
        ? 0
        : normalizeCurrencyDigits(originalValue.slice(0, cursor)).length;
    const digits = normalizeCurrencyDigits(originalValue);
    setValue(digits);
    input.value = formatCurrency(digits);

    if (cursor !== null && document.activeElement === input) {
        const formattedCursor = digitsBeforeCursor === 0
            ? 0
            : digitsBeforeCursor + Math.floor((digitsBeforeCursor - 1) / 3);
        input.setSelectionRange(
            Math.min(formattedCursor, input.value.length),
            Math.min(formattedCursor, input.value.length),
        );
    }
}
