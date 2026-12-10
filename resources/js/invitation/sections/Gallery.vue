<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { GalleryVariant } from '../templates';
import type { InvitationAsset, InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
    assets: Record<string, InvitationAsset>;
    variant: GalleryVariant;
}>();

const selectedIndex = ref<number | null>(null);
let touchStartX = 0;

const gallery = computed<InvitationAsset[]>(() => {
    const byId = props.content.gallery_asset_ids
        .map((id) => props.assets[id])
        .filter((asset): asset is InvitationAsset => Boolean(asset));

    const all = Object.values(props.assets).filter((asset) => asset.kind === 'gallery');

    const merged = [...byId, ...all].filter((asset, index, list) => (
        list.findIndex((item) => item.id === asset.id) === index
    ));

    return merged.filter((asset) => asset.url);
});

const selected = computed<InvitationAsset | null>(() => (
    selectedIndex.value === null ? null : gallery.value[selectedIndex.value] ?? null
));

function open(index: number): void {
    selectedIndex.value = index;
}

function close(): void {
    selectedIndex.value = null;
}

function next(): void {
    if (selectedIndex.value === null) {
        return;
    }

    selectedIndex.value = (selectedIndex.value + 1) % gallery.value.length;
}

function previous(): void {
    if (selectedIndex.value === null) {
        return;
    }

    selectedIndex.value = (selectedIndex.value - 1 + gallery.value.length) % gallery.value.length;
}

function onTouchStart(event: TouchEvent): void {
    touchStartX = event.changedTouches[0]?.clientX ?? 0;
}

function onTouchEnd(event: TouchEvent): void {
    const delta = (event.changedTouches[0]?.clientX ?? 0) - touchStartX;

    if (Math.abs(delta) < 40) {
        return;
    }

    if (delta < 0) {
        next();
    } else {
        previous();
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (selectedIndex.value === null) {
        return;
    }

    if (event.key === 'Escape') {
        close();
    } else if (event.key === 'ArrowRight') {
        next();
    } else if (event.key === 'ArrowLeft') {
        previous();
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <section v-if="gallery.length" id="gallery" class="inv-section inv-reveal">
        <p class="inv-eyebrow">GALERI</p>
        <div class="inv-gallery" :class="`inv-gallery--${variant}`">
            <button
                v-for="(asset, index) in gallery"
                :key="asset.id"
                class="inv-gallery-item"
                type="button"
                :aria-label="asset.alt_text || 'Buka foto galeri'"
                @click="open(index)"
            >
                <img
                    :src="asset.url ?? ''"
                    :alt="asset.alt_text || 'Foto galeri'"
                    loading="lazy"
                    :style="{ objectPosition: `${asset.focal_x * 100}% ${asset.focal_y * 100}%` }"
                >
            </button>
        </div>

        <div
            v-if="selected"
            class="inv-lightbox"
            role="dialog"
            aria-modal="true"
            aria-label="Foto galeri"
            @click.self="close"
            @touchstart.passive="onTouchStart"
            @touchend.passive="onTouchEnd"
        >
            <button class="inv-lightbox-close" type="button" aria-label="Tutup foto" @click="close">×</button>
            <button
                v-if="gallery.length > 1"
                class="inv-lightbox-nav inv-lightbox-prev"
                type="button"
                aria-label="Foto sebelumnya"
                @click="previous"
            >‹</button>
            <img :src="selected.url ?? ''" :alt="selected.alt_text || 'Foto galeri diperbesar'">
            <button
                v-if="gallery.length > 1"
                class="inv-lightbox-nav inv-lightbox-next"
                type="button"
                aria-label="Foto berikutnya"
                @click="next"
            >›</button>
        </div>
    </section>
</template>
