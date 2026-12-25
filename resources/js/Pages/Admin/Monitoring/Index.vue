<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type StepState = 'done' | 'progress' | 'empty';

type CoupleStep = {
    key: string;
    label: string;
    percent: number;
    state: StepState;
    detail: string;
};

type Couple = {
    id: string;
    couple_name: string;
    owner_name: string;
    owner_email: string;
    wedding_date_label: string;
    created_at_label: string;
    overall_progress: number;
    state: StepState;
    completed_steps: number;
    total_steps: number;
    steps: CoupleStep[];
};

type StepSummary = {
    key: string;
    label: string;
    average_progress: number;
    done_count: number;
    total: number;
};

const props = defineProps<{
    sections: AdminSection[];
    summary: {
        total_couples: number;
        average_progress: number;
        done_count: number;
        empty_count: number;
    };
    stepSummary: StepSummary[];
    couples: Couple[];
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
        status: 'all' | 'active' | 'done' | 'empty';
    };
    urls: {
        dashboard: string;
        monitoring?: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
}>();

const searchQuery = ref(props.filters.q);
const statusFilter = ref(props.filters.status);

const statusOptions: Array<{ value: 'all' | 'active' | 'done' | 'empty'; label: string }> = [
    { value: 'all', label: 'Semua' },
    { value: 'active', label: 'Sedang berjalan' },
    { value: 'done', label: 'Lengkap' },
    { value: 'empty', label: 'Belum mulai' },
];

function applyFilters(overrides: { page?: number } = {}): void {
    router.get(props.urls.monitoring ?? '/admin/monitoring', {
        q: searchQuery.value.trim() || undefined,
        status: statusFilter.value === 'all' ? undefined : statusFilter.value,
        page: overrides.page && overrides.page > 1 ? overrides.page : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function submitSearch(): void {
    applyFilters();
}

function changeStatus(): void {
    applyFilters();
}

function stateLabel(state: StepState): string {
    return state === 'done' ? 'Selesai' : (state === 'progress' ? 'Berjalan' : 'Belum mulai');
}
</script>

<template>
    <Head title="Monitoring Pasangan — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="monitoring"
        page-title="Monitoring Pasangan"
    >
        <section class="dash-hero">
            <div class="dash-hero-copy">
                <p class="dash-eyebrow">MONITORING PERSIAPAN</p>
                <h1>Progres tiap pasangan</h1>
                <p class="dash-subtitle">Pantau sampai tahap mana setiap pasangan menyelesaikan persiapan pernikahannya: timeline, anggaran, tabungan, seserahan, administrasi, vendor, tamu, rundown, dan playlist.</p>
            </div>
        </section>

        <div class="dash-kpis">
            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon sage" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-11a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 6.5-7 11-7 11Z"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Total pasangan</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.total_couples }}</strong>
                <p class="dash-kpi-meta">Rencana pernikahan terdaftar</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 7-8"></path><path d="M14 7h6v6"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Rata-rata progres</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.average_progress }}%</strong>
                <p class="dash-kpi-meta">Dari 9 tahap persiapan</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Sudah lengkap</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.done_count }}</strong>
                <p class="dash-kpi-meta">Semua tahap mencapai 100%</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Belum mulai</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.empty_count }}</strong>
                <p class="dash-kpi-meta">Belum mengisi tahap apa pun</p>
            </article>
        </div>

        <section class="dash-section" aria-labelledby="monitoring-step-summary-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="monitoring-step-summary-title">Progres per tahap</h2>
                    <p>Rata-rata penyelesaian dan jumlah pasangan yang sudah menuntaskan tiap tahap.</p>
                </div>
            </div>
            <div class="monitor-step-summary-grid">
                <article v-for="step in props.stepSummary" :key="step.key" class="card monitor-step-summary">
                    <div class="monitor-step-summary-head">
                        <strong>{{ step.label }}</strong>
                        <span>{{ step.average_progress }}%</span>
                    </div>
                    <div class="progress-track">
                        <div
                            class="progress-fill"
                            :class="{ gold: step.average_progress > 0 && step.average_progress < 100, rose: step.average_progress === 0 }"
                            :style="{ width: `${step.average_progress}%` }"
                        ></div>
                    </div>
                    <small>{{ step.done_count }}/{{ step.total }} pasangan lengkap</small>
                </article>
            </div>
        </section>

        <section class="dash-section" aria-labelledby="monitoring-couples-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="monitoring-couples-title">Daftar pasangan</h2>
                    <p>Klik filter untuk fokus ke pasangan yang sedang berjalan atau belum mulai.</p>
                </div>
            </div>

            <div class="toolbar monitor-toolbar">
                <form class="monitor-filter-form" @submit.prevent="submitSearch">
                    <label class="data-table-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="10.8" cy="10.8" r="6.8"></circle>
                            <path d="m16 16 4.5 4.5"></path>
                        </svg>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nama pasangan atau akun"
                            autocomplete="off"
                            aria-label="Cari pasangan"
                        >
                    </label>
                    <select
                        v-model="statusFilter"
                        class="monitor-status-select"
                        aria-label="Filter status progres"
                        @change="changeStatus"
                    >
                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <button class="button button-primary button-small" type="submit">Cari</button>
                    <Link v-if="props.filters.q || props.filters.status !== 'all'" class="button button-quiet button-small" :href="props.urls.monitoring ?? '/admin/monitoring'">Reset</Link>
                </form>
                <span class="small muted">
                    {{ props.pagination.from ?? 0 }}–{{ props.pagination.to ?? 0 }} dari {{ props.pagination.total }} pasangan
                </span>
            </div>

            <div v-if="props.couples.length" class="monitor-couple-list">
                <article v-for="couple in props.couples" :key="couple.id" class="card monitor-couple" :class="`is-${couple.state}`">
                    <header class="monitor-couple-head">
                        <div class="monitor-couple-meta">
                            <h3>{{ couple.couple_name }}</h3>
                            <p>{{ couple.owner_name }} · {{ couple.owner_email }}</p>
                            <p class="monitor-couple-date">
                                Hari-H: <strong>{{ couple.wedding_date_label }}</strong>
                                <span aria-hidden="true">·</span>
                                Dibuat {{ couple.created_at_label }}
                            </p>
                        </div>
                        <div class="monitor-couple-progress">
                            <div class="monitor-couple-progress-head">
                                <span class="status-badge" :class="couple.state">{{ stateLabel(couple.state) }}</span>
                                <strong>{{ couple.overall_progress }}%</strong>
                            </div>
                            <div class="progress-track">
                                <div
                                    class="progress-fill"
                                    :class="{ gold: couple.state === 'progress', rose: couple.state === 'empty' }"
                                    :style="{ width: `${couple.overall_progress}%` }"
                                ></div>
                            </div>
                            <small>{{ couple.completed_steps }}/{{ couple.total_steps }} tahap lengkap</small>
                        </div>
                    </header>

                    <div class="monitor-steps">
                        <div
                            v-for="step in couple.steps"
                            :key="step.key"
                            class="monitor-step"
                            :class="`is-${step.state}`"
                        >
                            <div class="monitor-step-head">
                                <span>{{ step.label }}</span>
                                <strong>{{ step.percent }}%</strong>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" :style="{ width: `${step.percent}%` }"></div>
                            </div>
                            <small>{{ step.detail }}</small>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="card card-pad">
                <div class="empty-state table-empty-state" role="status" aria-live="polite">
                    <strong>{{ props.filters.q || props.filters.status !== 'all' ? 'Pasangan tidak ditemukan' : 'Belum ada pasangan' }}</strong>
                    <p>{{ props.filters.q || props.filters.status !== 'all' ? 'Coba kata kunci atau filter lain.' : 'Pasangan yang membuat rencana pernikahan akan muncul di sini.' }}</p>
                </div>
            </div>

            <nav v-if="props.pagination.lastPage > 1" class="flex items-center justify-between gap-4 py-4" aria-label="Navigasi halaman monitoring">
                <Link
                    v-if="props.pagination.previousUrl"
                    class="button button-quiet button-small"
                    :href="props.pagination.previousUrl"
                    preserve-scroll
                >Sebelumnya</Link>
                <span class="small muted">Halaman {{ props.pagination.currentPage }} dari {{ props.pagination.lastPage }}</span>
                <Link
                    v-if="props.pagination.nextUrl"
                    class="button button-quiet button-small"
                    :href="props.pagination.nextUrl"
                    preserve-scroll
                >Berikutnya</Link>
            </nav>
        </section>
    </AdminLayout>
</template>
