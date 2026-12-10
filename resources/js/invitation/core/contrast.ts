export function relativeLuminance(hex: string): number {
    const normalized = hex.replace('#', '').trim();
    if (normalized.length !== 6) {
        return 0;
    }

    const channels = [0, 2, 4].map((offset) => parseInt(normalized.slice(offset, offset + 2), 16) / 255);
    const linear = channels.map((value) => (value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4));

    return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
}

export function contrastRatio(foreground: string, background: string): number {
    const lighter = Math.max(relativeLuminance(foreground), relativeLuminance(background));
    const darker = Math.min(relativeLuminance(foreground), relativeLuminance(background));

    return (lighter + 0.05) / (darker + 0.05);
}

function mix(hex: string, target: number, amount: number): string {
    const normalized = hex.replace('#', '');
    const channels = [0, 2, 4].map((offset) => {
        const value = parseInt(normalized.slice(offset, offset + 2), 16);
        return Math.round(value + (target - value) * amount);
    });

    return `#${channels.map((value) => value.toString(16).padStart(2, '0')).join('')}`;
}

/**
 * Returns an accessible variant of the foreground color against the given
 * background. It first tries darkening, then lightening, then black/white.
 */
export function suggestAccessibleColor(foreground: string, background: string, minimum = 4.5): string {
    if (contrastRatio(foreground, background) >= minimum) {
        return foreground;
    }

    for (let amount = 0.1; amount <= 1; amount += 0.1) {
        const darker = mix(foreground, 0, amount);
        if (contrastRatio(darker, background) >= minimum) {
            return darker;
        }

        const lighter = mix(foreground, 255, amount);
        if (contrastRatio(lighter, background) >= minimum) {
            return lighter;
        }
    }

    return contrastRatio('#000000', background) >= minimum ? '#000000' : '#FFFFFF';
}
