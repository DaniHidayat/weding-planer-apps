<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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

type UserGrowthDay = {
    date: string;
    label: string;
    range_label: string;
    count: number;
    total_accounts: number;
    height: number;
};

type UserGrowth = {
    period: {
        start: string;
        end: string;
        label: string;
        days: number;
        default_start: string;
        default_end: string;
        max_end: string;
        is_default: boolean;
    };
    daily: UserGrowthDay[];
    summary: {
        new_accounts: number;
        total_accounts: number;
        average_per_day: number;
        peak_count: number;
        peak_label: string | null;
    };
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
    range_label: string;
    count: number;
    height: number;
};

type TrafficSource = {
    source: string;
    count: number;
    percent: number;
    color: string;
};

type DailyTrafficSource = {
    date: string;
    label: string;
    range_label: string;
    total: number;
    sources: TrafficSource[];
};

type TrafficPeriod = {
    key: 'daily' | 'weekly' | 'monthly';
    label: string;
    range_label: string;
    days: number;
    buckets: number;
};

type HourlyVisitor = {
    hour: number;
    label: string;
    count: number;
    unique: number;
    height: number;
};

type TrafficCountry = {
    country: string;
    count: number;
    percent: number;
    color: string;
    highlight?: boolean;
};

type DeviceSource = {
    key?: string;
    label: string;
    count: number;
    percent: number;
    color: string;
};

type DevicePeriodKey = 'today' | '7d' | '30d';
type CountryPeriodKey = DevicePeriodKey;

type DevicePeriod = {
    key: DevicePeriodKey;
    label: string;
    range_label: string;
    days: number;
};

type RegisterPosition = {
    label: string;
    count: number;
};

type RegisterEventDay = {
    date: string;
    label: string;
    count: number;
    height: number;
};

type Analytics = {
    stats: {
        weddings: number;
        dated_weddings: number;
        upcoming_90_days: number;
        cities_in_use: number;
    };
    growth: GrowthPoint[];
    user_growth: UserGrowth;
    upcoming_months: UpcomingMonth[];
    top_cities: TopCity[];
    daily_visitors: DailyVisitor[];
    traffic_sources: TrafficSource[];
    traffic_total: number;
    period: TrafficPeriod;
    daily_traffic_sources: DailyTrafficSource[];
    hourly_visitors: HourlyVisitor[];
    hourly_total: number;
    hourly_unique_total: number;
    traffic_countries: TrafficCountry[];
    country_total: number;
    country_period: DevicePeriod;
    device_period: DevicePeriod;
    device_types: DeviceSource[];
    device_total: number;
    device_operating_systems: DeviceSource[];
    device_browsers: DeviceSource[];
    device_brands: DeviceSource[];
    register_events: {
        clicks_today: number;
        clicks_30_days: number;
        unique_30_days: number;
        conversion: number;
        daily: RegisterEventDay[];
        positions: RegisterPosition[];
    };
    summary: {
        visitors_today: number;
        visitors_7_days: number;
        visitors_change: number | null;
        new_customers_month: number;
        new_weddings_month: number;
        top_traffic_source: string | null;
        top_traffic_percent: number;
        top_traffic_count: number;
        generated_at: string;
    };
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

const isPrinting = ref(false);

function exportDashboardPdf(): void {
    isPrinting.value = true;
    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            window.print();
            isPrinting.value = false;
        });
    });
}

onMounted(() => {
    document.body.classList.add('admin-dashboard-print-mode');
});

onBeforeUnmount(() => {
    document.body.classList.remove('admin-dashboard-print-mode');
});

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

const countryGradient = computed(() => {
    if (!props.analytics.country_total || !props.analytics.traffic_countries.length) {
        return 'conic-gradient(#e9e7e1 0% 100%)';
    }

    let cursor = 0;
    const stops = props.analytics.traffic_countries.map((country) => {
        const start = cursor;
        cursor += (country.count / props.analytics.country_total) * 100;

        return `${country.color} ${start}% ${cursor}%`;
    });

    return `conic-gradient(${stops.join(', ')})`;
});

const deviceGradient = computed(() => {
    if (!props.analytics.device_total || !props.analytics.device_types.length) {
        return 'conic-gradient(#e9e7e1 0% 100%)';
    }

    let cursor = 0;
    const stops = props.analytics.device_types.map((device) => {
        const start = cursor;
        cursor += (device.count / props.analytics.device_total) * 100;

        return `${device.color} ${start}% ${cursor}%`;
    });

    return `conic-gradient(${stops.join(', ')})`;
});

const formattedToday = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
}).format(new Date());

const generatedTime = computed(() => {
    const date = new Date(props.analytics.summary.generated_at);

    return Number.isNaN(date.getTime())
        ? '-'
        : new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(date);
});

const averageVisitors = computed(() => Math.round(props.analytics.traffic_total / Math.max(1, props.analytics.period.days)));

const trafficPeriodUnit = computed(() => ({
    daily: 'hari',
    weekly: 'minggu',
    monthly: 'bulan',
}[props.analytics.period.key]));

const trafficPeriodOptions: Array<{ key: TrafficPeriod['key']; label: string }> = [
    { key: 'daily', label: 'Harian' },
    { key: 'weekly', label: 'Mingguan' },
    { key: 'monthly', label: 'Bulanan' },
];

const devicePeriodOptions: Array<{ key: DevicePeriodKey; label: string }> = [
    { key: 'today', label: 'Hari ini' },
    { key: '7d', label: '7 hari' },
    { key: '30d', label: '30 hari' },
];

const countryPeriodOptions: Array<{ key: CountryPeriodKey; label: string }> = [
    { key: 'today', label: 'Hari ini' },
    { key: '7d', label: '7 hari' },
    { key: '30d', label: '30 hari' },
];

const growthStart = ref(props.analytics.user_growth.period.start);
const growthEnd = ref(props.analytics.user_growth.period.end);
const growthFilterError = ref('');

watch(
    () => [props.analytics.user_growth.period.start, props.analytics.user_growth.period.end] as const,
    ([start, end]) => {
        growthStart.value = start;
        growthEnd.value = end;
        growthFilterError.value = '';
    },
);

function dashboardQuery(overrides: Record<string, string> = {}): Record<string, string> {
    const query: Record<string, string> = {
        period: props.analytics.period.key,
        device_range: props.analytics.device_period.key,
        country_range: props.analytics.country_period.key,
    };

    if (!props.analytics.user_growth.period.is_default) {
        query.growth_start = props.analytics.user_growth.period.start;
        query.growth_end = props.analytics.user_growth.period.end;
    }

    return { ...query, ...overrides };
}

function reloadDashboard(query: Record<string, string>): void {
    router.get(props.urls.dashboard, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function applyUserGrowthFilter(): void {
    if (!growthStart.value || !growthEnd.value) {
        growthFilterError.value = 'Pilih tanggal mulai dan tanggal akhir.';
        return;
    }

    if (growthStart.value > growthEnd.value) {
        growthFilterError.value = 'Tanggal mulai tidak boleh setelah tanggal akhir.';
        return;
    }

    growthFilterError.value = '';
    reloadDashboard(dashboardQuery({
        growth_start: growthStart.value,
        growth_end: growthEnd.value,
    }));
}

function resetUserGrowthFilter(): void {
    growthFilterError.value = '';
    reloadDashboard(dashboardQuery());
}

function changeTrafficPeriod(period: TrafficPeriod['key']): void {
    if (period === props.analytics.period.key) {
        return;
    }

    reloadDashboard(dashboardQuery({ period }));
}

function changeDevicePeriod(deviceRange: DevicePeriodKey): void {
    if (deviceRange === props.analytics.device_period.key) {
        return;
    }

    reloadDashboard(dashboardQuery({ device_range: deviceRange }));
}

function changeCountryPeriod(countryRange: CountryPeriodKey): void {
    if (countryRange === props.analytics.country_period.key) {
        return;
    }

    reloadDashboard(dashboardQuery({ country_range: countryRange }));
}

const visitorsChangeTone = computed(() => {
    const change = props.analytics.summary.visitors_change;

    if (change === null || change === 0) {
        return 'flat';
    }

    return change > 0 ? 'up' : 'down';
});

const visitorsChangeLabel = computed(() => {
    const change = props.analytics.summary.visitors_change;

    if (change === null) {
        return '';
    }

    return `${change > 0 ? '+' : ''}${change}%`;
});

const maxRegisterPosition = computed(() => Math.max(
    1,
    ...props.analytics.register_events.positions.map((position) => position.count),
));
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
        <section class="dash-hero">
            <div class="dash-hero-copy">
                <p class="dash-eyebrow">RINGKASAN ADMIN</p>
                <h1>Selamat datang, {{ props.userName || 'Admin' }}</h1>
                <p class="dash-subtitle">Pantau trafik, pertumbuhan, dan data master Bismillah Wedding Planner dalam satu tampilan.</p>
                <div class="dash-hero-meta">
                    <span class="dash-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>
                        {{ formattedToday }}
                    </span>
                    <span class="dash-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"></path><path d="M21 3v6h-6"></path></svg>
                        Diperbarui {{ generatedTime }}
                    </span>
                </div>
            </div>
            <div class="dash-hero-actions">
                <Link class="button button-primary button-small" :href="sectionUrl('cities')">+ Tambah kota</Link>
                <a class="button button-quiet button-small" href="/" target="_blank" rel="noopener">Lihat situs <span aria-hidden="true">↗</span></a>
                <button class="button button-quiet button-small" type="button" :disabled="isPrinting" @click="exportDashboardPdf">
                    {{ isPrinting ? 'Menyiapkan PDF...' : 'Ekspor PDF' }}
                </button>
            </div>
        </section>

        <div class="dash-kpis">
            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon sage" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </span>
                    <span class="dash-kpi-label">Visitor hari ini</span>
                    <span v-if="analytics.summary.visitors_change !== null" class="dash-trend" :class="visitorsChangeTone">
                        {{ visitorsChangeLabel }}
                    </span>
                </div>
                <strong class="dash-kpi-value">{{ analytics.summary.visitors_today }}</strong>
                <p class="dash-kpi-meta">{{ analytics.summary.visitors_7_days }} visitor dalam 7 hari terakhir</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-11a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 6.5-7 11-7 11Z"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Rencana pernikahan</span>
                </div>
                <strong class="dash-kpi-value">{{ analytics.stats.weddings }}</strong>
                <p class="dash-kpi-meta">+{{ analytics.summary.new_weddings_month }} bulan ini · {{ analytics.stats.dated_weddings }} tanggal terisi</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"></circle><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Akun customer</span>
                </div>
                <strong class="dash-kpi-value">{{ counts.customers }}</strong>
                <p class="dash-kpi-meta">+{{ analytics.summary.new_customers_month }} akun baru bulan ini</p>
            </article>

            <article class="card dash-kpi">
                <div class="dash-kpi-head">
                    <span class="dash-kpi-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="14" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"></path></svg>
                    </span>
                    <span class="dash-kpi-label">Vendor katalog</span>
                </div>
                <strong class="dash-kpi-value">{{ counts.vendors }}</strong>
                <p class="dash-kpi-meta">{{ counts.vendor_categories }} kategori vendor</p>
            </article>
        </div>

        <section class="dash-section" aria-labelledby="admin-analytics-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="admin-analytics-title">Performa &amp; trafik</h2>
                    <p>Kunjungan halaman utama, sumber, negara asal, dan perangkat pengunjung {{ analytics.period.range_label }}.</p>
                </div>
                <div class="dash-period-filter" role="group" aria-label="Filter periode trafik">
                    <button
                        v-for="option in trafficPeriodOptions"
                        :key="option.key"
                        type="button"
                        :class="{ active: analytics.period.key === option.key }"
                        :aria-pressed="analytics.period.key === option.key"
                        @click="changeTrafficPeriod(option.key)"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </div>
            <div class="dash-grid dash-grid-3">
                <article class="card dash-panel dash-span-2">
                    <div class="dash-panel-head">
                        <div><h3>Visitor unik {{ analytics.period.label.toLowerCase() }}</h3><p>Browser unik yang mengunjungi halaman utama per {{ trafficPeriodUnit }}.</p></div>
                        <div class="dash-mini-stats">
                            <span><small>Total</small><strong>{{ analytics.traffic_total }}</strong></span>
                            <span><small>Rata-rata/hari</small><strong>{{ averageVisitors }}</strong></span>
                            <span><small>Hari ini</small><strong>{{ analytics.summary.visitors_today }}</strong></span>
                        </div>
                    </div>
                    <div class="admin-daily-visitors-chart dash-visitors-chart" role="list" :aria-label="`Visitor unik per ${trafficPeriodUnit}`">
                        <div
                            v-for="day in analytics.daily_visitors"
                            :key="day.date"
                            class="admin-daily-visitors-column"
                            role="listitem"
                            :aria-label="`${day.range_label}: ${day.count} visitor unik`"
                            :title="`${day.range_label}: ${day.count} visitor unik`"
                        >
                            <strong>{{ day.count }}</strong>
                            <div class="admin-daily-visitors-track" aria-hidden="true">
                                <span :style="{ height: `${day.height}%` }"></span>
                            </div>
                            <small>{{ day.label }}</small>
                        </div>
                    </div>
                </article>
                <article class="card dash-panel">
                    <div class="dash-panel-head">
                        <div><h3>Sumber trafik</h3><p>Asal kunjungan unik {{ analytics.period.range_label }}.</p></div>
                    </div>
                    <div v-if="analytics.traffic_sources.length" class="admin-traffic dash-traffic">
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
                </article>
                <article class="card dash-panel dash-span-3">
                    <div class="dash-panel-head">
                        <div><h3>Kunjungan website per jam</h3><p>Jumlah kunjungan halaman utama per jam hari ini.</p></div>
                        <div class="dash-mini-stats">
                            <span><small>Total kunjungan</small><strong>{{ analytics.hourly_total }}</strong></span>
                            <span><small>Visitor unik</small><strong>{{ analytics.hourly_unique_total }}</strong></span>
                        </div>
                    </div>
                    <div class="admin-daily-visitors-chart dash-visitors-chart dash-hourly-chart" role="list" aria-label="Kunjungan website per jam hari ini">
                        <div
                            v-for="hour in analytics.hourly_visitors"
                            :key="hour.hour"
                            class="admin-daily-visitors-column"
                            role="listitem"
                            :aria-label="`Jam ${hour.label}:00, ${hour.count} kunjungan, ${hour.unique} visitor unik`"
                            :title="`${hour.label}:00 · ${hour.count} kunjungan · ${hour.unique} visitor unik`"
                        >
                            <strong>{{ hour.count }}</strong>
                            <div class="admin-daily-visitors-track" aria-hidden="true">
                                <span :style="{ height: `${hour.height}%` }"></span>
                            </div>
                            <small>{{ hour.label }}</small>
                        </div>
                    </div>
                </article>
                <article class="card dash-panel dash-span-3">
                    <div class="dash-panel-head">
                        <div><h3>Sumber trafik {{ analytics.period.label.toLowerCase() }}</h3><p>Rincian asal kunjungan unik per {{ trafficPeriodUnit }}, {{ analytics.period.range_label }}.</p></div>
                    </div>
                    <div v-if="analytics.daily_traffic_sources.some((day) => day.total > 0)" class="dash-daily-sources" role="table" :aria-label="`Sumber trafik ${analytics.period.label.toLowerCase()}`">
                        <div class="dash-daily-source-row dash-daily-source-head" role="row">
                            <span role="columnheader">{{ analytics.period.key === 'daily' ? 'Tanggal' : analytics.period.key === 'weekly' ? 'Minggu' : 'Bulan' }}</span>
                            <span role="columnheader">Total</span>
                            <span role="columnheader">Sumber</span>
                        </div>
                        <div
                            v-for="day in analytics.daily_traffic_sources"
                            :key="day.date"
                            class="dash-daily-source-row"
                            role="row"
                            :aria-label="`${day.range_label}: ${day.total} visitor unik`"
                            :title="day.range_label"
                        >
                            <small role="cell">{{ day.label }}</small>
                            <strong role="cell">{{ day.total }}</strong>
                            <div class="dash-daily-source-list" role="cell">
                                <span
                                    v-for="source in day.sources"
                                    :key="source.source"
                                    class="dash-source-chip"
                                    :title="`${source.source}: ${source.count} (${source.percent}%)`"
                                >
                                    <i :style="{ background: source.color }" aria-hidden="true"></i>{{ source.source }} <strong>{{ source.count }}</strong>
                                </span>
                                <span v-if="!day.sources.length" class="dash-source-empty">-</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="admin-analytics-empty">Belum ada data sumber trafik {{ analytics.period.label.toLowerCase() }}.</p>
                </article>
                <article class="card dash-panel dash-span-3">
                    <div class="dash-panel-head">
                        <div><h3>Asal negara</h3><p>Negara asal kunjungan unik {{ analytics.country_period.range_label }}. Indonesia selalu ditampilkan sebagai fokus utama. Data lama tanpa informasi negara ditampilkan sebagai "Tidak diketahui".</p></div>
                        <div class="dash-device-actions">
                            <div class="dash-period-filter" role="group" aria-label="Filter periode asal negara">
                                <button
                                    v-for="option in countryPeriodOptions"
                                    :key="option.key"
                                    type="button"
                                    :class="{ active: analytics.country_period.key === option.key }"
                                    :aria-pressed="analytics.country_period.key === option.key"
                                    @click="changeCountryPeriod(option.key)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div v-if="analytics.traffic_countries.length" class="admin-traffic">
                        <div
                            class="admin-traffic-donut"
                            :style="{ background: countryGradient }"
                            role="img"
                            :aria-label="`Total ${analytics.country_total} visitor unik dari ${analytics.traffic_countries.length} negara`"
                        >
                            <div class="admin-traffic-donut-center">
                                <strong>{{ analytics.country_total }}</strong>
                                <small>visitor unik</small>
                            </div>
                        </div>
                        <ul class="admin-traffic-legend">
                            <li v-for="country in analytics.traffic_countries" :key="country.country" :class="{ 'is-primary': country.highlight }">
                                <span class="admin-traffic-dot" :style="{ background: country.color }" aria-hidden="true"></span>
                                <span class="admin-traffic-name" :title="country.country">{{ country.country }}</span>
                                <strong>{{ country.count }}</strong>
                                <small>{{ country.percent }}%</small>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="admin-analytics-empty">Belum ada data negara pengunjung.</p>
                </article>
                <article class="card dash-panel dash-span-3">
                    <div class="dash-panel-head">
                        <div><h3>Sumber perangkat pengunjung</h3><p>Jenis perangkat, sistem operasi, browser, dan merek yang dipakai visitor unik {{ analytics.device_period.range_label }}.</p></div>
                        <div class="dash-device-actions">
                            <div class="dash-period-filter" role="group" aria-label="Filter periode perangkat pengunjung">
                                <button
                                    v-for="option in devicePeriodOptions"
                                    :key="option.key"
                                    type="button"
                                    :class="{ active: analytics.device_period.key === option.key }"
                                    :aria-pressed="analytics.device_period.key === option.key"
                                    @click="changeDevicePeriod(option.key)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                            <span class="dash-pill">{{ analytics.device_total }} visitor unik</span>
                        </div>
                    </div>
                    <div v-if="analytics.device_total > 0" class="dash-device-grid">
                        <div class="dash-device-block dash-device-type">
                            <p class="dash-device-caption">Jenis perangkat</p>
                            <div class="admin-traffic">
                                <div
                                    class="admin-traffic-donut"
                                    :style="{ background: deviceGradient }"
                                    role="img"
                                    :aria-label="`Total ${analytics.device_total} visitor unik dari ${analytics.device_types.length} jenis perangkat`"
                                >
                                    <div class="admin-traffic-donut-center">
                                        <strong>{{ analytics.device_total }}</strong>
                                        <small>visitor unik</small>
                                    </div>
                                </div>
                                <ul class="admin-traffic-legend">
                                    <li v-for="device in analytics.device_types" :key="device.key ?? device.label">
                                        <span class="admin-traffic-dot" :style="{ background: device.color }" aria-hidden="true"></span>
                                        <span class="admin-traffic-name" :title="device.label">{{ device.label }}</span>
                                        <strong>{{ device.count }}</strong>
                                        <small>{{ device.percent }}%</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="dash-device-block">
                            <p class="dash-device-caption">Sistem operasi</p>
                            <div class="admin-analytics-list" role="list" aria-label="Sistem operasi pengunjung">
                                <div
                                    v-for="item in analytics.device_operating_systems"
                                    :key="item.label"
                                    class="admin-analytics-row"
                                    role="listitem"
                                    :aria-label="`${item.label}: ${item.count} visitor unik (${item.percent}%)`"
                                >
                                    <div class="admin-analytics-row-heading"><span>{{ item.label }}</span><strong>{{ item.count }} <small>{{ item.percent }}%</small></strong></div>
                                    <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${item.percent}%` }"></span></div>
                                </div>
                            </div>
                        </div>
                        <div class="dash-device-block">
                            <p class="dash-device-caption">Browser</p>
                            <div class="admin-analytics-list" role="list" aria-label="Browser pengunjung">
                                <div
                                    v-for="item in analytics.device_browsers"
                                    :key="item.label"
                                    class="admin-analytics-row"
                                    role="listitem"
                                    :aria-label="`${item.label}: ${item.count} visitor unik (${item.percent}%)`"
                                >
                                    <div class="admin-analytics-row-heading"><span>{{ item.label }}</span><strong>{{ item.count }} <small>{{ item.percent }}%</small></strong></div>
                                    <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${item.percent}%` }"></span></div>
                                </div>
                            </div>
                        </div>
                        <div class="dash-device-block">
                            <p class="dash-device-caption">Merek perangkat</p>
                            <div class="admin-analytics-list" role="list" aria-label="Merek perangkat pengunjung">
                                <div
                                    v-for="item in analytics.device_brands"
                                    :key="item.label"
                                    class="admin-analytics-row"
                                    role="listitem"
                                    :aria-label="`${item.label}: ${item.count} visitor unik (${item.percent}%)`"
                                >
                                    <div class="admin-analytics-row-heading"><span>{{ item.label }}</span><strong>{{ item.count }} <small>{{ item.percent }}%</small></strong></div>
                                    <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${item.percent}%` }"></span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="admin-analytics-empty">Belum ada data perangkat pengunjung.</p>
                </article>
            </div>

            <article class="card dash-panel dash-event-panel">
                <div class="dash-panel-head">
                    <div><h3>Event: klik tombol Daftar</h3><p>Pencatatan klik tombol pendaftaran di landing page, 30 hari terakhir.</p></div>
                    <span class="dash-pill">{{ analytics.register_events.conversion }}% konversi</span>
                </div>
                <div class="dash-event-grid">
                    <div class="dash-event-stats">
                        <span><small>Hari ini</small><strong>{{ analytics.register_events.clicks_today }}</strong></span>
                        <span><small>Total klik</small><strong>{{ analytics.register_events.clicks_30_days }}</strong></span>
                        <span><small>Visitor unik</small><strong>{{ analytics.register_events.unique_30_days }}</strong></span>
                    </div>
                    <div v-if="analytics.register_events.positions.length" class="dash-event-positions">
                        <p class="dash-event-caption">Paling banyak diklik dari</p>
                        <div
                            v-for="position in analytics.register_events.positions"
                            :key="position.label"
                            class="dash-event-position"
                        >
                            <div class="dash-event-position-head"><span>{{ position.label }}</span><strong>{{ position.count }}</strong></div>
                            <div class="dash-event-track" aria-hidden="true"><span :style="{ width: `${Math.round(position.count / maxRegisterPosition * 100)}%` }"></span></div>
                        </div>
                    </div>
                    <p v-else class="admin-analytics-empty">Belum ada klik tombol Daftar. Data muncul setelah pengunjung mengklik CTA pendaftaran.</p>
                </div>
            </article>
        </section>

        <section class="dash-section" aria-labelledby="dash-growth-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="dash-growth-title">Pertumbuhan &amp; sebaran</h2>
                    <p>Pertumbuhan akun user harian, rencana pernikahan, dan kota dengan permintaan tertinggi.</p>
                </div>
                <span class="dash-period">Harian &amp; 6 bulan</span>
            </div>
            <div class="dash-grid dash-grid-3">
                <article class="card dash-panel dash-span-3 dash-user-growth-panel">
                    <div class="dash-panel-head dash-user-growth-head">
                        <div>
                            <h3>Pertumbuhan akun user harian</h3>
                            <p>Jumlah akun user baru per hari dan total akun kumulatif, {{ analytics.user_growth.period.label }}.</p>
                        </div>
                        <form class="dash-growth-filter" @submit.prevent="applyUserGrowthFilter">
                            <label class="dash-growth-field">
                                <span>Dari tanggal</span>
                                <input v-model="growthStart" type="date" :max="analytics.user_growth.period.max_end" required>
                            </label>
                            <label class="dash-growth-field">
                                <span>Sampai tanggal</span>
                                <input v-model="growthEnd" type="date" :max="analytics.user_growth.period.max_end" required>
                            </label>
                            <button class="button button-primary button-small" type="submit">Terapkan</button>
                            <button
                                v-if="!analytics.user_growth.period.is_default"
                                class="button button-quiet button-small"
                                type="button"
                                @click="resetUserGrowthFilter"
                            >Reset</button>
                        </form>
                    </div>
                    <p v-if="growthFilterError" class="dash-growth-error" role="alert">{{ growthFilterError }}</p>
                    <div class="dash-growth-overview">
                        <div class="dash-mini-stats">
                            <span><small>Akun baru</small><strong>+{{ analytics.user_growth.summary.new_accounts }}</strong></span>
                            <span><small>Total akun</small><strong>{{ analytics.user_growth.summary.total_accounts }}</strong></span>
                            <span><small>Rata-rata/hari</small><strong>{{ analytics.user_growth.summary.average_per_day }}</strong></span>
                            <span v-if="analytics.user_growth.summary.peak_label">
                                <small>Puncak harian</small>
                                <strong>{{ analytics.user_growth.summary.peak_count }} <em>{{ analytics.user_growth.summary.peak_label }}</em></strong>
                            </span>
                        </div>
                        <span class="dash-pill">{{ analytics.user_growth.period.days }} hari</span>
                    </div>
                    <p v-if="analytics.user_growth.summary.new_accounts === 0" class="admin-analytics-empty dash-growth-empty">
                        Belum ada akun user baru pada rentang tanggal ini.
                    </p>
                    <div class="dash-growth-chart" role="list" :aria-label="`Akun user baru per hari, ${analytics.user_growth.period.label}`">
                        <div
                            v-for="day in analytics.user_growth.daily"
                            :key="day.date"
                            class="dash-growth-column"
                            :class="{ 'is-zero': day.count === 0 }"
                            role="listitem"
                            :aria-label="`${day.range_label}: ${day.count} akun baru, total ${day.total_accounts} akun`"
                            :title="`${day.range_label}: +${day.count} akun, total ${day.total_accounts} akun`"
                        >
                            <strong>{{ day.count }}</strong>
                            <div class="dash-growth-track" aria-hidden="true">
                                <span :style="{ height: `${day.height}%` }"></span>
                            </div>
                            <small>{{ day.label }}</small>
                        </div>
                    </div>
                    <p class="admin-chart-footnote">
                        Angka di atas batang adalah akun user baru pada tanggal tersebut. Arahkan kursor ke batang untuk melihat total akun kumulatif.
                        <span v-if="analytics.user_growth.period.days > 45"> Geser grafik ke samping untuk melihat tanggal lainnya.</span>
                    </p>
                </article>
                <article class="card dash-panel dash-span-2">
                    <div class="dash-panel-head">
                        <div><h3>Pertumbuhan akun &amp; rencana</h3><p>Customer baru dan rencana yang dibuat per bulan.</p></div>
                        <div class="admin-chart-legend" aria-hidden="true">
                            <span><i class="customer-legend"></i>Akun customer</span>
                            <span><i class="wedding-legend"></i>Rencana</span>
                        </div>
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
                </article>
                <article class="card dash-panel">
                    <div class="dash-panel-head">
                        <div><h3>Jadwal pernikahan</h3><p>Tanggal pernikahan enam bulan ke depan.</p></div>
                        <span class="dash-pill">{{ analytics.stats.upcoming_90_days }} dalam 90 hari</span>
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
                </article>
                <article class="card dash-panel dash-span-3">
                    <div class="dash-panel-head">
                        <div><h3>Kota venue populer</h3><p>Lima kota dengan rencana pernikahan terbanyak.</p></div>
                        <span class="dash-pill">{{ analytics.stats.cities_in_use }} kota dipakai</span>
                    </div>
                    <template v-if="analytics.top_cities.length">
                        <div class="dash-city-grid">
                            <div
                                v-for="city in analytics.top_cities"
                                :key="city.name"
                                class="admin-analytics-row admin-city-row"
                                :aria-label="`${city.name}: ${city.wedding_count} rencana`"
                            >
                                <div class="admin-analytics-row-heading"><span>{{ city.name }}</span><strong>{{ city.wedding_count }}</strong></div>
                                <div class="admin-analytics-track" aria-hidden="true"><span :style="{ width: `${city.width}%` }"></span></div>
                            </div>
                        </div>
                    </template>
                    <p v-else class="admin-analytics-empty">Belum ada rencana dengan kota venue yang dipilih.</p>
                </article>
            </div>
        </section>
        <section class="dash-section" aria-labelledby="dash-master-title">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title" id="dash-master-title">Data master</h2>
                    <p>Data referensi yang dipakai bersama oleh seluruh rencana customer.</p>
                </div>
                <Link class="dash-text-link" :href="sectionUrl('cities')">Kelola data <span aria-hidden="true">→</span></Link>
            </div>
            <div class="dash-shortcuts">
                <Link class="card dash-shortcut" :href="sectionUrl('cities')">
                    <span class="dash-shortcut-icon sage" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                    </span>
                    <span class="dash-shortcut-copy"><small>Kota venue</small><strong>{{ counts.cities }}</strong><span>Data kota tersedia</span></span>
                    <span class="dash-shortcut-arrow" aria-hidden="true">→</span>
                </Link>
                <Link class="card dash-shortcut" :href="sectionUrl('vendor-categories')">
                    <span class="dash-shortcut-icon blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v7H4zM13 14h7v7h-7z"></path></svg>
                    </span>
                    <span class="dash-shortcut-copy"><small>Kategori vendor</small><strong>{{ counts.vendor_categories }}</strong><span>Jenis layanan vendor</span></span>
                    <span class="dash-shortcut-arrow" aria-hidden="true">→</span>
                </Link>
                <Link class="card dash-shortcut" :href="sectionUrl('gift-templates')">
                    <span class="dash-shortcut-icon rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="11" rx="2"></rect><path d="M12 10v11M2 7h20v3H2zM12 7c-2.8 0-5-1-5-2.5S9 2 12 7Zm0 0c2.8 0 5-1 5-2.5S15 2 12 7Z"></path></svg>
                    </span>
                    <span class="dash-shortcut-copy"><small>Template seserahan</small><strong>{{ counts.gift_templates }}</strong><span>Master item bersama</span></span>
                    <span class="dash-shortcut-arrow" aria-hidden="true">→</span>
                </Link>
                <Link class="card dash-shortcut" :href="sectionUrl('budget-scenarios')">
                    <span class="dash-shortcut-icon gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"></rect><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2"></path></svg>
                    </span>
                    <span class="dash-shortcut-copy"><small>Skenario anggaran</small><strong>{{ counts.budget_scenarios }}</strong><span>Template alokasi budget</span></span>
                    <span class="dash-shortcut-arrow" aria-hidden="true">→</span>
                </Link>
                <a class="card dash-shortcut" :href="props.urls.settings">
                    <span class="dash-shortcut-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.4.8l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.4-.8l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.6l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.4-.8l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.4.8l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.6Z"></path></svg>
                    </span>
                    <span class="dash-shortcut-copy"><small>Pengaturan situs</small><strong>Donasi</strong><span>Atur tujuan tombol donasi</span></span>
                    <span class="dash-shortcut-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <div v-if="counts.cities === 0" class="card card-pad admin-notice">
            <strong>Langkah awal diperlukan</strong>
            <p>Tambahkan kota venue terlebih dahulu agar customer dapat membuat rencana pernikahan.</p>
            <Link class="button button-primary" :href="sectionUrl('cities')">Tambah kota venue</Link>
        </div>
    </AdminLayout>
</template>
