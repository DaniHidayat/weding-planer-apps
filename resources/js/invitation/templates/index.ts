export type CoverVariant =
    | 'split-vertical'
    | 'arch-window'
    | 'framed-photo'
    | 'full-bleed-dark-hero'
    | 'stripe-band'
    | 'cloud-wave'
    | 'organic-arch';

export type OrnamentType =
    | 'sage'
    | 'arabesque'
    | 'kawung'
    | 'songket'
    | 'ulos'
    | 'megamendung'
    | 'frangipani'
    | 'pucukrebung'
    | 'boho'
    | 'midnight';

export type CoupleVariant = 'side-by-side' | 'portrait-cards' | 'centered-ampersand';
export type EventsVariant = 'cards' | 'timeline-vertical' | 'ticket';
export type GalleryVariant = 'masonry' | 'slider' | 'grid-3';
export type StoryVariant = 'timeline' | 'cards';
export type GiftVariant = 'cards' | 'accordion';

export type InvitationTemplateConfig = {
    className: string;
    coverVariant: CoverVariant;
    ornament: OrnamentType;
    variants: {
        couple: CoupleVariant;
        events: EventsVariant;
        gallery: GalleryVariant;
        story: StoryVariant;
        gift: GiftVariant;
    };
};

export const invitationTemplates: Record<string, InvitationTemplateConfig> = {
    'sage-minimalis': {
        className: 'tpl-sage-minimalis',
        coverVariant: 'split-vertical',
        ornament: 'sage',
        variants: { couple: 'side-by-side', events: 'cards', gallery: 'grid-3', story: 'timeline', gift: 'cards' },
    },
    'emerald-arabesque': {
        className: 'tpl-emerald-arabesque',
        coverVariant: 'arch-window',
        ornament: 'arabesque',
        variants: { couple: 'centered-ampersand', events: 'cards', gallery: 'grid-3', story: 'timeline', gift: 'cards' },
    },
    'batik-kawung': {
        className: 'tpl-batik-kawung',
        coverVariant: 'framed-photo',
        ornament: 'kawung',
        variants: { couple: 'portrait-cards', events: 'cards', gallery: 'masonry', story: 'timeline', gift: 'cards' },
    },
    'songket-minang': {
        className: 'tpl-songket-minang',
        coverVariant: 'full-bleed-dark-hero',
        ornament: 'songket',
        variants: { couple: 'portrait-cards', events: 'timeline-vertical', gallery: 'masonry', story: 'timeline', gift: 'cards' },
    },
    'ulos-kontemporer': {
        className: 'tpl-ulos-kontemporer',
        coverVariant: 'stripe-band',
        ornament: 'ulos',
        variants: { couple: 'side-by-side', events: 'ticket', gallery: 'grid-3', story: 'cards', gift: 'cards' },
    },
    'mega-mendung': {
        className: 'tpl-mega-mendung',
        coverVariant: 'cloud-wave',
        ornament: 'megamendung',
        variants: { couple: 'centered-ampersand', events: 'cards', gallery: 'grid-3', story: 'cards', gift: 'cards' },
    },
    'bali-frangipani': {
        className: 'tpl-bali-frangipani',
        coverVariant: 'arch-window',
        ornament: 'frangipani',
        variants: { couple: 'centered-ampersand', events: 'cards', gallery: 'masonry', story: 'cards', gift: 'cards' },
    },
    'pucuk-rebung': {
        className: 'tpl-pucuk-rebung',
        coverVariant: 'framed-photo',
        ornament: 'pucukrebung',
        variants: { couple: 'portrait-cards', events: 'cards', gallery: 'grid-3', story: 'timeline', gift: 'cards' },
    },
    'boho-terracotta': {
        className: 'tpl-boho-terracotta',
        coverVariant: 'organic-arch',
        ornament: 'boho',
        variants: { couple: 'centered-ampersand', events: 'cards', gallery: 'masonry', story: 'cards', gift: 'accordion' },
    },
    'midnight-gold': {
        className: 'tpl-midnight-gold',
        coverVariant: 'full-bleed-dark-hero',
        ornament: 'midnight',
        variants: { couple: 'portrait-cards', events: 'ticket', gallery: 'grid-3', story: 'timeline', gift: 'accordion' },
    },
};

export const defaultTemplateConfig = invitationTemplates['sage-minimalis'];

export function resolveTemplate(slug: string): InvitationTemplateConfig {
    return invitationTemplates[slug] ?? defaultTemplateConfig;
}
