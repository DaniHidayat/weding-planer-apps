import { describe, expect, it } from 'vitest';
import manifest from '../../../docs/templates.manifest.json';
import { contrastRatio } from './core/contrast';
import { invitationTemplates } from './templates';

type Palette = {
    name: string;
    bg: string;
    surface: string;
    text: string;
    muted: string;
    primary: string;
    onPrimary: string;
    accent: string;
};

type ManifestTemplate = {
    slug: string;
    cover_variant: string;
    fonts: { heading: string; script: string; body: string };
    palettes: Palette[];
};

const templates = manifest.templates as ManifestTemplate[];

describe('template catalog', () => {
    it('maps all ten manifest templates to a shared renderer config', () => {
        expect(templates).toHaveLength(10);
        expect(Object.keys(invitationTemplates)).toHaveLength(10);

        templates.forEach((template) => {
            const config = invitationTemplates[template.slug];
            expect(config, `missing config for ${template.slug}`).toBeDefined();
            expect(config.coverVariant).toBe(template.cover_variant);
            expect(config.ornament.length).toBeGreaterThan(0);
            expect(config.variants.couple).toBeTruthy();
            expect(config.variants.events).toBeTruthy();
            expect(config.variants.gallery).toBeTruthy();
        });
    });

    it('keeps every built-in palette accessible', () => {
        templates.forEach((template) => {
            expect(template.palettes).toHaveLength(3);

            template.palettes.forEach((palette) => {
                const label = `${template.slug} / ${palette.name}`;
                expect(contrastRatio(palette.text, palette.bg), `${label} text/bg`).toBeGreaterThanOrEqual(7);
                expect(contrastRatio(palette.text, palette.surface), `${label} text/surface`).toBeGreaterThanOrEqual(7);
                expect(contrastRatio(palette.muted, palette.bg), `${label} muted/bg`).toBeGreaterThanOrEqual(4.5);
                expect(contrastRatio(palette.muted, palette.surface), `${label} muted/surface`).toBeGreaterThanOrEqual(4.5);
                expect(contrastRatio(palette.primary, palette.bg), `${label} primary/bg`).toBeGreaterThanOrEqual(4.5);
                expect(contrastRatio(palette.onPrimary, palette.primary), `${label} onPrimary/primary`).toBeGreaterThanOrEqual(4.5);
            });
        });
    });

    it('resolves every manifest cover variant to a supported layout', () => {
        const supported = new Set([
            'split-vertical',
            'arch-window',
            'framed-photo',
            'full-bleed-dark-hero',
            'stripe-band',
            'cloud-wave',
            'organic-arch',
        ]);

        templates.forEach((template) => {
            expect(supported.has(template.cover_variant), template.slug).toBe(true);
        });
    });
});
