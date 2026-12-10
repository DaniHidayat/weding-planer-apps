<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { createRevealObserver } from './core/useReveal';
import { postJson } from './core/api';
import { buildThemeVars, type Palette, type RenderTheme } from './core/useTheme';
import { useMusic } from './core/useMusic';
import { resolveTemplate } from './templates';
import Closing from './sections/Closing.vue';
import Countdown from './sections/Countdown.vue';
import Couple from './sections/Couple.vue';
import Cover from './sections/Cover.vue';
import Events from './sections/Events.vue';
import Gallery from './sections/Gallery.vue';
import Gift from './sections/Gift.vue';
import Opening from './sections/Opening.vue';
import Rsvp from './sections/Rsvp.vue';
import Story from './sections/Story.vue';
import Wishes from './sections/Wishes.vue';
import type { InvitationAsset, InvitationContent, InvitationMusic, PublicEndpoints, PublicGuest } from './types';

type SectionConfig = { key: string; visible: boolean; locked?: boolean };

type InvitationPayload = {
    mode: string;
    slug: string;
    template: { slug: string; name: string; tagline: string | null };
    palette: Palette | null;
    theme: RenderTheme;
    content: InvitationContent;
    sections: SectionConfig[];
    assets: Record<string, InvitationAsset>;
    music: InvitationMusic;
    branding: { show: boolean };
    meta: { title: string; description: string; guest_name: string | null };
    guest?: PublicGuest | null;
    endpoints?: PublicEndpoints | null;
};

const props = defineProps<{
    initial: InvitationPayload;
}>();

const state = reactive<InvitationPayload>(JSON.parse(JSON.stringify(props.initial)) as InvitationPayload);
const opened = ref(false);
const templateConfig = computed(() => resolveTemplate(state.template.slug));
const themeVars = computed(() => buildThemeVars(state.palette, state.theme));
const music = useMusic(state.music?.provider === 'youtube' ? null : state.music?.url ?? null);
const musicAvailable = music.available;
const musicPlaying = music.playing;
const guestName = computed(() => state.meta.guest_name || 'Tamu Undangan');
const shareFeedback = ref('');
const reportFeedback = ref('');

const reveal = createRevealObserver();

const sectionVisibility = computed<Record<string, boolean>>(() => {
    const map: Record<string, boolean> = {};
    state.sections.forEach((section) => {
        map[section.key] = section.visible;
    });

    return map;
});

function visible(key: string): boolean {
    return sectionVisibility.value[key] ?? false;
}

function scrollTo(id: string): void {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function toggleMusic(): void {
    void music.toggle();
}

async function shareInvitation(): Promise<void> {
    const url = state.endpoints?.share_url ?? window.location.href;
    const title = state.meta.title;

    try {
        if (navigator.share) {
            await navigator.share({ title, text: state.meta.description, url });
            shareFeedback.value = '';
            return;
        }

        await navigator.clipboard.writeText(url);
        shareFeedback.value = 'Tautan undangan tersalin.';
    } catch {
        shareFeedback.value = 'Tautan: ' + url;
    }
}

async function reportInvitation(): Promise<void> {
    if (!state.endpoints) {
        return;
    }

    reportFeedback.value = 'Mengirim laporan…';

    try {
        const response = await postJson<{ message: string }>(state.endpoints.report, {
            reason: 'Dilaporkan oleh tamu dari halaman undangan.',
        });
        reportFeedback.value = response.message;
    } catch (exception) {
        reportFeedback.value = exception instanceof Error ? exception.message : 'Laporan gagal dikirim.';
    }
}

function openInvitation(): void {
    opened.value = true;
    void music.play();
    void nextTick(() => {
        reveal.observeAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

function onMessage(event: MessageEvent): void {
    const payload = event.data as { type?: string; data?: Partial<InvitationPayload> } | null;
    if (!payload || payload.type !== 'invitation:update' || !payload.data) {
        return;
    }

    Object.assign(state, payload.data);
}

watch(state, () => {
    void nextTick(() => reveal.observeAll());
}, { deep: true });

onMounted(() => {
    window.addEventListener('message', onMessage);
    reveal.observeAll();

    if (state.mode === 'preview' && window.parent !== window) {
        window.parent.postMessage({ type: 'invitation:preview-ready' }, window.location.origin);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('message', onMessage);
    reveal.disconnect();
});
</script>

<template>
    <div
        class="inv-root"
        :class="[templateConfig.className, `inv-animation-${state.theme.animation}`]"
        :style="themeVars"
    >
        <div v-if="!opened" class="inv-gate">
            <Cover
                :content="state.content"
                :assets="state.assets"
                :variant="templateConfig.coverVariant"
                :ornament="state.theme.ornaments ? templateConfig.ornament : null"
                :guest-name="guestName"
                @open="openInvitation"
            />
        </div>

        <template v-else>
            <main class="inv-main">
                <section v-if="visible('opening')" class="inv-section inv-reveal">
                    <Opening :content="state.content" />
                </section>

                <Couple v-if="visible('couple')" :content="state.content" :assets="state.assets" :variant="templateConfig.variants.couple" />

                <Events v-if="visible('events') && state.content.events.length" :content="state.content" :variant="templateConfig.variants.events" :calendar-base="state.endpoints?.calendar_base" />

                <Countdown v-if="visible('countdown')" :content="state.content" />

                <Story v-if="visible('story')" :content="state.content" :assets="state.assets" :variant="templateConfig.variants.story" />

                <Gallery v-if="visible('gallery')" :content="state.content" :assets="state.assets" :variant="templateConfig.variants.gallery" />

                <Gift v-if="visible('gift') && state.content.gift.enabled" :content="state.content" :variant="templateConfig.variants.gift" />

                <Rsvp
                    v-if="visible('rsvp')"
                    :content="state.content"
                    :preview-mode="state.mode === 'preview'"
                    :guest="state.guest"
                    :endpoints="state.endpoints"
                />

                <Wishes
                    v-if="visible('wishes')"
                    :content="state.content"
                    :preview-mode="state.mode === 'preview'"
                    :guest="state.guest"
                    :endpoints="state.endpoints"
                />

                <Closing :content="state.content" />
            </main>

            <nav class="inv-nav" aria-label="Navigasi undangan">
                <button type="button" @click="scrollTo('opening')"><span aria-hidden="true">⌂</span>Beranda</button>
                <button type="button" @click="scrollTo('couple')"><span aria-hidden="true">♡</span>Mempelai</button>
                <button type="button" @click="scrollTo('events')"><span aria-hidden="true">◷</span>Acara</button>
                <button type="button" @click="scrollTo('gallery')"><span aria-hidden="true">▦</span>Galeri</button>
                <button type="button" @click="scrollTo('wishes')"><span aria-hidden="true">✉</span>Ucapan</button>
            </nav>

            <footer class="inv-footer">
                <template v-if="state.branding.show">
                    Dibuat dengan <strong>Bismillah Wedding Planner</strong>
                </template>
                <a
                    v-if="state.endpoints?.ticket_url"
                    class="inv-button inv-button-outline inv-ticket-link"
                    :href="state.endpoints.ticket_url"
                >Lihat tiket QR</a>
                <div v-if="state.endpoints" class="inv-footer-actions">
                    <button type="button" @click="shareInvitation">Bagikan</button>
                    <button type="button" @click="reportInvitation">Laporkan</button>
                </div>
                <p v-if="shareFeedback" class="inv-hint" role="status">{{ shareFeedback }}</p>
                <p v-if="reportFeedback" class="inv-hint" role="status">{{ reportFeedback }}</p>
            </footer>

            <button
                v-if="musicAvailable"
                class="inv-music-toggle"
                type="button"
                :aria-pressed="musicPlaying"
                :aria-label="musicPlaying ? 'Jeda musik' : 'Putar musik'"
                @click="toggleMusic"
            >
                {{ musicPlaying ? '❚❚' : '♪' }}
            </button>
        </template>
    </div>
</template>
