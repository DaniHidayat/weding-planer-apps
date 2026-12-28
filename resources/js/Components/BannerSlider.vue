<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { BannerSlide } from '../banner';

const props = defineProps<{
    banners: BannerSlide[];
}>();

const AUTOPLAY_MS = 5500;
const SWIPE_THRESHOLD = 40;

const slides = computed(() => props.banners.filter((banner) => Boolean(banner.image_url)));
const count = computed(() => slides.value.length);
const index = ref(0);
const paused = ref(false);
const prefersReducedMotion = ref(false);

let timer: number | null = null;
let touchStartX = 0;
let touchStartY = 0;
let touchMoved = false;

function goTo(target: number): void {
    if (count.value <= 1) {
        return;
    }

    index.value = ((target % count.value) + count.value) % count.value;
    restartAutoplay();
}

function next(): void {
    goTo(index.value + 1);
}

function prev(): void {
    goTo(index.value - 1);
}

function stopAutoplay(): void {
    if (timer !== null) {
        window.clearInterval(timer);
        timer = null;
    }
}

function restartAutoplay(): void {
    stopAutoplay();

    if (count.value <= 1 || prefersReducedMotion.value) {
        return;
    }

    timer = window.setInterval(() => {
        if (paused.value || document.hidden || count.value <= 1) {
            return;
        }

        index.value = (index.value + 1) % count.value;
    }, AUTOPLAY_MS);
}

function handleVisibilityChange(): void {
    if (!document.hidden) {
        restartAutoplay();
    }
}

function handleTouchStart(event: TouchEvent): void {
    const touch = event.changedTouches[0];
    if (!touch) {
        return;
    }

    touchStartX = touch.clientX;
    touchStartY = touch.clientY;
    touchMoved = false;
    paused.value = true;
}

function handleTouchMove(event: TouchEvent): void {
    const touch = event.changedTouches[0];
    if (!touch || !touchStartX) {
        return;
    }

    const deltaX = Math.abs(touch.clientX - touchStartX);
    const deltaY = Math.abs(touch.clientY - touchStartY);

    if (deltaX > 8 && deltaX > deltaY) {
        touchMoved = true;
    }
}

function handleTouchEnd(event: TouchEvent): void {
    paused.value = false;

    const touch = event.changedTouches[0];
    if (!touch || !touchStartX) {
        touchStartX = 0;
        return;
    }

    const deltaX = touch.clientX - touchStartX;
    const deltaY = touch.clientY - touchStartY;
    touchStartX = 0;

    if (Math.abs(deltaX) >= SWIPE_THRESHOLD && Math.abs(deltaX) > Math.abs(deltaY)) {
        if (deltaX < 0) {
            next();
        } else {
            prev();
        }
    }
}

function handleTouchCancel(): void {
    touchStartX = 0;
    paused.value = false;
}

function handleSlideClick(event: MouseEvent): void {
    // Swipe tidak boleh ikut membuka tautan banner.
    if (touchMoved) {
        event.preventDefault();
        touchMoved = false;
    }
}

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function track(banner: BannerSlide, event: 'impression' | 'click'): void {
    if (!banner.is_ad) {
        return;
    }

    const url = `/banners/${banner.id}/${event}`;

    void fetch(url, {
        method: 'POST',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).catch(() => undefined);
}

function trackImpression(banner: BannerSlide | undefined): void {
    if (!banner?.is_ad) {
        return;
    }

    const storageKey = `banner-impression:${banner.id}`;
    try {
        if (window.sessionStorage.getItem(storageKey)) {
            return;
        }
        window.sessionStorage.setItem(storageKey, '1');
    } catch {
        // sessionStorage bisa tidak tersedia di mode privat; tetap catat sekali.
    }

    track(banner, 'impression');
}

watch(
    () => count.value,
    (total) => {
        if (total === 0) {
            index.value = 0;
        } else if (index.value >= total) {
            index.value = 0;
        }

        restartAutoplay();
    },
    { immediate: true },
);

watch(
    () => slides.value[index.value]?.id,
    () => trackImpression(slides.value[index.value]),
    { immediate: true },
);

onMounted(() => {
    prefersReducedMotion.value = typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.addEventListener('visibilitychange', handleVisibilityChange);
    restartAutoplay();
});

onBeforeUnmount(() => {
    stopAutoplay();
    document.removeEventListener('visibilitychange', handleVisibilityChange);
});
</script>

<template>
    <section
        v-if="slides.length"
        class="banner-slider"
        aria-roledescription="carousel"
        aria-label="Banner promosi"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
        @keydown.left.prevent="prev"
        @keydown.right.prevent="next"
    >
        <div
            class="banner-slider-viewport"
            @touchstart.passive="handleTouchStart"
            @touchmove.passive="handleTouchMove"
            @touchend.passive="handleTouchEnd"
            @touchcancel.passive="handleTouchCancel"
        >
            <div class="banner-slider-track" :style="{ transform: `translate3d(-${index * 100}%, 0, 0)` }">
                <div
                    v-for="(banner, slideIndex) in slides"
                    :key="banner.id"
                    class="banner-slide"
                    role="group"
                    aria-roledescription="slide"
                    :aria-label="`${slideIndex + 1} dari ${slides.length}: ${banner.title}`"
                    :aria-hidden="slideIndex !== index"
                >
                    <a
                        v-if="banner.target_url"
                        class="banner-slide-link"
                        :href="banner.target_url"
                        target="_blank"
                        :rel="banner.is_ad ? 'noopener noreferrer sponsored' : 'noopener noreferrer'"
                        :tabindex="slideIndex === index ? 0 : -1"
                        :aria-label="`${banner.title}${banner.advertiser_name ? ' oleh ' + banner.advertiser_name : ''}. Buka di tab baru`"
                        draggable="false"
                        @click="handleSlideClick($event); track(banner, 'click')"
                    >
                        <img :src="banner.image_url!" :alt="banner.description || banner.title" loading="lazy" draggable="false">
                    </a>
                    <template v-else>
                        <img :src="banner.image_url!" :alt="banner.description || banner.title" loading="lazy" draggable="false">
                    </template>
                    <span v-if="banner.is_ad" class="banner-ad-badge">Iklan</span>
                </div>
            </div>

            <template v-if="slides.length > 1">
                <button class="banner-slider-arrow prev" type="button" aria-label="Banner sebelumnya" @click="prev">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7" /></svg>
                </button>
                <button class="banner-slider-arrow next" type="button" aria-label="Banner berikutnya" @click="next">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7" /></svg>
                </button>
            </template>
        </div>

        <div v-if="slides.length > 1" class="banner-slider-dots" role="tablist" aria-label="Pilih banner">
            <button
                v-for="(banner, slideIndex) in slides"
                :key="banner.id"
                class="banner-slider-dot"
                :class="{ active: slideIndex === index }"
                type="button"
                role="tab"
                :aria-selected="slideIndex === index"
                :aria-label="`Tampilkan banner ${slideIndex + 1}: ${banner.title}`"
                @click="goTo(slideIndex)"
            ></button>
        </div>
    </section>
</template>
