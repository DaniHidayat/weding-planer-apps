import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import StepPhotos from './StepPhotos.vue';
import type { InvitationAsset } from '../types';

function makeAsset(id: string, url: string): InvitationAsset {
    return {
        id,
        kind: 'gallery',
        kind_label: 'Galeri',
        path_base: '',
        variants: [],
        url,
        width: 1200,
        height: 800,
        bytes: 1000,
        processing_status: 'ready',
        focal_x: 0.5,
        focal_y: 0.5,
        alt_text: null,
        sort_order: 0,
        processing: false,
    };
}

describe('StepPhotos', () => {
    it('warns when multiple assets share one processed image URL', () => {
        const wrapper = mount(StepPhotos, {
            props: {
                assets: [
                    makeAsset('first', '/storage/shared.webp'),
                    makeAsset('second', '/storage/shared.webp'),
                ],
                limits: { max_assets: 20, max_gallery: 12, max_file_kb: 8192, widths: [480, 960, 1600] },
                uploading: false,
                progress: null,
            },
        });

        expect(wrapper.get('[role="alert"]').text()).toContain('file penyimpanan yang sama');
        wrapper.unmount();
    });
});
