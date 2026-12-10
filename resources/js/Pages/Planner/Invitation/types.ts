export type Palette = {
    name: string;
    bg: string;
    surface: string;
    text: string;
    muted: string;
    primary: string;
    onPrimary: string;
    accent: string;
};

export type TemplateInfo = {
    slug: string;
    name: string;
    tagline: string | null;
    palettes: Palette[];
    default_palette: Palette | null;
    fonts: Record<string, string>;
    supported_sections: string[];
    tone: 'light' | 'dark';
};

export type Person = {
    nickname: string;
    full_name: string;
    child_order: string;
    father: string;
    mother: string;
    father_deceased: boolean;
    mother_deceased: boolean;
    photo_asset_id: string | null;
};

export type TimelineEvent = {
    key: string;
    title: string;
    date: string;
    start_time: string;
    end_time: string;
    timezone: string;
    venue: string;
    address: string;
    map_url: string;
    note: string;
    show_countdown: boolean;
};

export type StoryItem = {
    date_label: string;
    title: string;
    text: string;
    photo_asset_id: string | null;
};

export type GiftAccount = {
    bank?: string;
    name?: string;
    number: string;
    holder: string;
};

export type SectionConfig = {
    key: string;
    visible: boolean;
    locked?: boolean;
};

export type InvitationContent = {
    language: string;
    religion: string;
    couple: {
        groom: Person;
        bride: Person;
        show_parents: boolean;
        order: 'bride_first' | 'groom_first';
    };
    opening: {
        greeting: string;
        text: string;
        quote: { text: string; source: string };
    };
    events: TimelineEvent[];
    story: StoryItem[];
    gallery_asset_ids: string[];
    gift: {
        enabled: boolean;
        accounts: GiftAccount[];
        ewallets: GiftAccount[];
        shipping_address: string;
    };
    livestream_url: string;
    closing: {
        text: string;
        signature: string;
    };
    rsvp: {
        enabled: boolean;
        deadline: string | null;
        max_pax_public: number;
        ask_message: boolean;
    };
    wishes: {
        enabled: boolean;
        moderation: 'after' | 'before';
    };
};

export type InvitationAsset = {
    id: string;
    kind: string;
    kind_label: string | null;
    path_base: string;
    variants: string[];
    url: string | null;
    width: number | null;
    height: number | null;
    bytes: number | null;
    processing_status: 'processing' | 'ready' | 'failed';
    focal_x: number;
    focal_y: number;
    alt_text: string | null;
    sort_order: number;
    processing: boolean;
};

export type ThemeOverrides = {
    palette: string;
    custom: { primary?: string };
    font_preset: string;
    ornaments: boolean;
    animation: 'full' | 'reduced' | 'off';
};

export type GreetingPreset = {
    value: string;
    label: string;
    text: string;
};

export type QuotePreset = {
    religion: string;
    source: string;
    text: string;
};

export type FontPreset = {
    label: string;
    heading: string;
    script: string;
    body: string;
};

export type InvitationMusicConfig = {
    track_id?: string;
    provider?: 'audio';
    file_path?: string;
    title?: string;
    artist?: string;
} | {
    track_id?: never;
    provider: 'youtube';
    url: string;
    title?: string;
    artist?: string;
    video_id?: string;
} | null;

export type InvitationMusicPlayback = {
    provider?: 'audio';
    url: string;
    title?: string;
    artist?: string;
} | null;

export type InvitationMusicTrack = {
    id: string;
    title: string;
    artist: string;
    mood: string | null;
    duration: number | null;
    license_note: string | null;
    playback: Exclude<InvitationMusicPlayback, null>;
};
