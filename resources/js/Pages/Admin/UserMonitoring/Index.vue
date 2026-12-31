<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type ActiveUser = {
    id: string;
    name: string;
    email: string;
    status: 'online' | 'recent';
    status_label: string;
    last_seen_label: string;
    last_seen_relative: string;
    last_ip: string;
    device_label: string;
    today_hits: number;
};

type HourlyActivity = {
    hour: number;
    label: string;
    active_users: number;
    hits: number;
};

type FrequentUser = {
    rank: number;
    id: string;
    name: string;
    email: string;
    active_days: number;
    total_hits: number;
    average_hits: number;
    last_seen_label: string;
    last_seen_relative: string;
};

const props = defineProps<{
    sections: AdminSection[];
    summary: {
        active_now: number;
        online: number;
        active_today: number;
        active_7_days: number;
        total_customers: number;
    };
    activeUsers: ActiveUser[];
    hourlyActivity: HourlyActivity[];
    frequentUsers: FrequentUser[];
    period: '7d' | '30d' | '90d' | 'all';
    periodLabel: string;
    reportDate: {
        date: string;
        label: string;
        short_label: string;
        is_today: boolean;
        max_date: string;
    };
    filters: {
        q: string;
        period: '7d' | '30d' | '90d' | 'all';
        date: string;
    };
    pagination: {
        currentPage: number;
        lastPage: number;
        from: number | null;
        to: number | null;
        total: number;
        previousUrl: string | null;
        nextUrl: string | null;
    };
    urls: {
        dashboard: string;
        monitoring?: string;
        userMonitoring?: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
}>();

const searchQuery = ref(props.filters.q);
const periodFilter = ref(props.filters.period);
const reportDate = ref(props.reportDate.date);

watch(
    () => [props.filters.q, props.filters.period, props.filters.date] as const,
    ([q, period, date]) => {
        searchQuery.value = q;
        periodFilter.value = period;
        reportDate.value = date;
    },
);

const hourlyMax = computed(() => Math.max(1, ...props.hourlyActivity.map((point) => point.active_users)));
const hourlyPeak = computed<HourlyActivity | null>(() => {
    let peak: HourlyActivity | null = null;

    for (const point of props.hourlyActivity) {
        if (point.active_users > 0 && (!peak || point.active_users > peak.active_users)) {
            peak = point;
        }
    }

    return peak;
});
const hourlyHasData = computed(() => props.hourlyActivity.some((point) => point.active_users > 0 || point.hits > 0));

function hourlyPercent(value: number): number {
    if (value <= 0) {
        return 0;
    }

    return Math.max(4, Math.round((value / hourlyMax.value) * 100));
}

const periodOptions: Array<{ value: '7d' | '30d' | '90d' | 'all'; label: string }> = [
    { value: '7d', label: '7 hari terakhir' },
    { value: '30d', label: '30 hari terakhir' },
    { value: '90d', label: '90 hari terakhir' },
    { value: 'all', label: 'Sepanjang waktu' },
];

function applyFilters(): void {
    router.get(props.urls.userMonitoring ?? '/admin/user-monitoring', {
        q: searchQuery.value.trim() || undefined,
        period: periodFilter.value === '30d' ? undefined : periodFilter.value,
        date: reportDate.value === props.reportDate.max_date ? undefined : reportDate.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function submitSearch(): void {
    applyFilters();
}

function changePeriod(): void {
    applyFilters();
}

function changeReportDate(): void {
    applyFilters();
}
</script>

<template>
    <Head title="Monitoring User — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="user-monitoring"
        page-title="Monitoring User"
    >
        <section class="dash-hero">
            <div class="dash-hero-copy">
                <p class="dash-eyebrow">AKTIVITAS PENGGUNA</p>
                <h1>User aktif &amp; paling aktif</h1>
                <p class="dash-subtitle">Pantau customer yang sedang online saat ini dan lihat laporan aktivitas harian berdasarkan tanggal yang dipilih.</p>
            </div>
        </section>

        <div class="dash-kpis">
            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon sage" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="3"></circle></svg>
                    </span>
                    <span class="dash-kpi-label">Aktif sekarang</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.active_now }}</strong>
                <p class="dash-kpi-meta">{{ props.summary.online }} online dalam 5 menit terakhir</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>
                    </span>
                    <span class="dash-kpi-label">{{ props.reportDate.is_today ? 'Aktif hari ini' : `Aktif ${props.reportDate.short_label}` }}</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.active_today }}</strong>
                <p class="dash-kpi-meta">
                    {{ props.reportDate.is_today ? 'Customer membuka planner hari ini' : `Customer membuka planner pada ${props.reportDate.label}` }}
                </p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 7-8"></path><path d="M14 7h6v6"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Aktif 7 hari</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.active_7_days }}</strong>
                <p class="dash-kpi-meta">
                    {{ props.reportDate.is_today ? 'Customer aktif seminggu terakhir' : `Customer aktif 7 hari s.d. ${props.reportDate.label}` }}
                </p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"></circle><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Total customer</span>
                </div>
                <strong class="dash-kpi-value">{{ props.summary.total_customers }}</strong>
                <p class="dash-kpi-meta">
                    {{ props.reportDate.is_today ? 'Akun customer terdaftar' : `Akun customer terdaftar s.d. ${props.reportDate.label}` }}
                </p>
            </article>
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
                        placeholder="Cari nama atau email user"
                        autocomplete="off"
                        aria-label="Cari user"
                    >
                </label>
                <label class="monitor-date-field">
                    <span>Tanggal laporan</span>
                    <input
                        v-model="reportDate"
                        class="monitor-date-input"
                        type="date"
                        :max="props.reportDate.max_date"
                        aria-label="Pilih tanggal laporan"
                        @change="changeReportDate"
                    >
                </label>
                <select
                    v-model="periodFilter"
                    class="monitor-status-select"
                    aria-label="Periode daftar user sering aktif"
                    @change="changePeriod"
                >
                    <option v-for="option in periodOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
                <button class="button button-primary button-small" type="submit">Cari</button>
                <Link
                    v-if="props.filters.q || props.filters.period !== '30d' || !props.reportDate.is_today"
                    class="button button-quiet button-small"
                    :href="props.urls.userMonitoring ?? '/admin/user-monitoring'"
                >Reset</Link>
            </form>
        </div>

        <section class="dash-section" aria-labelledby="hourly-activity-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="hourly-activity-title">Grafik user aktif per jam</h2>
                    <p>
                        {{ props.reportDate.is_today ? 'Jumlah customer unik yang aktif setiap jam hari ini' : `Jumlah customer unik yang aktif setiap jam pada ${props.reportDate.label}` }}
                        ({{ props.reportDate.label }}).
                    </p>
                </div>
                <span v-if="hourlyPeak" class="dash-pill">
                    Puncak {{ hourlyPeak.label }} · {{ hourlyPeak.active_users }} user
                </span>
            </div>

            <div class="card hourly-chart-card">
                <template v-if="hourlyHasData">
                    <div class="hourly-chart-scroll">
                        <div
                            class="hourly-chart"
                            role="img"
                            :aria-label="`Grafik user aktif per jam tanggal ${props.reportDate.label}`"
                        >
                            <div
                                v-for="point in props.hourlyActivity"
                                :key="point.hour"
                                class="hourly-column"
                                :class="{ 'is-peak': hourlyPeak?.hour === point.hour }"
                                :title="`${point.label} · ${point.active_users} user aktif · ${point.hits} aktivitas`"
                            >
                                <span class="hourly-value">{{ point.active_users || '' }}</span>
                                <div class="hourly-track">
                                    <span class="hourly-bar" :style="{ height: `${hourlyPercent(point.active_users)}%` }"></span>
                                </div>
                                <span class="hourly-label">{{ String(point.hour).padStart(2, '0') }}:00</span>
                            </div>
                        </div>
                    </div>
                    <p class="hourly-chart-note">
                        Tinggi batang menunjukkan jumlah customer unik yang aktif pada jam tersebut. Arahkan kursor ke batang untuk melihat jumlah aktivitas.
                    </p>
                </template>
                <div v-else class="hourly-empty" role="status">
                    <strong>Belum ada aktivitas per jam</strong>
                    <p>Pencatatan aktivitas per jam mulai berjalan setelah fitur grafik ini aktif. Data aktivitas harian tetap tersedia di bawah.</p>
                </div>
            </div>
        </section>

        <section class="dash-section" aria-labelledby="active-users-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="active-users-title">
                        {{ props.reportDate.is_today ? 'User yang sedang aktif' : `User yang aktif pada ${props.reportDate.label}` }}
                    </h2>
                    <p v-if="props.reportDate.is_today">Customer yang tercatat aktif dalam 15 menit terakhir ({{ props.activeUsers.length }} user).</p>
                    <p v-else>Customer yang tercatat aktif pada {{ props.reportDate.label }} ({{ props.activeUsers.length }} user).</p>
                </div>
                <span v-if="!props.reportDate.is_today" class="dash-pill">Laporan {{ props.reportDate.short_label }}</span>
            </div>

            <div class="card data-list">
                <div class="table-wrap">
                    <table class="responsive-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Status</th>
                                <th>Perangkat</th>
                                <th>IP</th>
                                <th>Terakhir aktif</th>
                                <th>{{ props.reportDate.is_today ? 'Aktivitas hari ini' : 'Aktivitas tanggal ini' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in props.activeUsers" :key="user.id">
                                <td data-label="User">
                                    <strong>{{ user.name }}</strong>
                                    <small class="block muted">{{ user.email }}</small>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge" :class="user.status">{{ user.status_label }}</span>
                                </td>
                                <td data-label="Perangkat">{{ user.device_label || 'Tidak diketahui' }}</td>
                                <td data-label="IP">{{ user.last_ip }}</td>
                                <td data-label="Terakhir aktif">
                                    <span class="block">{{ user.last_seen_label }}</span>
                                    <small class="muted">{{ user.last_seen_relative }}</small>
                                </td>
                                <td :data-label="props.reportDate.is_today ? 'Aktivitas hari ini' : 'Aktivitas tanggal ini'">{{ user.today_hits }}x</td>
                            </tr>
                            <tr v-if="props.activeUsers.length === 0">
                                <td colspan="6" class="table-empty-cell">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <strong>{{ props.filters.q ? 'User tidak ditemukan' : 'Tidak ada user aktif' }}</strong>
                                        <p v-if="props.filters.q">Coba kata kunci pencarian lain.</p>
                                        <p v-else-if="props.reportDate.is_today">Customer yang sedang membuka planner akan muncul di sini.</p>
                                        <p v-else>Belum ada customer yang membuka planner pada {{ props.reportDate.label }}.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="dash-section" aria-labelledby="frequent-users-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="frequent-users-title">User yang sering aktif</h2>
                    <p>Peringkat customer berdasarkan jumlah aktivitas pada {{ props.periodLabel.toLowerCase() }}.</p>
                </div>
                <span class="small muted">
                    {{ props.pagination.from ?? 0 }}–{{ props.pagination.to ?? 0 }} dari {{ props.pagination.total }} user
                </span>
            </div>

            <div class="card data-list">
                <div class="table-wrap">
                    <table class="responsive-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Hari aktif</th>
                                <th>Total aktivitas</th>
                                <th>Rata-rata / hari aktif</th>
                                <th>Terakhir aktif</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in props.frequentUsers" :key="user.id">
                                <td data-label="Peringkat"><strong>{{ user.rank }}</strong></td>
                                <td data-label="User">
                                    <strong>{{ user.name }}</strong>
                                    <small class="block muted">{{ user.email }}</small>
                                </td>
                                <td data-label="Hari aktif">{{ user.active_days }} hari</td>
                                <td data-label="Total aktivitas"><strong>{{ user.total_hits }}x</strong></td>
                                <td data-label="Rata-rata / hari aktif">{{ user.average_hits }}x</td>
                                <td data-label="Terakhir aktif">
                                    <span class="block">{{ user.last_seen_label }}</span>
                                    <small class="muted">{{ user.last_seen_relative }}</small>
                                </td>
                            </tr>
                            <tr v-if="props.frequentUsers.length === 0">
                                <td colspan="6" class="table-empty-cell">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <strong>{{ props.filters.q ? 'User tidak ditemukan' : 'Belum ada aktivitas' }}</strong>
                                        <p>{{ props.filters.q ? 'Coba kata kunci pencarian lain.' : 'Aktivitas customer akan tercatat otomatis saat mereka menggunakan planner.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <nav v-if="props.pagination.lastPage > 1" class="flex items-center justify-between gap-4 py-4" aria-label="Navigasi halaman user sering aktif">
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
