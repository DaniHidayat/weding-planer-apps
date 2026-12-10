<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PriceTag from '../../../Components/PriceTag.vue';

type Palette = {
    name: string;
    bg: string;
    surface: string;
    text: string;
    muted: string;
    primary: string;
    onPrimary: string;
    accent: string;
};

type Template = {
    slug: string;
    name: string;
    tagline: string | null;
    culture: string | null;
    tags: string[];
    palettes: Palette[];
    default_palette: Palette | null;
    price_idr: number;
};

const props = defineProps<{
    template: Template;
    sample: {
        couple: {
            bride: { nickname: string };
            groom: { nickname: string };
        };
        events: Array<{ date_label: string; title: string; venue: string }>;
        greeting: string;
    };
    hasInvitation: boolean;
    wedding: {
        bride_name: string;
        groom_name: string;
        wedding_date: string | null;
    };
}>();

const form = useForm({ template_slug: props.template.slug });

const themeVars = computed<Record<string, string>>(() => {
    const palette = props.template.default_palette;

    return {
        '--inv-bg': palette?.bg ?? '#F7F5EF',
        '--inv-surface': palette?.surface ?? '#FFFFFF',
        '--inv-text': palette?.text ?? '#2B2F2A',
        '--inv-muted': palette?.muted ?? '#5F6A5C',
        '--inv-primary': palette?.primary ?? '#44603F',
        '--inv-on-primary': palette?.onPrimary ?? '#FFFFFF',
        '--inv-accent': palette?.accent ?? '#B08D4A',
    };
});

const firstEvent = computed(() => props.sample.events[0] ?? null);

function useTemplate(): void {
    if (props.hasInvitation) {
        return;
    }

    form.post('/guests/invitation');
}
</script>

<template>
    <Head :title="`Demo ${template.name} - Bismillah Nikah`" />

    <div class="invitation-demo-page" :style="themeVars">
        <header class="invitation-demo-topbar">
            <Link href="/guests/invitation" class="invitation-demo-back">← Kembali ke katalog</Link>
            <div class="invitation-demo-title">
                <strong>{{ template.name }}</strong>
                <small>{{ template.tagline }}</small>
            </div>
            <span class="invitation-demo-badge">Pratinjau</span>
        </header>

        <main class="invitation-demo-stage">
            <div class="invitation-phone">
                <div class="invitation-phone-screen">
                    <iframe
                        class="invitation-demo-iframe"
                        :src="`/guests/invitation/templates/${template.slug}/render`"
                        :title="`Pratinjau ${template.name}`"
                        loading="lazy"
                    ></iframe>
                </div>
            </div>

            <aside class="invitation-demo-facts">
                <p class="tiny-label">TENTANG TEMPLATE</p>
                <h2>{{ template.name }}</h2>
                <p>{{ template.tagline }}</p>
                <dl>
                    <div><dt>Budaya</dt><dd>{{ template.culture ?? 'Umum' }}</dd></div>
                    <div><dt>Gaya</dt><dd>{{ template.tags.join(', ') }}</dd></div>
                    <div><dt>Palet</dt><dd>{{ template.default_palette?.name ?? 'Utama' }}</dd></div>
                </dl>
                <div class="invitation-demo-palette" aria-hidden="true">
                    <span
                        v-for="palette in template.palettes"
                        :key="palette.name"
                        :title="palette.name"
                        :style="{ background: `linear-gradient(135deg, ${palette.bg}, ${palette.primary})` }"
                    ></span>
                </div>
            </aside>
        </main>

        <footer class="invitation-demo-actions">
            <PriceTag :amount="template.price_idr" />
            <p v-if="hasInvitation" class="invitation-demo-warning">
                Anda sudah memiliki undangan aktif. Kembali ke tab Undangan Digital.
            </p>
            <button
                v-else
                class="button button-primary"
                type="button"
                :disabled="form.processing"
                @click="useTemplate"
            >
                {{ form.processing ? 'Membuat undangan...' : 'Pakai template ini' }}
            </button>
        </footer>
    </div>
</template>
