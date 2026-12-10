export type InvitationAsset = {
    id: string;
    kind: string;
    url: string | null;
    variants: string[];
    focal_x: number;
    focal_y: number;
    alt_text: string | null;
};

export type InvitationMusic = {
    provider?: 'audio';
    url: string;
    title?: string;
    artist?: string;
} | {
    provider: 'youtube';
    url: string;
    title?: string;
    artist?: string;
} | null;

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

export type InvitationEvent = {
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
    events: InvitationEvent[];
    story: Array<{ date_label: string; title: string; text: string; photo_asset_id: string | null }>;
    gallery_asset_ids: string[];
    gift: {
        enabled: boolean;
        accounts: Array<{ bank?: string; name?: string; number: string; holder: string }>;
        ewallets: Array<{ bank?: string; name?: string; number: string; holder: string }>;
        shipping_address: string;
    };
    livestream_url: string;
    closing: { text: string; signature: string };
    rsvp: { enabled: boolean; deadline: string | null; max_pax_public: number; ask_message: boolean };
    wishes: { enabled: boolean; moderation: 'after' | 'before' };
};

export type PublicRsvp = {
    status: 'attending' | 'not_attending' | 'maybe';
    pax: number;
    message: string | null;
};

export type PublicGuest = {
    name: string;
    personal: boolean;
    invite_token: string | null;
    pax_limit: number;
    rsvp: PublicRsvp | null;
};

export type PublicEndpoints = {
    rsvp: string;
    wishes: string;
    report: string;
    calendar_base: string;
    share_url: string;
    ticket_url: string | null;
};

export type InvitationWishItem = {
    id: string;
    name: string;
    message: string;
    created_at: string | null;
};

