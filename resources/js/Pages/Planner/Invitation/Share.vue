<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import GuestsTabs from '../../../Components/GuestsTabs.vue';

type ShareGuest = {
    id: string;
    name: string;
    phone: string | null;
    normalized_phone: string | null;
    category_label: string;
    side_label: string;
    pax: number;
    personal_url: string | null;
    wa_url: string | null;
    sent_at: string | null;
    sent: boolean;
};

const props = defineProps<{
    invitation: {
        id: string;
        slug: string;
        status: string;
        status_label: string;
        template: string | null;
        public_url: string;
    };
    guests: {
        data: ShareGuest[];
        current_page: number;
        last_page: number;
        total: number;
        per_page: number;
    };
    summary: {
        total: number;
        sent: number;
        unsent: number;
        with_phone: number;
    };
    filters: {
        status: 'all' | 'sent' | 'unsent';
        q: string;
    };
    wedding: {
        bride_name: string;
        groom_name: string;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const searchQuery = ref(props.filters.q);
const statusFilter = ref(props.filters.status);
const copied = ref('');

function applyFilters(): void {
    router.get('/guests/invitation/share', {
        status: statusFilter.value === 'all' ? undefined : statusFilter.value,
        q: searchQuery.value.trim() || undefined,
    }, {
        preserveScroll: true,
        preserveState: true,
    });
}

function goToPage(page: number): void {
    if (page < 1 || page > props.guests.last_page) {
        return;
    }

    router.get('/guests/invitation/share', {
        status: props.filters.status === 'all' ? undefined : props.filters.status,
        q: props.filters.q || undefined,
        page,
    }, {
        preserveScroll: true,
    });
}

async function copy(value: string | null, key: string): Promise<void> {
    if (!value) {
        return;
    }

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

function markSent(guest: ShareGuest): void {
    if (guest.sent) {
        return;
    }

    router.post(`/guests/${guest.id}/invitation/mark-sent`, {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Bagikan Undangan - Bismillah Nikah" />

    <AppLayout active-page="guests" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">UNDANGAN DIGITAL</div>
                <h1>Bagikan ke tamu</h1>
                <p class="page-subtitle">Kirim tautan personal lewat WhatsApp dan tandai tamu yang sudah dikirimi.</p>
            </div>
            <div class="page-actions">
                <Link href="/guests/invitation" class="button button-quiet">Kembali ke dashboard</Link>
                <a :href="invitation.public_url" class="button button-quiet" target="_blank" rel="noopener noreferrer">Buka undangan</a>
            </div>
        </div>

        <GuestsTabs active="invitation" :invitation-status="invitation.status" />

        <div class="invitation-share-summary card">
            <div>
                <span class="tiny-label">TAUTAN UNDANGAN UMUM</span>
                <code>{{ invitation.public_url }}</code>
            </div>
            <button class="button button-quiet button-small" type="button" @click="copy(invitation.public_url, 'public')">
                {{ copied === 'public' ? 'Tersalin' : 'Salin tautan umum' }}
            </button>
        </div>

        <div class="invitation-stat-grid invitation-share-stats">
            <div class="invitation-stat">
                <span class="tiny-label">TOTAL TAMU</span>
                <strong>{{ summary.total }}</strong>
                <small>di daftar tamu</small>
            </div>
            <div class="invitation-stat">
                <span class="tiny-label">SUDAH DIKIRIM</span>
                <strong>{{ summary.sent }}</strong>
                <small>ditandai terkirim</small>
            </div>
            <div class="invitation-stat">
                <span class="tiny-label">BELUM DIKIRIM</span>
                <strong>{{ summary.unsent }}</strong>
                <small>menunggu dibagikan</small>
            </div>
            <div class="invitation-stat">
                <span class="tiny-label">PUNYA NOMOR HP</span>
                <strong>{{ summary.with_phone }}</strong>
                <small>siap kirim WhatsApp</small>
            </div>
        </div>

        <div class="toolbar invitation-share-toolbar">
            <form class="toolbar-left guest-search-form" @submit.prevent="applyFilters">
                <label class="form-field">
                    <span class="tiny-label">CARI TAMU</span>
                    <input v-model="searchQuery" type="search" maxlength="100" placeholder="Nama atau nomor HP">
                </label>
                <label class="form-field">
                    <span class="tiny-label">STATUS KIRIM</span>
                    <select v-model="statusFilter" class="filter-select" @change="applyFilters">
                        <option value="all">Semua tamu</option>
                        <option value="unsent">Belum dikirim</option>
                        <option value="sent">Sudah dikirim</option>
                    </select>
                </label>
                <button class="button button-quiet button-small" type="submit">Cari</button>
            </form>
            <div class="toolbar-right">
                <span class="small muted">{{ guests.total }} tamu</span>
            </div>
        </div>

        <div class="card invitation-share-list">
            <div v-if="guests.data.length" class="invitation-share-rows">
                <article v-for="guest in guests.data" :key="guest.id" class="invitation-share-row">
                    <div class="invitation-share-person">
                        <div class="invitation-share-name">
                            <strong>{{ guest.name }}</strong>
                            <span v-if="guest.sent" class="status-badge done">Terkirim</span>
                            <span v-else class="status-badge todo">Belum dikirim</span>
                        </div>
                        <p class="small muted">
                            {{ guest.side_label }} · {{ guest.category_label }} · {{ guest.pax }} orang
                            <span v-if="guest.phone"> · {{ guest.phone }}</span>
                        </p>
                        <div class="invitation-personal-link">
                            <input
                                :value="guest.personal_url ?? 'Tautan personal belum tersedia'"
                                type="text"
                                readonly
                                :aria-label="`Tautan personal ${guest.name}`"
                            >
                            <button
                                class="button button-quiet button-small"
                                type="button"
                                :disabled="!guest.personal_url"
                                @click="copy(guest.personal_url, guest.id)"
                            >{{ copied === guest.id ? 'Tersalin' : 'Salin' }}</button>
                        </div>
                    </div>
                    <div class="invitation-share-actions">
                        <a
                            v-if="guest.wa_url"
                            class="button button-primary button-small"
                            :href="guest.wa_url"
                            target="_blank"
                            rel="noopener noreferrer"
                        >Kirim via WhatsApp</a>
                        <span v-else class="small muted">Nomor HP belum valid</span>
                        <button
                            v-if="!guest.sent"
                            class="button button-quiet button-small"
                            type="button"
                            @click="markSent(guest)"
                        >Tandai terkirim</button>
                        <span v-else class="small muted">Ditandai {{ guest.sent_at ? new Date(guest.sent_at).toLocaleDateString('id-ID') : '' }}</span>
                    </div>
                </article>
            </div>
            <div v-else class="empty-state invitation-empty">
                <span class="table-empty-state-icon" aria-hidden="true">✉</span>
                <strong>Tidak ada tamu</strong>
                <p>{{ filters.q || filters.status !== 'all' ? 'Coba ubah pencarian atau filter status.' : 'Tambahkan tamu di tab Daftar Tamu terlebih dahulu.' }}</p>
            </div>
        </div>

        <div v-if="guests.last_page > 1" class="invitation-pagination">
            <button class="button button-quiet button-small" type="button" :disabled="guests.current_page <= 1" @click="goToPage(guests.current_page - 1)">Sebelumnya</button>
            <span class="small muted">Halaman {{ guests.current_page }} dari {{ guests.last_page }}</span>
            <button class="button button-quiet button-small" type="button" :disabled="guests.current_page >= guests.last_page" @click="goToPage(guests.current_page + 1)">Berikutnya</button>
        </div>
    </AppLayout>
</template>
