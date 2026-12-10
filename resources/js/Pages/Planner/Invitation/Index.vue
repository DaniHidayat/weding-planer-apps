<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import GuestsTabs from '../../../Components/GuestsTabs.vue';
import PriceTag from '../../../Components/PriceTag.vue';
import InvitationDashboard from './Dashboard.vue';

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
    manifest: Record<string, unknown>;
    palettes: Palette[];
    default_palette: Palette | null;
    tone: 'light' | 'dark';
    price_idr: number;
    preview_path: string | null;
    version: number;
};

type InvitationSummary = {
    id: string;
    slug: string;
    status: string;
    status_label: string;
    template: { slug: string; name: string } | null;
    public_url: string;
    share_url: string;
    preview_url: string;
    edit_url: string;
    can_publish: boolean;
    has_unpublished_changes: boolean;
    published_at: string | null;
    updated_at: string | null;
};

type DashboardStats = {
    rsvp: {
        attending: number;
        not_attending: number;
        maybe: number;
        pending: number;
        total_guests: number;
    };
    wishes: { total: number; visible: number; pending: number; hidden: number };
    visits: {
        total: number;
        unique: number;
        days: Array<{ date: string; label: string; views: number; unique_views: number }>;
    };
};

type InvitationWishSummary = {
    id: string;
    name: string;
    message: string;
    status: string;
    status_label: string;
    created_at: string | null;
};

type InvitationCompleteness = {
    ready: boolean;
    missing: string[];
    warnings: string[];
    sections: Array<{ key: string; label: string; visible: boolean; filled: boolean }>;
};

type ShareSummary = {
    total: number;
    sent: number;
    unsent: number;
    with_phone: number;
};

const props = defineProps<{
    mode: 'catalog' | 'dashboard';
    invitation: InvitationSummary | null;
    templates: Template[];
    stats: DashboardStats | null;
    wishes: InvitationWishSummary[];
    shareSummary: ShareSummary | null;
    completeness: InvitationCompleteness | null;
    planLabel: string;
    wedding: {
        bride_name: string;
        groom_name: string;
        wedding_date: string | null;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const search = ref('');
const style = ref('all');
const culture = ref('all');
const tone = ref('all');

const templateForm = useForm({ template_slug: '' });

const styleOptions = computed(() => {
    const values = new Set<string>();
    props.templates.forEach((template) => template.tags.forEach((tag) => values.add(tag)));

    return Array.from(values).sort((a, b) => a.localeCompare(b));
});

const cultureOptions = computed(() => {
    const values = new Set<string>();
    props.templates.forEach((template) => {
        if (template.culture) {
            values.add(template.culture);
        }
    });

    return Array.from(values).sort((a, b) => a.localeCompare(b));
});

const filteredTemplates = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.templates.filter((template) => {
        const matchesSearch = term === ''
            || template.name.toLowerCase().includes(term)
            || (template.tagline ?? '').toLowerCase().includes(term);
        const matchesStyle = style.value === 'all' || template.tags.includes(style.value);
        const matchesCulture = culture.value === 'all' || template.culture === culture.value;
        const matchesTone = tone.value === 'all' || template.tone === tone.value;

        return matchesSearch && matchesStyle && matchesCulture && matchesTone;
    });
});

function previewStyle(template: Template): Record<string, string> {
    const palette = template.default_palette;

    if (!palette) {
        return {
            background: 'linear-gradient(150deg, #edf2eb, #fafbf8)',
            color: '#2b2f2a',
        };
    }

    return {
        background: `linear-gradient(155deg, ${palette.bg} 0%, ${palette.surface} 65%, ${palette.bg} 100%)`,
        color: palette.text,
        '--preview-primary': palette.primary,
        '--preview-accent': palette.accent,
    };
}

function useTemplate(slug: string): void {
    templateForm.template_slug = slug;
    templateForm.post('/guests/invitation', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Undangan Digital - Bismillah Nikah" />

    <AppLayout active-page="guests" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Undangan Digital</h1>
                <p class="page-subtitle">Pilih desain, isi data, bagikan link. Gratis selama peluncuran.</p>
            </div>
        </div>

        <GuestsTabs active="invitation" :invitation-status="invitation?.status ?? null" />

        <template v-if="mode === 'catalog'">
            <div class="invitation-intro card">
                <div>
                    <p class="tiny-label">10 TEMPLATE SIAP PAKAI</p>
                    <h2>Undangan khas Indonesia, tanpa perlu jago desain.</h2>
                    <p>Satu undangan aktif per pernikahan. Anda bisa mengganti template kapan saja tanpa mengisi ulang data.</p>
                </div>
                <PriceTag />
            </div>

            <div class="toolbar invitation-toolbar">
                <div class="toolbar-left invitation-filter-grid">
                    <label class="search-field">
                        <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="8.5" cy="8.5" r="5.5"></circle>
                            <path d="m13 13 4 4"></path>
                        </svg>
                        <input v-model="search" type="search" maxlength="80" placeholder="Cari nama template" aria-label="Cari template undangan">
                    </label>
                    <label class="form-field">
                        <span class="tiny-label">GAYA</span>
                        <select v-model="style" class="filter-select">
                            <option value="all">Semua gaya</option>
                            <option v-for="option in styleOptions" :key="option" :value="option">{{ option }}</option>
                        </select>
                    </label>
                    <label class="form-field">
                        <span class="tiny-label">ADAT / BUDAYA</span>
                        <select v-model="culture" class="filter-select">
                            <option value="all">Semua budaya</option>
                            <option v-for="option in cultureOptions" :key="option" :value="option">{{ option }}</option>
                        </select>
                    </label>
                    <label class="form-field">
                        <span class="tiny-label">WARNA</span>
                        <select v-model="tone" class="filter-select">
                            <option value="all">Semua warna</option>
                            <option value="light">Terang</option>
                            <option value="dark">Gelap</option>
                        </select>
                    </label>
                </div>
                <div class="toolbar-right">
                    <span class="small muted">{{ filteredTemplates.length }} template</span>
                </div>
            </div>

            <div v-if="filteredTemplates.length" class="invitation-grid">
                <article v-for="template in filteredTemplates" :key="template.slug" class="invitation-card card">
                    <div class="invitation-card-preview" :style="previewStyle(template)">
                        <img
                            v-if="template.preview_path"
                            :src="template.preview_path"
                            :alt="`Pratinjau template ${template.name}`"
                            loading="lazy"
                        >
                        <template v-else>
                            <span class="invitation-card-mark" aria-hidden="true">✦</span>
                            <strong>{{ wedding.bride_name }} &amp; {{ wedding.groom_name }}</strong>
                            <small>{{ template.name }}</small>
                        </template>
                    </div>
                    <div class="invitation-card-body">
                        <div class="invitation-card-heading">
                            <h3>{{ template.name }}</h3>
                            <PriceTag :amount="template.price_idr" />
                        </div>
                        <p class="invitation-card-tagline">{{ template.tagline }}</p>
                        <div class="invitation-tag-list">
                            <span v-if="template.culture" class="invitation-tag is-culture">{{ template.culture }}</span>
                            <span v-for="tag in template.tags" :key="tag" class="invitation-tag">{{ tag }}</span>
                        </div>
                        <div class="invitation-card-actions">
                            <Link :href="`/guests/invitation/templates/${template.slug}/demo`" class="button button-quiet button-small">
                                Lihat demo
                            </Link>
                            <button
                                class="button button-primary button-small"
                                type="button"
                                :disabled="templateForm.processing"
                                @click="useTemplate(template.slug)"
                            >
                                {{ templateForm.processing && templateForm.template_slug === template.slug ? 'Membuat...' : 'Pakai template' }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="card empty-state invitation-empty">
                <span class="table-empty-state-icon" aria-hidden="true">✉</span>
                <strong>Template tidak ditemukan</strong>
                <p>Coba ubah kata kunci atau filter gaya, budaya, dan warna.</p>
            </div>
        </template>

        <template v-else-if="invitation && stats && shareSummary && completeness">
            <InvitationDashboard
                :invitation="invitation"
                :templates="templates"
                :stats="stats"
                :wishes="wishes"
                :share-summary="shareSummary"
                :completeness="completeness"
                :plan-label="planLabel"
            />
        </template>
    </AppLayout>
</template>
