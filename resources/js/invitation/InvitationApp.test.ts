import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import InvitationApp from './InvitationApp.vue';
import { invitationTemplates } from './templates';
import type { InvitationAsset, InvitationContent, PublicEndpoints, PublicGuest } from './types';

function makeContent(): InvitationContent {
    const person = {
        nickname: 'Dina',
        full_name: 'Dina Lestari',
        child_order: '',
        father: '',
        mother: '',
        father_deceased: false,
        mother_deceased: false,
        photo_asset_id: null,
    };

    return {
        language: 'id',
        religion: 'islam',
        couple: {
            groom: { ...person, nickname: 'Arif' },
            bride: person,
            show_parents: true,
            order: 'bride_first',
        },
        opening: { greeting: 'Assalamu alaikum', text: 'Kami mengundang Anda.', quote: { text: '', source: '' } },
        events: [{
            key: 'resepsi',
            title: 'Resepsi',
            date: '2027-05-15',
            start_time: '10:00',
            end_time: '13:00',
            timezone: 'Asia/Jakarta',
            venue: 'Gedung',
            address: 'Jakarta',
            map_url: '',
            note: '',
            show_countdown: true,
        }],
        story: [],
        gallery_asset_ids: [],
        gift: { enabled: false, accounts: [], ewallets: [], shipping_address: '' },
        livestream_url: '',
        closing: { text: '', signature: '' },
        rsvp: { enabled: true, deadline: null, max_pax_public: 5, ask_message: true },
        wishes: { enabled: true, moderation: 'after' },
    };
}

function makeInitial() {
    return {
        mode: 'preview',
        slug: 'dina-arif',
        template: { slug: 'sage-minimalis', name: 'Sage Minimalis', tagline: null },
        palette: {
            name: 'Sage',
            bg: '#f7f5ef',
            surface: '#ffffff',
            text: '#2b2f2a',
            muted: '#5f6a5c',
            primary: '#44603f',
            onPrimary: '#ffffff',
            accent: '#b08d4a',
        },
        theme: {
            palette: 'Sage',
            font_preset: 'classic',
            fonts: { heading: 'Cormorant Garamond', script: 'Pinyon Script', body: 'Jost' },
            ornaments: true,
            animation: 'reduced' as const,
        },
        content: makeContent(),
        sections: [
            { key: 'cover', visible: true, locked: true },
            { key: 'opening', visible: false },
            { key: 'couple', visible: true },
            { key: 'events', visible: false },
            { key: 'countdown', visible: false },
            { key: 'story', visible: false },
            { key: 'gallery', visible: false },
            { key: 'gift', visible: false },
            { key: 'rsvp', visible: false },
            { key: 'wishes', visible: false },
            { key: 'closing', visible: true, locked: true },
        ],
        assets: {},
        music: null,
        branding: { show: true },
        meta: { title: 'The Wedding of Dina & Arif', description: '', guest_name: 'Tamu Undangan' },
        guest: null as PublicGuest | null,
        endpoints: null as PublicEndpoints | null,
    };
}

async function openInvitation(wrapper: ReturnType<typeof mount>): Promise<void> {
    await wrapper.find('.inv-cover-button').trigger('click');
    await flushPromises();
}

describe('InvitationApp', () => {
    it('shows the cover gate until the guest opens the invitation', async () => {
        const wrapper = mount(InvitationApp, { props: { initial: makeInitial() } });

        expect(wrapper.find('.inv-gate').exists()).toBe(true);
        expect(wrapper.find('.inv-main').exists()).toBe(false);

        await openInvitation(wrapper);

        expect(wrapper.find('.inv-gate').exists()).toBe(false);
        expect(wrapper.find('.inv-main').exists()).toBe(true);

        wrapper.unmount();
    });

    it('plays audio without embedding a video player', async () => {
        const play = vi.fn().mockResolvedValue(undefined);
        class MockAudio {
            loop = false;
            volume = 1;
            addEventListener = vi.fn();
            play = play;
            pause = vi.fn();
        }
        vi.stubGlobal('Audio', MockAudio);
        const initial = {
            ...makeInitial(),
            music: {
                provider: 'audio' as const,
                url: '/storage/music/wedding.mp3',
                title: 'Lagu pilihan',
                artist: 'Penyanyi',
            },
        };
        const wrapper = mount(InvitationApp, { props: { initial } });

        await openInvitation(wrapper);

        expect(wrapper.find('iframe').exists()).toBe(false);
        expect(wrapper.find('.inv-music-toggle').exists()).toBe(true);
        expect(play).toHaveBeenCalledOnce();

        wrapper.unmount();
        vi.unstubAllGlobals();
    });

    it('only renders sections flagged as visible', async () => {
        const wrapper = mount(InvitationApp, { props: { initial: makeInitial() } });
        await openInvitation(wrapper);

        expect(wrapper.find('#couple').exists()).toBe(true);
        expect(wrapper.find('#closing').exists()).toBe(true);

        expect(wrapper.find('#opening').exists()).toBe(false);
        expect(wrapper.find('#events').exists()).toBe(false);
        expect(wrapper.find('#countdown').exists()).toBe(false);
        expect(wrapper.find('#story').exists()).toBe(false);
        expect(wrapper.find('#gallery').exists()).toBe(false);
        expect(wrapper.find('#rsvp').exists()).toBe(false);
        expect(wrapper.find('#wishes').exists()).toBe(false);

        wrapper.unmount();
    });

    it('uses groom and bride assets on the couple section when no explicit asset is selected', async () => {
        const initial = makeInitial();
        initial.assets = {
            groom: {
                id: 'groom',
                kind: 'groom',
                url: '/storage/groom.webp',
                variants: [],
                focal_x: 0.5,
                focal_y: 0.5,
                alt_text: 'Mempelai pria',
            },
            bride: {
                id: 'bride',
                kind: 'bride',
                url: '/storage/bride.webp',
                variants: [],
                focal_x: 0.5,
                focal_y: 0.5,
                alt_text: 'Mempelai wanita',
            },
        };
        const wrapper = mount(InvitationApp, { props: { initial } });
        await openInvitation(wrapper);

        const photoUrls = wrapper.findAll('#couple .inv-person-photo img').map((image) => image.attributes('src'));

        expect(photoUrls).toEqual(['/storage/bride.webp', '/storage/groom.webp']);
        wrapper.unmount();
    });

    it('applies live updates posted from the editor', async () => {
        const wrapper = mount(InvitationApp, { props: { initial: makeInitial() } });
        await openInvitation(wrapper);

        expect(wrapper.find('#couple').exists()).toBe(true);

        const next = makeInitial();
        next.sections = next.sections.map((section) => (
            section.key === 'couple' ? { ...section, visible: false } : section
        ));

        window.dispatchEvent(new MessageEvent('message', {
            data: { type: 'invitation:update', data: { sections: next.sections } },
        }));
        await flushPromises();

        expect(wrapper.find('#couple').exists()).toBe(false);

        wrapper.unmount();
    });

    it('updates preview text posted from the editor without reloading', async () => {
        const initial = makeInitial();
        initial.sections = initial.sections.map((section) => (
            section.key === 'opening' ? { ...section, visible: true } : section
        ));
        const wrapper = mount(InvitationApp, { props: { initial } });
        await openInvitation(wrapper);

        const updatedText = 'Teks kutipan terbaru';
        window.dispatchEvent(new MessageEvent('message', {
            data: {
                type: 'invitation:update',
                data: {
                    content: {
                        ...initial.content,
                        opening: {
                            ...initial.content.opening,
                            quote: { ...initial.content.opening.quote, text: updatedText },
                        },
                    },
                },
            },
        }));
        await flushPromises();

        expect(wrapper.find('#opening').text()).toContain(updatedText);

        wrapper.unmount();
    });

    it('renders extreme content without crashing or overflowing the title', async () => {
        const initial = makeInitial();
        const longName = 'Raden Ayu Kusumawardhani Paramitha Sari Dewi Lestari Ningrat';
        initial.content.couple.bride.nickname = longName;
        initial.content.couple.bride.full_name = `${longName}, S.H., M.Kn.`;
        initial.sections = initial.sections.map((section) => (
            section.key === 'gallery' ? { ...section, visible: true } : section
        ));

        const assets: Record<string, InvitationAsset> = {};
        const ids: string[] = [];
        for (let index = 0; index < 12; index += 1) {
            const id = `asset-${index}`;
            ids.push(id);
            assets[id] = {
                id,
                kind: 'gallery',
                url: `https://example.test/photo-${index}.webp`,
                variants: [],
                focal_x: 0.5,
                focal_y: 0.5,
                alt_text: `Foto ${index}`,
            };
        }
        initial.assets = assets;
        initial.content.gallery_asset_ids = ids;

        const wrapper = mount(InvitationApp, { props: { initial } });
        await openInvitation(wrapper);

        expect(wrapper.text()).toContain(longName);
        expect(wrapper.findAll('.inv-gallery-item')).toHaveLength(12);

        wrapper.unmount();
    });

    it('renders every catalog template with its own root class', async () => {
        const slugs = Object.keys(invitationTemplates);

        for (const slug of slugs) {
            const initial = makeInitial();
            initial.template.slug = slug;

            const wrapper = mount(InvitationApp, { props: { initial } });
            await openInvitation(wrapper);

            expect(wrapper.find('.inv-root').classes()).toContain(invitationTemplates[slug].className);

            wrapper.unmount();
        }
    });

    it('wires public guest data, calendar links and share actions', async () => {
        const initial = makeInitial();
        initial.mode = 'public';
        initial.sections = initial.sections.map((section) => (
            ['events', 'rsvp', 'wishes'].includes(section.key) ? { ...section, visible: true } : section
        ));
        initial.guest = {
            name: 'Tamu Khusus',
            personal: true,
            invite_token: 'token-uji',
            pax_limit: 3,
            rsvp: null,
        };
        initial.endpoints = {
            rsvp: '/u/dina-arif/rsvp',
            wishes: '/u/dina-arif/wishes',
            report: '/u/dina-arif/report',
            calendar_base: '/u/dina-arif/calendar',
            share_url: 'https://example.test/u/dina-arif',
            ticket_url: null,
        };

        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({
                data: [],
                meta: { current_page: 1, last_page: 1, total: 0, per_page: 10 },
            }),
        }));

        const wrapper = mount(InvitationApp, { props: { initial } });
        await openInvitation(wrapper);

        expect(wrapper.find('#events').exists()).toBe(true);
        expect(wrapper.find('#rsvp').exists()).toBe(true);
        expect(wrapper.find('#wishes').exists()).toBe(true);
        expect(wrapper.find('.inv-footer-actions').exists()).toBe(true);
        expect(wrapper.find('a[href="/u/dina-arif/calendar/resepsi.ics"]').exists()).toBe(true);

        const nameInput = wrapper.find('#rsvp input').element as HTMLInputElement;
        expect(nameInput.value).toBe('Tamu Khusus');

        wrapper.unmount();
        vi.unstubAllGlobals();
    });
});
