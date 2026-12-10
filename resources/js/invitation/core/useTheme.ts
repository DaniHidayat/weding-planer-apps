export type Palette = {
    bg: string;
    surface: string;
    text: string;
    muted: string;
    primary: string;
    onPrimary: string;
    accent: string;
};

export type RenderTheme = {
    palette: string | null;
    font_preset: string;
    fonts: { heading: string; script: string; body: string };
    ornaments: boolean;
    animation: 'full' | 'reduced' | 'off';
};

export function buildThemeVars(palette: Palette | null, theme: RenderTheme): Record<string, string> {
    const resolved = palette ?? {
        bg: '#F7F5EF',
        surface: '#FFFFFF',
        text: '#2B2F2A',
        muted: '#5F6A5C',
        primary: '#44603F',
        onPrimary: '#FFFFFF',
        accent: '#B08D4A',
    };

    return {
        '--inv-bg': resolved.bg,
        '--inv-surface': resolved.surface,
        '--inv-text': resolved.text,
        '--inv-muted': resolved.muted,
        '--inv-primary': resolved.primary,
        '--inv-on-primary': resolved.onPrimary,
        '--inv-accent': resolved.accent,
        '--inv-font-heading': `"${theme.fonts.heading}", serif`,
        '--inv-font-script': `"${theme.fonts.script}", cursive`,
        '--inv-font-body': `"${theme.fonts.body}", sans-serif`,
    };
}
