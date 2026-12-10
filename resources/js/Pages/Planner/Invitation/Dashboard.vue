<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type TemplateOption = {
    slug: string;
    name: string;
};

type DashboardInvitation = {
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

type Stats = {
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

type Wish = {
    id: string;
    name: string;
    message: string;
    status: string;
    status_label: string;
    created_at: string | null;
};

type Completeness = {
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
    invitation: DashboardInvitation;
    templates: TemplateOption[];
    stats: Stats;
    wishes: Wish[];
    shareSummary: ShareSummary;
    completeness: Completeness;
    planLabel: string;
}>();

const copied = ref('');
const publishForm = useForm({});
const slugForm = useForm({
    slug: props.invitation.slug,
    confirm: false,
});
const templateForm = useForm({
    template_slug: props.invitation.template?.slug ?? '',
});

const isPublished = computed(() => props.invitation.status === 'published');
const isSuspended = computed(() => props.invitation.status === 'suspended');
const alreadyShared = computed(() => isPublished.value || props.shareSummary.sent > 0);
const publishLabel = computed(() => {
    if (isPublished.value) {
        return 'Perbarui undangan';
    }

    if (props.invitation.status === 'unpublished') {
        return 'Terbitkan kembali';
    }

    return 'Terbitkan undangan';
});
const maxVisits = computed(() => Math.max(1, ...props.stats.visits.days.map((day) => day.views)));
const visibleSections = computed(() => props.completeness.sections.filter((section) => section.visible));

async function copy(value: string, key: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(value);
        copied.value = key;
        window.setTimeout(() => {
            if (copied.value === key) {
                copied.value = '';
            }
        }, 2200);
    } catch {
        copied.value = '';
    }
}

function submitPublish(): void {
    const message = isPublished.value
        ? 'Perbarui undangan? Tautan publik akan langsung memakai data terbaru.'
        : 'Terbitkan undangan sekarang? Tautan publik akan aktif.';

    publishForm.post('/guests/invitation/publish', {
        preserveScroll: true,
        onBefore: () => window.confirm(message),
    });
}

function submitUnpublish(): void {
    if (!window.confirm('Nonaktifkan undangan? Tautan publik tidak akan menampilkan undangan sampai diterbitkan lagi.')) {
        return;
    }

    publishForm.post('/guests/invitation/unpublish', { preserveScroll: true });
}

function submitSlug(): void {
    if (alreadyShared.value && slugForm.slug !== props.invitation.slug && !slugForm.confirm) {
        slugForm.setError('slug', 'Konfirmasi bahwa tautan lama akan mati sebelum mengganti alamat.');
        return;
    }

    slugForm.patch('/guests/invitation/slug', {
        preserveScroll: true,
        onSuccess: () => {
            slugForm.confirm = false;
        },
    });
}

function submitTemplate(): void {
    templateForm.post('/guests/invitation/template', {
        preserveScroll: true,
    });
}

function refreshStats(): void {
    router.reload({ only: ['stats', 'wishes', 'shareSummary', 'completeness', 'invitation'] });
}

function toggleWish(wish: Wish): void {
    router.patch(`/guests/invitation/wishes/${wish.id}`, {
        action: wish.status === 'hidden' ? 'show' : 'hide',
    }, {
        preserveScroll: true,
    });
}

function deleteWish(wish: Wish): void {
    if (!window.confirm(`Hapus ucapan dari ${wish.name}? Tindakan ini permanen.`)) {
        return;
    }

    router.delete(`/guests/invitation/wishes/${wish.id}`, { preserveScroll: true });
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}
</script>

<template>
    <div class="invitation-dashboard-stack">
        <section class="card invitation-dashboard">
            <div class="invitation-dashboard-head">
                <div>
                    <p class="tiny-label">UNDANGAN ANDA</p>
                    <h2>{{ invitation.template?.name ?? 'Undangan Digital' }}</h2>
                    <p class="muted">
                        Status: <strong>{{ invitation.status_label }}</strong>
                        <span v-if="invitation.has_unpublished_changes" class="invitation-inline-warning">· ada perubahan belum diterbitkan</span>
                    </p>
                </div>
                <div class="invitation-dashboard-badge">
                    <span class="status-badge" :class="invitation.status">{{ invitation.status_label }}</span>
                    <span class="price-tag is-free">Gratis</span>
                </div>
            </div>

            <div class="invitation-link-box">
                <span class="tiny-label">TAUTAN UNDANGAN</span>
                <div class="invitation-link-row">
                    <code>{{ invitation.public_url }}</code>
                    <div class="invitation-link-actions">
                        <button class="button button-quiet button-small" type="button" @click="copy(invitation.public_url, 'public')">
                            {{ copied === 'public' ? 'Tersalin' : 'Salin' }}
                        </button>
                        <a class="button button-quiet button-small" :href="invitation.public_url" target="_blank" rel="noopener noreferrer">Buka</a>
                    </div>
                </div>
                <p v-if="!isPublished" class="invitation-hint">
                    Tautan publik baru menampilkan undangan setelah diterbitkan.
                </p>
                <p v-else-if="invitation.has_unpublished_changes" class="invitation-hint">
                    Halaman publik masih memakai versi terakhir yang diterbitkan. Tekan Perbarui untuk menerapkan perubahan.
                </p>
            </div>

            <div class="invitation-dashboard-actions">
                <button
                    v-if="!isSuspended"
                    class="button button-primary"
                    type="button"
                    :disabled="publishForm.processing || !invitation.can_publish"
                    @click="submitPublish"
                >{{ publishForm.processing ? 'Memproses...' : publishLabel }}</button>
                <button
                    v-if="isPublished"
                    class="button button-danger"
                    type="button"
                    :disabled="publishForm.processing"
                    @click="submitUnpublish"
                >Nonaktifkan</button>
                <Link :href="invitation.edit_url" class="button button-quiet">Edit undangan</Link>
                <a :href="invitation.preview_url" class="button button-quiet" target="_blank" rel="noopener noreferrer">Pratinjau draf</a>
                <Link :href="invitation.share_url" class="button button-quiet">Bagikan ke tamu</Link>
            </div>

            <div v-if="isSuspended" class="budget-warning" role="status">
                <span>!</span>
                <div>Undangan sedang ditangguhkan oleh admin. Hubungi dukungan bila Anda merasa ini keliru.</div>
            </div>
        </section>

        <section class="card invitation-completeness">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Kesiapan terbit</h2>
                    <p class="small muted">Ringkasan ini tidak menghalangi penerbitan, tetapi membantu menghindari undangan yang kosong.</p>
                </div>
                <span class="status-badge" :class="completeness.ready ? 'done' : 'in_progress'">
                    {{ completeness.ready ? 'Siap' : 'Perlu dilengkapi' }}
                </span>
            </div>

            <div v-if="completeness.missing.length" class="invitation-alert">
                <strong>Wajib dilengkapi:</strong>
                <ul>
                    <li v-for="item in completeness.missing" :key="item">{{ item }}</li>
                </ul>
            </div>
            <div v-else class="invitation-alert is-success">
                Nama mempelai, tanggal, dan lokasi acara sudah terisi.
            </div>

            <div v-if="completeness.warnings.length" class="invitation-warning-list">
                <p v-for="warning in completeness.warnings" :key="warning">{{ warning }}</p>
            </div>

            <div class="invitation-section-summary">
                <span
                    v-for="section in visibleSections"
                    :key="section.key"
                    class="invitation-section-chip"
                    :class="{ 'is-filled': section.filled }"
                >
                    {{ section.label }} · {{ section.filled ? 'terisi' : 'kosong' }}
                </span>
            </div>
        </section>

        <section class="card invitation-stats">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Statistik ringan</h2>
                    <p class="small muted">Kunjungan harian, konfirmasi tamu, dan ucapan.</p>
                </div>
                <button class="button button-quiet button-small" type="button" @click="refreshStats">Muat ulang</button>
            </div>

            <div class="invitation-stat-grid">
                <div class="invitation-stat">
                    <span class="tiny-label">KUNJUNGAN</span>
                    <strong>{{ stats.visits.total }}</strong>
                    <small>{{ stats.visits.unique }} pengunjung unik</small>
                </div>
                <div class="invitation-stat">
                    <span class="tiny-label">HADIR</span>
                    <strong>{{ stats.rsvp.attending }}</strong>
                    <small>konfirmasi hadir</small>
                </div>
                <div class="invitation-stat">
                    <span class="tiny-label">TIDAK HADIR</span>
                    <strong>{{ stats.rsvp.not_attending }}</strong>
                    <small>konfirmasi tidak hadir</small>
                </div>
                <div class="invitation-stat">
                    <span class="tiny-label">RAGU</span>
                    <strong>{{ stats.rsvp.maybe }}</strong>
                    <small>belum memutuskan</small>
                </div>
                <div class="invitation-stat">
                    <span class="tiny-label">BELUM KONFIRMASI</span>
                    <strong>{{ stats.rsvp.pending }}</strong>
                    <small>dari {{ stats.rsvp.total_guests }} tamu</small>
                </div>
                <div class="invitation-stat">
                    <span class="tiny-label">UCAPAN</span>
                    <strong>{{ stats.wishes.total }}</strong>
                    <small>{{ stats.wishes.visible }} tampil · {{ stats.wishes.pending }} menunggu</small>
                </div>
            </div>

            <div class="invitation-visit-chart" aria-label="Grafik kunjungan 14 hari terakhir">
                <div v-for="day in stats.visits.days" :key="day.date" class="invitation-visit-day">
                    <span class="invitation-visit-bar" :style="{ height: `${Math.max(3, (day.views / maxVisits) * 100)}%` }" :title="`${day.label}: ${day.views} kunjungan`"></span>
                    <small>{{ day.label }}</small>
                </div>
            </div>

            <div class="invitation-share-summary">
                <div>
                    <span class="tiny-label">PEMBAGIAN KE TAMU</span>
                    <strong>{{ shareSummary.sent }} / {{ shareSummary.total }} tamu ditandai terkirim</strong>
                </div>
                <Link :href="invitation.share_url" class="button button-quiet button-small">Buka halaman bagikan</Link>
            </div>
        </section>

        <section class="card invitation-wish-panel">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Kelola ucapan</h2>
                    <p class="small muted">Sembunyikan ucapan yang tidak pantas atau hapus permanen.</p>
                </div>
                <span class="small muted">{{ wishes.length }} terbaru</span>
            </div>

            <div v-if="wishes.length" class="invitation-wish-list">
                <article v-for="wish in wishes" :key="wish.id" class="invitation-wish-row">
                    <div>
                        <div class="invitation-wish-meta">
                            <strong>{{ wish.name }}</strong>
                            <span class="status-badge" :class="wish.status">{{ wish.status_label }}</span>
                            <small>{{ formatDate(wish.created_at) }}</small>
                        </div>
                        <p>{{ wish.message }}</p>
                    </div>
                    <div class="invitation-wish-actions">
                        <button class="button button-quiet button-small" type="button" @click="toggleWish(wish)">
                            {{ wish.status === 'hidden' ? 'Tampilkan' : 'Sembunyikan' }}
                        </button>
                        <button class="button button-danger button-small" type="button" @click="deleteWish(wish)">Hapus</button>
                    </div>
                </article>
            </div>
            <p v-else class="small muted">Belum ada ucapan dari tamu.</p>
        </section>

        <div class="invitation-settings-grid">
            <section class="card invitation-settings-card">
                <h2 class="section-title">Atur alamat link</h2>
                <p class="small muted">Alamat saat ini: <strong>/u/{{ invitation.slug }}</strong></p>
                <form class="resource-form" @submit.prevent="submitSlug">
                    <label class="form-field">
                        <span class="tiny-label">ALAMAT UNDANGAN</span>
                        <div class="invitation-slug-field">
                            <span>/u/</span>
                            <input v-model="slugForm.slug" type="text" maxlength="40" autocomplete="off" spellcheck="false">
                        </div>
                        <small v-if="slugForm.errors.slug" class="error">{{ slugForm.errors.slug }}</small>
                    </label>
                    <label v-if="alreadyShared" class="checkbox-field">
                        <input v-model="slugForm.confirm" type="checkbox" @change="slugForm.clearErrors('slug')">
                        <span>Saya mengerti tautan lama akan mati dan tidak bisa dibuka lagi.</span>
                    </label>
                    <p class="invitation-hint">Gunakan huruf kecil, angka, dan tanda hubung. Perubahan alamat sebaiknya dilakukan sebelum link disebar.</p>
                    <button class="button button-primary button-small" type="submit" :disabled="slugForm.processing">
                        {{ slugForm.processing ? 'Menyimpan...' : 'Simpan alamat' }}
                    </button>
                </form>
            </section>

            <section class="card invitation-settings-card">
                <h2 class="section-title">Ganti template</h2>
                <p class="small muted">Isi undangan tetap. Tampilan mengikuti template baru setelah diterbitkan ulang.</p>
                <form class="resource-form" @submit.prevent="submitTemplate">
                    <label class="form-field">
                        <span class="tiny-label">TEMPLATE</span>
                        <select v-model="templateForm.template_slug" class="filter-select">
                            <option v-for="template in templates" :key="template.slug" :value="template.slug">{{ template.name }}</option>
                        </select>
                        <small v-if="templateForm.errors.template_slug" class="error">{{ templateForm.errors.template_slug }}</small>
                    </label>
                    <button class="button button-primary button-small" type="submit" :disabled="templateForm.processing">
                        {{ templateForm.processing ? 'Mengganti...' : 'Ganti template' }}
                    </button>
                </form>
            </section>
        </div>

        <p class="small muted invitation-plan-note">{{ planLabel }}. Pembayaran dan template premium akan tersedia pada fase berikutnya.</p>
    </div>
</template>
