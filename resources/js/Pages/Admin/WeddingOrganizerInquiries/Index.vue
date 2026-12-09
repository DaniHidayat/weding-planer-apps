<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type Inquiry = {
    id: string;
    name: string;
    brandName: string;
    email: string;
    whatsapp: string;
    clientsPerMonth: number | null;
    submittedAt: string;
    consentedAt: string;
};

const props = defineProps<{
    sections: AdminSection[];
    inquiries: Inquiry[];
    pagination: {
        currentPage: number;
        lastPage: number;
        from: number | null;
        to: number | null;
        total: number;
        previousUrl: string | null;
        nextUrl: string | null;
    };
    filters: {
        q: string;
    };
    urls: {
        dashboard: string;
        weddingOrganizerInquiries: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
}>();

const searchQuery = ref(props.filters.q);

function submitSearch(): void {
    router.get(props.urls.weddingOrganizerInquiries, {
        q: searchQuery.value.trim() || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <Head title="Prospek Wedding Organizer — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="organizer-inquiries"
        page-title="Prospek Wedding Organizer"
    >
        <header class="page-heading">
            <div>
                <div class="eyebrow">FORM MINAT WO</div>
                <h1>Prospek Wedding Organizer</h1>
                <p class="page-subtitle">Daftar permintaan demo yang masuk dari landing page, termasuk informasi persetujuan penggunaan data.</p>
            </div>
        </header>

        <div class="toolbar">
            <form class="flex flex-wrap items-center gap-3" @submit.prevent="submitSearch">
                <label class="data-table-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.5 4.5"></path>
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari nama, WO, email, WhatsApp"
                        autocomplete="off"
                        aria-label="Cari prospek Wedding Organizer"
                    >
                </label>
                <button class="button button-primary button-small" type="submit">Cari</button>
                <Link v-if="filters.q" class="button button-quiet button-small" :href="urls.weddingOrganizerInquiries">Reset</Link>
            </form>
            <span class="small muted">
                {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} dari {{ pagination.total }} prospek
            </span>
        </div>

        <div class="card data-list">
            <div class="table-wrap">
                <table class="responsive-table">
                    <thead>
                        <tr>
                            <th>Nama / WO</th>
                            <th>Kontak</th>
                            <th>Klien per bulan</th>
                            <th>Permintaan masuk</th>
                            <th>Persetujuan data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="inquiry in inquiries" :key="inquiry.id">
                            <td data-label="Nama / WO">
                                <strong>{{ inquiry.name }}</strong>
                                <small class="block muted">{{ inquiry.brandName }}</small>
                            </td>
                            <td data-label="Kontak">
                                <span class="block">{{ inquiry.email }}</span>
                                <small class="muted">{{ inquiry.whatsapp }}</small>
                            </td>
                            <td data-label="Klien per bulan">{{ inquiry.clientsPerMonth ?? '—' }}</td>
                            <td data-label="Permintaan masuk">{{ inquiry.submittedAt }}</td>
                            <td data-label="Persetujuan data">{{ inquiry.consentedAt }}</td>
                        </tr>
                        <tr v-if="inquiries.length === 0">
                            <td colspan="5" class="table-empty-cell">
                                <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                    <strong>{{ filters.q ? 'Prospek tidak ditemukan' : 'Belum ada prospek WO' }}</strong>
                                    <p>{{ filters.q ? 'Coba kata kunci pencarian lain.' : 'Permintaan demo dari landing page akan muncul di sini.' }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <nav v-if="pagination.lastPage > 1" class="flex items-center justify-between gap-4 py-4" aria-label="Navigasi halaman prospek">
            <Link
                v-if="pagination.previousUrl"
                class="button button-quiet button-small"
                :href="pagination.previousUrl"
                preserve-scroll
            >Sebelumnya</Link>
            <span class="small muted">Halaman {{ pagination.currentPage }} dari {{ pagination.lastPage }}</span>
            <Link
                v-if="pagination.nextUrl"
                class="button button-quiet button-small"
                :href="pagination.nextUrl"
                preserve-scroll
            >Berikutnya</Link>
        </nav>
    </AdminLayout>
</template>
