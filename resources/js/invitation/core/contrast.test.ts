import { describe, expect, it } from 'vitest';
import { contrastRatio, relativeLuminance, suggestAccessibleColor } from './contrast';

describe('contrast', () => {
    it('computes relative luminance extremes', () => {
        expect(relativeLuminance('#000000')).toBeCloseTo(0, 5);
        expect(relativeLuminance('#ffffff')).toBeCloseTo(1, 5);
    });

    it('computes a 21:1 ratio between black and white', () => {
        expect(contrastRatio('#000000', '#ffffff')).toBeCloseTo(21, 2);
    });

    it('treats identical colours as a 1:1 ratio', () => {
        expect(contrastRatio('#44603f', '#44603f')).toBeCloseTo(1, 2);
    });

    it('returns the foreground untouched when it already passes', () => {
        expect(suggestAccessibleColor('#000000', '#ffffff')).toBe('#000000');
    });

    it('darkens or lightens a failing colour until it passes AA', () => {
        const background = '#f7f5ef';
        const suggestion = suggestAccessibleColor('#dddddd', background);

        expect(suggestion).not.toBe('#dddddd');
        expect(contrastRatio(suggestion, background)).toBeGreaterThanOrEqual(4.5);
    });
});
