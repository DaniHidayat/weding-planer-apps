import { mount } from '@vue/test-utils';
import { reactive } from 'vue';
import { describe, expect, it } from 'vitest';
import StepStory from './StepStory.vue';
import type { InvitationContent, SectionConfig } from '../types';

function makeContent(): InvitationContent {
    const person = {
        nickname: '',
        full_name: '',
        child_order: '',
        father: '',
        mother: '',
        father_deceased: false,
        mother_deceased: false,
        photo_asset_id: null,
    };

    return {
        language: 'id',
        religion: '',
        couple: { groom: person, bride: { ...person }, show_parents: false, order: 'bride_first' },
        opening: { greeting: '', text: '', quote: { text: '', source: '' } },
        events: [],
        story: [{ date_label: '2021', title: 'Pertama bertemu', text: 'Cerita', photo_asset_id: null }],
        gallery_asset_ids: [],
        gift: { enabled: true, accounts: [], ewallets: [], shipping_address: '' },
        livestream_url: '',
        closing: { text: '', signature: '' },
        rsvp: { enabled: false, deadline: null, max_pax_public: 1, ask_message: false },
        wishes: { enabled: false, moderation: 'after' },
    };
}

describe('StepStory', () => {
    it('saves story and gift visibility alongside their content settings', async () => {
        const content = reactive(makeContent());
        const sections = reactive<SectionConfig[]>([
            { key: 'story', visible: false },
            { key: 'gift', visible: false },
        ]);
        const wrapper = mount(StepStory, { props: { content, sections } });
        const visibilityToggles = wrapper.findAll('input[type="checkbox"]');

        expect((visibilityToggles[0].element as HTMLInputElement).checked).toBe(false);
        expect((visibilityToggles[1].element as HTMLInputElement).checked).toBe(false);
        expect(wrapper.find('#shipping-address').exists()).toBe(false);

        await visibilityToggles[0].setValue(true);
        await visibilityToggles[1].setValue(true);

        expect(sections[0].visible).toBe(true);
        expect(sections[1].visible).toBe(true);
        expect(content.gift.enabled).toBe(true);
        expect(wrapper.find('#shipping-address').exists()).toBe(true);

        await visibilityToggles[1].setValue(false);

        expect(sections[1].visible).toBe(false);
        expect(content.gift.enabled).toBe(false);
        expect(wrapper.find('#shipping-address').exists()).toBe(false);
        wrapper.unmount();
    });
});
