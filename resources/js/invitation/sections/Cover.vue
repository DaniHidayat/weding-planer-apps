<script setup lang="ts">
import { computed } from 'vue';
import Ornament from '../ornaments/Ornament.vue';
import type { CoverVariant, OrnamentType } from '../templates';
import type { InvitationAsset, InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
    assets: Record<string, InvitationAsset>;
    variant: CoverVariant;
    ornament: OrnamentType | null;
    guestName: string;
}>();

const emit = defineEmits<{ open: [] }>();

const bride = computed(() => props.content.couple.bride.nickname || 'Mempelai');
const groom = computed(() => props.content.couple.groom.nickname || 'Mempelai');

const coverAsset = computed<InvitationAsset | null>(() => {
    const cover = Object.values(props.assets).find((asset) => asset.kind === 'cover');
    if (cover) {
        return cover;
    }

    return Object.values(props.assets)[0] ?? null;
});

const firstEvent = computed(() => props.content.events[0] ?? null);

const dateLabel = computed(() => {
    if (!firstEvent.value?.date) {
        return '';
    }

    const date = new Date(`${firstEvent.value.date}T00:00:00`);

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
});
</script>

<template>
    <section class="inv-cover" :class="`inv-cover--${variant}`">
        <div
            v-if="coverAsset?.url"
            class="inv-cover-media"
            :style="{
                backgroundImage: `url(${coverAsset.url})`,
                backgroundPosition: `${coverAsset.focal_x * 100}% ${coverAsset.focal_y * 100}%`,
            }"
            aria-hidden="true"
        ></div>
        <div v-else class="inv-cover-media inv-cover-media--placeholder" aria-hidden="true"></div>

        <svg v-if="variant === 'cloud-wave'" class="inv-cover-clouds" viewBox="0 0 480 240" fill="none" aria-hidden="true">
            <path d="M0 168c40 0 40-34 80-34s40 34 80 34 40-46 80-46 40 40 80 40 44-28 80-28 56 22 80 22" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".55" />
            <path d="M0 196c40 0 40-34 80-34s40 34 80 34 40-46 80-46 40 40 80 40 44-28 80-28 56 22 80 22" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".32" />
            <path d="M0 224c40 0 40-34 80-34s40 34 80 34 40-46 80-46 40 40 80 40 44-28 80-28 56 22 80 22" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".18" />
        </svg>

        <div v-if="variant === 'stripe-band'" class="inv-cover-stripes" aria-hidden="true">
            <span></span><span></span><span></span><span></span><span></span>
        </div>

        <svg v-if="variant === 'organic-arch'" class="inv-cover-blob" viewBox="0 0 480 480" fill="none" aria-hidden="true">
            <path d="M240 24c92 0 176 58 176 158 0 92-64 154-132 194-46 27-92 46-136 20-48-28-72-88-64-158 8-72 64-214 156-214Z" stroke="currentColor" stroke-width="2" opacity=".4" />
            <path d="M240 54c78 0 148 50 148 134 0 78-56 132-112 166-38 22-76 38-112 16-40-24-60-74-54-132 6-62 52-184 130-184Z" stroke="currentColor" stroke-width="1.5" opacity=".24" />
        </svg>

        <div v-if="variant === 'full-bleed-dark-hero'" class="inv-cover-hero-frame" aria-hidden="true"></div>

        <div class="inv-cover-frame">
            <Ornament v-if="ornament" :type="ornament" />
            <p class="inv-eyebrow">THE WEDDING OF</p>
            <h1 class="inv-cover-names">
                {{ bride }} <span class="inv-amp">&amp;</span> {{ groom }}
            </h1>
            <p v-if="dateLabel" class="inv-cover-date">{{ dateLabel }}</p>
            <p class="inv-cover-guest">
                Kepada Yth.<br>
                <strong>{{ guestName }}</strong>
            </p>
            <button class="inv-button inv-cover-button" type="button" @click="emit('open')">
                Buka Undangan
            </button>
        </div>
    </section>
</template>
