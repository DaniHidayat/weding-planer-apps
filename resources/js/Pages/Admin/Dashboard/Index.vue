<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type Counts = {
    users: number;
    customers: number;
    cities: number;
    vendor_categories: number;
    vendors: number;
    gift_templates: number;
    budget_scenarios: number;
};

type GrowthPoint = {
    label: string;
    customers: number;
    weddings: number;
    customer_height: number;
    wedding_height: number;
};

type UpcomingMonth = {
    label: string;
    count: number;
    width: number;
};

type TopCity = {
    name: string;
    wedding_count: number;
    width: number;
};

type DailyVisitor = {
    date: string;
    label: string;
    count: number;
    height: number;
};

type TrafficSource = {
    source: string;
    count: number;
    percent: number;
    color: string;
};

type Analytics = {
    stats: {
        weddings: number;
        dated_weddings: number;
        upcoming_90_days: number;
        cities_in_use: number;
    };
    growth: GrowthPoint[];
    upcoming_months: UpcomingMonth[];
    top_cities: TopCity[];
    daily_visitors: DailyVisitor[];
    traffic_sources: TrafficSource[];
    traffic_total: number;
};

const props = defineProps<{
    counts: Counts;
    analytics: Analytics;
    sections: AdminSection[];
    urls: {
        dashboard: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
    };
    userName: string;
}>();

function sectionUrl(key: string): string {
    return props.sections.find((section) => section.key === key)?.url ?? props.urls.dashboard;
}

const trafficGradient = computed(() => {
    if (!props.analytics.traffic_total || !props.analytics.traffic_sources.length) {
        return 'conic-gradient(#e9e7e1 0% 100%)';
    }

    let cursor = 0;
    const stops = props.analytics.traffic_sources.map((source) => {
        const start = cursor;
        cursor += (source.count / props.analytics.traffic_total) * 100;

        return `${source.color} ${start}% ${cursor}%`;
    });

    return `conic-gradient(${stops.join(', ')})`;
});
</script>

<template>
    <Head title="Ringkasan — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="dashboard"
        page-title="Ringkasan"
    >
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Panel administrator</h1>
                <p class="page-subtitle">Kelola akun dan data referensi yang dipakai bersama oleh seluruh rencana.</p>
            </div>
        </div>

        <div class="admin-stat-grid">
            <a class="card card-pad admin-stat-card" :href="props.urls.users">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </div>
                    <small>Total akun</small>
                </div>
                <strong>{{ counts.users }}</strong><span>{{ counts.customers }} customer</span>
            </a>
            <Link class="card card-pad admin-stat-card" :href="sectionUrl('cities')">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                    </div>
                    <small>Kota venue</small>
                </div>
                <strong>{{ counts.cities }}</strong><span>Data kota tersedia</span>
            </Link>
            <Link class="card card-pad admin-stat-card" :href="sectionUrl('vendors')">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="14" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"></path></svg>
                    </div>
                    <small>Katalog vendor</small>
                </div>
                <strong>{{ counts.vendors }}</strong><span>{{ counts.vendor_categories }} kategori</span>
            </Link>
            <a class="card card-pad admin-stat-card" :href="sectionUrl('gift-templates')">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="11" rx="2"></rect><path d="M12 10v11M2 7h20v3H2zM12 7c-2.8 0-5-1-5-2.5S9 2 12 7Zm0 0c2.8 0 5-1 5-2.5S15 2 12 7Z"></path></svg>
                    </div>
                    <small>Template seserahan</small>
                </div>
                <strong>{{ counts.gift_templates }}</strong><span>Master item bersama</span>
            </a>
            <a class="card card-pad admin-stat-card" :href="sectionUrl('budget-scenarios')">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"></rect><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2"></path></svg>
                    </div>
                    <small>Skenario anggaran</small>
                </div>
                <strong>{{ counts.budget_scenarios }}</strong><span>Template alokasi budget</span>
            </a>
            <a class="card card-pad admin-stat-card" :href="props.urls.settings">
                <div class="admin-stat-heading">
                    <div class="admin-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.4.8l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.4-.8l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.6l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.4-.8l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.4.8l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.6Z"></path></svg>
                    </div>
                    <small>Pengaturan</small>
                </div>
                <strong>Tautan donasi</strong><span>Atur tujuan tombol donasi</span>
            </a>
        </div>

        <section class="admin-analytics" aria-labelledby="admin-analytics-title">
            <div class="admin-analytics-heading">
                <div>
                    <h2 class="section-title" id="admin-analytics-title">Analitik aplikasi</h2>
                    <p>Ringkasan pertumbuhan akun dan rencana pernikahan.</p>
                </div>
                <span class="admin-analytics-period">6 bulan terakhir</span>
            </div>
            <div class="admin-analytics-stats">
                <article class="card admin-analytics-stat"><small>Total rencana</small><strong>{{ analytics.stats.weddings }}</strong></article>
                <article class="card admin-analytics-stat"><small>Tanggal terisi</small><strong>{{ analytics.stats.dated_weddings }}</strong></article>
                <article class="card admin-analytics-stat"><small>Pernikahan dalam 90 hari</small><strong>{{ analytics.stats.upcoming_90_days }}</strong></article>
                <article class="card admin-analytics-stat"><small>Kota venue digunakan</small><strong>{{ analytics.stats.cities_in_use }}</strong></article>
            </div>
            <div class="admin-analytics-grid">
                <section class="card admin-analytics-panel">
                    <div class="admin-analytics-panel-heading">
                        <div><h3>Pertumbuhan akun &amp; rencana</h3><p>Customer baru dan rencana yang dibuat per bulan.</p></div>
                    </div>
                    <div class="admin-chart-legend" aria-hidden="true">
                        <span><i class="customer-legend"></i>Akun customer</span>
                        <span><i class="wedding-legend"></i>Rencana</span>
                    </div>
                    <div class="admin-monthly-chart" role="list">
                        <div
                            v-for="month in analytics.growth"
                            :key="month.label"
                            class="admin-month-column"
                            role="listitem"
                            :aria-label="`${month.label}: ${month.customers} akun baru, ${month.weddings} rencana baru`"
                        >
                            <div class="admin-month-bars" aria-hidden="true">
                                <span class="admin-month-bar customers" :style="{ height: `${month.customer_height}%` }"></span>
                                <span class="admin-month-bar weddings" :style="{ height: `${month.wedding_height}%` }"></span>
                            </div>
                            <strong>{{ month.label }}</strong>
                            <small>{{ month.customers }} / {{ month.weddings }}</small>
                        </div>
                    </div>
                    <p class="admin-chart-footnote">Angka di bawah tiap bulan: akun baru / rencana dibuat.</p>
                </section>
                <section class="card admin-analytics-panel">
                    <div class="admin-analytics-panel-heading">
                        <div><h3>Jadwal pernikahan</h3><p>Tanggal pernikahan enam bulan ke depan.</p></div>
                    </div>
                    <div class="admin-analytics-list" role="list">
                        <div
                            v-for="month in analytics.upcoming_months"
                            :key="month.label"
                            class="admin-analytics-row"
                            role="listitem"
                            :aria-label="`${month.label}: ${month.count} pernikahan`"
                        >
                            <div class="admin-analytics-row-heading"><span>{{ month.label }}</span><strong>{{ month.count }}</strong></div>
                            <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${month.width}%` }"></span></div>
                        </div>
                    </div>
                </section>
                <section class="card admin-analytics-panel admin-analytics-panel-wide">
                    <div class="admin-analytics-panel-heading">
                        <div><h3>Kota venue populer</h3><p>Lima kota dengan rencana pernikahan terbanyak.</p></div>
                    </div>
                    <template v-if="analytics.top_cities.length">
                        <div
                            v-for="city in analytics.top_cities"
                            :key="city.name"
                            class="admin-analytics-row admin-city-row"
                            :aria-label="`${city.name}: ${city.wedding_count} rencana`"
                        >
                            <div class="admin-analytics-row-heading"><span>{{ city.name }}</span><strong>{{ city.wedding_count }}</strong></div>
                            <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${city.width}%` }"></span></div>
                        </div>
                    </template>
                    <p v-else class="admin-analytics-empty">Belum ada rencana dengan kota venue yang dipilih.</p>
                </section>
                <section class="card admin-analytics-panel admin-analytics-panel-wide">
                    <div class="admin-analytics-panel-heading">
                        <div><h3>Visitor unik harian</h3><p>Browser unik yang mengunjungi halaman utama dalam 30 hari terakhir.</p></div>
                    </div>
                    <div class="admin-daily-visitors-chart" role="list" aria-label="Visitor unik per hari">
                        <div
                            v-for="day in analytics.daily_visitors"
                            :key="day.date"
                            class="admin-daily-visitors-column"
                            role="listitem"
                            :aria-label="`${day.date}: ${day.count} visitor unik`"
                            :title="`${day.date}: ${day.count} visitor unik`"
                        >
                            <strong>{{ day.count }}</strong>
                            <div class="admin-daily-visitors-track" aria-hidden="true">
                                <span :style="{ height: `${day.height}%` }"></span>
                            </div>
                            <small>{{ day.label }}</small>
                        </div>
                    </div>
                </section>
                <section class="card admin-analytics-panel admin-analytics-panel-wide">
                    <div class="admin-analytics-panel-heading">
                        <div><h3>Sumber trafik</h3><p>Asal kunjungan unik dalam 30 hari terakhir.</p></div>
                    </div>
                    <div v-if="analytics.traffic_sources.length" class="admin-traffic">
                        <div
                            class="admin-traffic-donut"
                            :style="{ background: trafficGradient }"
                            role="img"
                            :aria-label="`Total ${analytics.traffic_total} visitor unik dari ${analytics.traffic_sources.length} sumber trafik`"
                        >
                            <div class="admin-traffic-donut-center">
                                <strong>{{ analytics.traffic_total }}</strong>
                                <small>visitor unik</small>
                            </div>
                        </div>
                        <ul class="admin-traffic-legend">
                            <li v-for="source in analytics.traffic_sources" :key="source.source">
                                <span class="admin-traffic-dot" :style="{ background: source.color }" aria-hidden="true"></span>
                                <span class="admin-traffic-name" :title="source.source">{{ source.source }}</span>
                                <strong>{{ source.count }}</strong>
                                <small>{{ source.percent }}%</small>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="admin-analytics-empty">Belum ada data kunjungan.</p>
                </section>
            </div>
        </section>

        <div v-if="counts.cities === 0" class="card card-pad admin-notice">
            <strong>Langkah awal diperlukan</strong>
            <p>Tambahkan kota venue terlebih dahulu agar customer dapat membuat rencana pernikahan.</p>
            <Link class="button button-primary" :href="sectionUrl('cities')">Tambah kota venue</Link>
        </div>
    </AdminLayout>
</template>
