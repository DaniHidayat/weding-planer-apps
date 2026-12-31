<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';
import BannerSlider from '../../../Components/BannerSlider.vue';
import type { BannerSlide } from '../../../banner';

type City = {
    id: string;
    name: string;
};

type Wedding = {
    bride_name: string;
    groom_name: string;
    wedding_date: string | null;
    wedding_date_label: string;
    venue_city_id: string | null;
    total_budget: number;
    savings_target: number;
};

type Metrics = {
    budget_due: number;
    budget_paid: number;
    budget_remaining: number;
    budget_by_event: Record<string, number>;
    savings: number;
    tasks_total: number;
    tasks_done: number;
    documents_total: number;
    documents_done: number;
    gifts_total: number;
    gifts_done: number;
    guests_total: number;
    countdown: number | null;
};

type DashboardTask = {
    id: string;
    title: string;
    assignee: string;
    end_date_label: string;
    due_label: string;
    overdue: boolean;
};

type EditForm = {
    bride_name: string;
    groom_name: string;
    wedding_date: string | null;
    venue_city_id: string | null;
    total_budget: string;
    savings_target: string;
};

type SharedProps = {
    errors: Record<string, string>;
};

const props = defineProps<{
    wedding: Wedding;
    editForm: EditForm;
    canUpdateWedding: boolean;
    timelineRescheduleAvailable: boolean;
    cities: City[];
    metrics: Metrics;
    budgetItemCount: number;
    timelineTasks: DashboardTask[];
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
    donationUrl: string | null;
    donationPromptEnabled: boolean;
    adsense: {
        enabled: boolean;
        publisher_id: string;
        slot_id: string;
    };
    banners: BannerSlide[];
}>();

const page = usePage<SharedProps>();
const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps = computed<WalkthroughStep[]>(() => {
    const steps: WalkthroughStep[] = [
        {
            title: 'Selamat datang di Dashboard',
            body: 'Di sini Anda bisa memantau seluruh persiapan pernikahan dalam satu tampilan. Ikuti tur singkat untuk mengenal bagian-bagian utamanya.',
        },
    ];

    if (props.canUpdateWedding) {
        steps.push({
            target: '[data-tour="dashboard-edit"]',
            title: 'Edit data pasangan',
            body: 'Ubah nama pasangan, tanggal pernikahan, kota venue, target anggaran, dan target tabungan kapan saja melalui tombol ini.',
        });
    }

    steps.push(
        {
            target: '[data-tour="dashboard-hero"]',
            title: 'Perjalanan menuju hari-H',
            body: 'Kartu ini menampilkan nama pasangan, tanggal pernikahan, dan hitung mundur menuju hari bahagia.',
        },
        {
            target: '[data-tour="dashboard-stats"]',
            title: 'Ringkasan progres',
            body: 'Pantau anggaran terpakai, tabungan terkumpul, tugas persiapan yang selesai, dan dokumen yang sudah siap.',
        },
        {
            target: '[data-tour="dashboard-tasks"]',
            title: 'Yang perlu dikerjakan',
            body: 'Lihat tugas terdekat yang belum selesai. Klik “Lihat semua” untuk membuka halaman Timeline dan mengelola seluruh tugas.',
        },
        {
            target: '[data-tour="dashboard-budget"]',
            title: 'Ringkasan anggaran',
            body: 'Cek total tagihan, rincian per acara, dan jumlah yang sudah dibayar. Buka “Detail” untuk masuk ke halaman Anggaran.',
        },
    );

    return steps;
});
const editDialog = ref<HTMLDialogElement | null>(null);
const donationDialog = ref<HTMLDialogElement | null>(null);
const cityCombobox = ref<HTMLDivElement | null>(null);
const citySearch = ref('');
const cityOptionsVisible = ref(false);
const donationPromptStorageKey = 'bismillah-dashboard-donation-prompt-shown-at';
const oneDayInMilliseconds = 24 * 60 * 60 * 1000;
const weddingErrorFields = [
    'bride_name',
    'groom_name',
    'wedding_date',
    'venue_city_id',
    'total_budget',
    'savings_target',
];

const weddingForm = useForm<EditForm>({
    bride_name: props.editForm.bride_name,
    groom_name: props.editForm.groom_name,
    wedding_date: props.editForm.wedding_date ?? '',
    venue_city_id: props.editForm.venue_city_id,
    total_budget: String(props.editForm.total_budget),
    savings_target: String(props.editForm.savings_target),
});
const rescheduleForm = useForm({});

const taskProgress = computed(() => props.metrics.tasks_total
    ? Math.round(props.metrics.tasks_done / props.metrics.tasks_total * 100)
    : 0);
const budgetProgress = computed(() => props.metrics.budget_due
    ? Math.round(props.metrics.budget_paid / props.metrics.budget_due * 100)
    : 0);
const savingsProgress = computed(() => props.wedding.savings_target
    ? Math.min(100, Math.round(props.metrics.savings / props.wedding.savings_target * 100))
    : 0);
const documentProgress = computed(() => props.metrics.documents_total
    ? Math.round(props.metrics.documents_done / props.metrics.documents_total * 100)
    : 0);
const remainingBudget = computed(() => Math.max(0, props.metrics.budget_due - props.metrics.budget_paid));
const countdown = computed(() => props.metrics.countdown === null ? '—' : Math.max(0, props.metrics.countdown));
const countdownLabel = computed(() => props.metrics.countdown !== null && props.metrics.countdown < 0
    ? 'Bersama'
    : 'Hari lagi');
const countdownSmall = computed(() => props.metrics.countdown !== null && props.metrics.countdown < 0
    ? 'Hari bahagia telah tiba'
    : 'menuju hari bahagia');
const filteredCities = computed(() => {
    const query = citySearch.value.trim().toLocaleLowerCase('id-ID');
    return query ? props.cities.filter((city) => city.name.toLocaleLowerCase('id-ID').includes(query)) : [];
});
const editFormHasErrors = computed(() => weddingErrorFields.some((field) => Boolean(page.props.errors[field])));
const eventBudgets = [
    { key: 'lamaran', label: 'Lamaran' },
    { key: 'akad', label: 'Akad' },
    { key: 'resepsi', label: 'Resepsi' },
];

watch(() => props.wedding, (wedding) => {
    const defaults: EditForm = {
        bride_name: wedding.bride_name,
        groom_name: wedding.groom_name,
        wedding_date: wedding.wedding_date ?? '',
        venue_city_id: wedding.venue_city_id,
        total_budget: String(wedding.total_budget),
        savings_target: String(wedding.savings_target),
    };
    weddingForm.defaults(defaults);
    weddingForm.reset();
    citySearch.value = props.cities.find((city) => city.id === wedding.venue_city_id)?.name ?? '';
}, { deep: true });

function formatCurrency(value: string | number): string {
    const digits = String(value).replace(/\D/g, '');
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function formatCurrencyInput(field: 'total_budget' | 'savings_target', event: Event): void {
    if (!(event.target instanceof HTMLInputElement)) {
        return;
    }

    const input = event.target;
    const originalValue = input.value;
    const cursor = input.selectionStart;
    const digitsBeforeCursor = cursor === null
        ? 0
        : originalValue.slice(0, cursor).replace(/\D/g, '').length;
    const digits = originalValue.replace(/\D/g, '');
    weddingForm[field] = digits;
    input.value = formatCurrency(digits);

    if (cursor !== null && document.activeElement === input) {
        const formattedCursor = digitsBeforeCursor === 0
            ? 0
            : digitsBeforeCursor + Math.floor((digitsBeforeCursor - 1) / 3);
        input.setSelectionRange(
            Math.min(formattedCursor, input.value.length),
            Math.min(formattedCursor, input.value.length),
        );
    }

    weddingForm.clearErrors(field);
}

function openEditDialog(): void {
    weddingForm.reset();
    weddingForm.clearErrors();
    citySearch.value = props.cities.find((city) => city.id === weddingForm.venue_city_id)?.name ?? '';
    cityOptionsVisible.value = false;
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    cityOptionsVisible.value = false;
}

function submitWeddingDetails(): void {
    if (!weddingForm.venue_city_id || !props.cities.some((city) => city.id === weddingForm.venue_city_id)) {
        weddingForm.setError('venue_city_id', 'Pilih kota yang tersedia dari hasil pencarian.');
        cityOptionsVisible.value = true;
        return;
    }

    weddingForm.patch('/planner/wedding', {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function selectCity(city: City): void {
    weddingForm.venue_city_id = city.id;
    citySearch.value = city.name;
    cityOptionsVisible.value = false;
    weddingForm.clearErrors('venue_city_id');
}

function handleCityKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        cityOptionsVisible.value = false;
        return;
    }

    if (event.key === 'ArrowDown' && filteredCities.value.length > 0) {
        event.preventDefault();
        cityCombobox.value?.querySelector<HTMLButtonElement>('[role="option"]')?.focus();
        return;
    }

    if (event.key === 'Enter' && filteredCities.value.length > 0) {
        event.preventDefault();
        selectCity(filteredCities.value[0]);
    }
}

function handleOutsideClick(event: MouseEvent): void {
    if (event.target instanceof Node && !cityCombobox.value?.contains(event.target)) {
        cityOptionsVisible.value = false;
    }
}

function showDonationPrompt(): void {
    if (!props.donationPromptEnabled) {
        return;
    }

    let walkthroughSeen = false;
    try {
        walkthroughSeen = window.localStorage.getItem('dashboard-walkthrough-v1:completed') === '1';
    } catch {
        walkthroughSeen = false;
    }

    // Prioritaskan tur produk saat pertama kali; ajakan donasi muncul setelahnya.
    if (!walkthroughSeen) {
        return;
    }

    const shownAt = Number(window.localStorage.getItem(donationPromptStorageKey));
    const now = Date.now();

    if (Number.isFinite(shownAt) && shownAt > 0 && now - shownAt < oneDayInMilliseconds) {
        return;
    }

    window.localStorage.setItem(donationPromptStorageKey, String(now));
    donationDialog.value?.showModal();
}

function closeDonationPrompt(): void {
    donationDialog.value?.close();
}

function updateDonationPromptTimestamp(): void {
    window.localStorage.setItem(donationPromptStorageKey, String(Date.now()));
}

function rescheduleTimeline(): void {
    rescheduleForm.post('/planner/timeline/reschedule', {
        preserveScroll: true,
    });
}

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);

    if (editFormHasErrors.value) {
        editDialog.value?.showModal();
    } else {
        showDonationPrompt();
    }
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
});
</script>

<template>
    <Head>
        <title>Dashboard — Bismillah Nikah</title>
        <meta name="description" content="Pantau persiapan pernikahan, anggaran, tabungan, dan timeline dalam satu dashboard." />
    </Head>

    <AppLayout active-page="dashboard" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Ruang persiapanmu</h1>
                <p class="page-subtitle">Sedikit demi sedikit, menuju hari yang paling berarti.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button v-if="canUpdateWedding" class="button button-quiet" type="button" data-tour="dashboard-edit" @click="openEditDialog">✎ Edit Data Pasangan</button>
            </div>
        </div>

        <dialog
            v-if="canUpdateWedding"
            id="wedding-edit-dialog"
            ref="editDialog"
            class="app-dialog resource-edit-dialog wedding-edit-dialog"
            aria-labelledby="wedding-edit-title"
        >
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form edit detail">×</button>
            </form>
            <div class="dialog-body">
                <p class="dialog-eyebrow">DETAIL RENCANA PERNIKAHAN</p>
                <h2 id="wedding-edit-title" class="dialog-title">Edit detail pernikahan</h2>
                <p class="dialog-desc">Pastikan informasi pasangan, kota venue, dan target persiapan sudah sesuai.</p>
                <form @submit.prevent="submitWeddingDetails">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="bride_name">Nama calon pengantin wanita</label>
                            <input id="bride_name" v-model="weddingForm.bride_name" required autocomplete="name">
                            <small v-if="weddingForm.errors.bride_name" class="form-field-error">{{ weddingForm.errors.bride_name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="groom_name">Nama calon pengantin pria</label>
                            <input id="groom_name" v-model="weddingForm.groom_name" required>
                            <small v-if="weddingForm.errors.groom_name" class="form-field-error">{{ weddingForm.errors.groom_name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="wedding_date">Tanggal pernikahan</label>
                            <input id="wedding_date" v-model="weddingForm.wedding_date" type="date">
                            <small v-if="weddingForm.errors.wedding_date" class="form-field-error">{{ weddingForm.errors.wedding_date }}</small>
                        </div>
                        <div class="form-field city-search-field">
                            <label for="venue-city-search">Kota venue</label>
                            <div ref="cityCombobox" class="city-combobox">
                                <input
                                    id="venue-city-search"
                                    v-model="citySearch"
                                    type="search"
                                    placeholder="Cari nama kota..."
                                    autocomplete="off"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-haspopup="listbox"
                                    :aria-expanded="cityOptionsVisible"
                                    aria-controls="venue-city-options"
                                    :aria-invalid="Boolean(weddingForm.errors.venue_city_id)"
                                    required
                                    @focus="($event.target as HTMLInputElement).select(); cityOptionsVisible = true"
                                    @input="weddingForm.venue_city_id = null; weddingForm.clearErrors('venue_city_id'); cityOptionsVisible = true"
                                    @keydown="handleCityKeydown"
                                >
                                <div
                                    id="venue-city-options"
                                    v-show="cityOptionsVisible"
                                    class="city-combobox-options"
                                    role="listbox"
                                    aria-label="Hasil pencarian kota"
                                >
                                    <p v-if="!citySearch.trim()" class="city-combobox-message">Ketik minimal 1 karakter untuk mencari kota.</p>
                                    <template v-else-if="filteredCities.length">
                                        <button
                                            v-for="city in filteredCities"
                                            :key="city.id"
                                            class="city-combobox-option"
                                            type="button"
                                            role="option"
                                            :aria-selected="city.id === weddingForm.venue_city_id"
                                            @click="selectCity(city)"
                                            @keydown.enter.prevent="selectCity(city)"
                                        >{{ city.name }}</button>
                                    </template>
                                    <p v-else class="city-combobox-message">Tidak ada kota yang cocok.</p>
                                </div>
                            </div>
                            <small v-if="weddingForm.errors.venue_city_id" class="form-field-error">{{ weddingForm.errors.venue_city_id }}</small>
                        </div>
                        <div class="form-field">
                            <label for="total_budget">Target anggaran</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="total_budget"
                                    :value="formatCurrency(weddingForm.total_budget)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-currency-input
                                    data-currency-min="0"
                                    required
                                    @input="formatCurrencyInput('total_budget', $event)"
                                >
                            </span>
                            <small v-if="weddingForm.errors.total_budget" class="form-field-error">{{ weddingForm.errors.total_budget }}</small>
                        </div>
                        <div class="form-field">
                            <label for="savings_target">Target tabungan</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="savings_target"
                                    :value="formatCurrency(weddingForm.savings_target)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-currency-input
                                    data-currency-min="0"
                                    required
                                    @input="formatCurrencyInput('savings_target', $event)"
                                >
                            </span>
                            <small v-if="weddingForm.errors.savings_target" class="form-field-error">{{ weddingForm.errors.savings_target }}</small>
                        </div>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" data-cancel-details @click="closeEditDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="weddingForm.processing">
                            {{ weddingForm.processing ? 'Menyimpan...' : 'Simpan detail' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <aside v-if="timelineRescheduleAvailable" class="timeline-reschedule-prompt" role="status">
            <div>
                <strong>Tanggal pernikahan berubah</strong>
                <p>Jadwalkan ulang tugas yang belum selesai sampai tanggal pernikahan yang baru? Tugas yang sudah selesai tetap.</p>
            </div>
            <div class="timeline-reschedule-actions">
                <form @submit.prevent="rescheduleTimeline">
                    <button class="button button-primary button-small" type="submit" :disabled="rescheduleForm.processing">
                        {{ rescheduleForm.processing ? 'Menjadwalkan...' : 'Jadwalkan ulang' }}
                    </button>
                </form>
                <Link class="button button-quiet button-small" href="/timeline">Biarkan dulu</Link>
            </div>
        </aside>

        <section class="hero-card" data-tour="dashboard-hero">
            <div class="hero-copy">
                <div class="hero-kicker">Perjalanan menuju hari bahagia</div>
                <div class="hero-title">{{ wedding.bride_name }} <span style="color:#b18b5b">&amp;</span> {{ wedding.groom_name }}</div>
                <p class="hero-subtitle">Satu perjalanan, banyak momen indah yang sedang disiapkan.</p>
                <div class="hero-date">▦ &nbsp;{{ wedding.wedding_date_label }}</div>
            </div>
            <div class="countdown-box">
                <span class="countdown-number">{{ countdown }}</span>
                <span class="countdown-label">{{ countdownLabel }}</span>
                <span class="countdown-small">{{ countdownSmall }}</span>
            </div>
        </section>

        <BannerSlider v-if="props.banners.length" :banners="props.banners" />

        <section class="quick-access" aria-labelledby="quick-access-title" data-tour="dashboard-quick-access">
            <div class="section-head">
                <h2 id="quick-access-title" class="section-title">Akses cepat</h2>
            </div>
            <div class="quick-grid">
                <Link class="quick-card" href="/savings">
                    <span class="quick-icon tone-gold" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><ellipse cx="12" cy="6" rx="7" ry="3"></ellipse><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6"></path><path d="M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6"></path></svg>
                    </span>
                    <span>Tabungan</span>
                </Link>
                <Link class="quick-card" href="/budget">
                    <span class="quick-icon tone-amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M6 3h12v17l-3-2-3 2-3-2-3 2V3z"></path><path d="M9 8h6M9 12h6"></path></svg>
                    </span>
                    <span>Pembayaran</span>
                </Link>
                <Link class="quick-card" href="/gifts">
                    <span class="quick-icon tone-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="4" y="9" width="16" height="11" rx="1.5"></rect><path d="M3 9h18M12 9v11"></path><path d="M12 9c-1.8-3.6-6-3.6-6-1 0 1.4 2 1 6 1zm0 0c1.8-3.6 6-3.6 6-1 0 1.4-2 1-6 1z"></path></svg>
                    </span>
                    <span>Seserahan</span>
                </Link>
                <Link class="quick-card" href="/playlist">
                    <span class="quick-icon tone-purple" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M9 18V5l10-2v13"></path><circle cx="6.5" cy="18" r="2.5"></circle><circle cx="16.5" cy="16" r="2.5"></circle></svg>
                    </span>
                    <span>Musik</span>
                </Link>
                <Link class="quick-card" href="/guests">
                    <span class="quick-icon tone-rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 19c.4-3 2.5-5 5.5-5s5.1 2 5.5 5"></path><circle cx="17" cy="9" r="2.2"></circle><path d="M16 14c2.5.1 4.1 1.8 4.5 4.5"></path></svg>
                    </span>
                    <span>Tamu</span>
                </Link>
                <Link class="quick-card" href="/vendors">
                    <span class="quick-icon tone-peach" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"></path><path d="M4 7.5l8 4.5 8-4.5M12 12v9"></path></svg>
                    </span>
                    <span>Paket vendor</span>
                </Link>
            </div>
        </section>

        <div class="stats-grid" data-tour="dashboard-stats">
            <article class="card stat-card">
                <div class="stat-top"><span class="stat-label">Anggaran terpakai</span><span class="stat-icon">▤</span></div>
                <div class="stat-value">{{ formatMoney(metrics.budget_paid) }}</div>
                <div class="stat-foot"><span>{{ formatMoney(remainingBudget) }} tersisa</span><span>{{ budgetProgress }}%</span></div>
                <div class="progress-track"><div class="progress-fill" :style="{ width: `${Math.min(100, Math.max(0, budgetProgress))}%` }"></div></div>
            </article>
            <article class="card stat-card">
                <div class="stat-top"><span class="stat-label">Tabungan terkumpul</span><span class="stat-icon gold">◉</span></div>
                <div class="stat-value">{{ formatMoney(metrics.savings) }}</div>
                <div class="stat-foot"><span>Target {{ formatMoney(wedding.savings_target) }}</span><span>{{ savingsProgress }}%</span></div>
                <div class="progress-track"><div class="progress-fill gold" :style="{ width: `${Math.min(100, Math.max(0, savingsProgress))}%` }"></div></div>
            </article>
            <article class="card stat-card">
                <div class="stat-top"><span class="stat-label">Persiapan selesai</span><span class="stat-icon blue">◷</span></div>
                <div class="stat-value">{{ metrics.tasks_done }} / {{ metrics.tasks_total }}</div>
                <div class="stat-foot"><span>{{ metrics.tasks_total - metrics.tasks_done }} tugas tersisa</span><span>{{ taskProgress }}%</span></div>
                <div class="progress-track"><div class="progress-fill blue" :style="{ width: `${Math.min(100, Math.max(0, taskProgress))}%` }"></div></div>
            </article>
            <article class="card stat-card">
                <div class="stat-top"><span class="stat-label">Dokumen siap</span><span class="stat-icon rose">▧</span></div>
                <div class="stat-value">{{ metrics.documents_done }} / {{ metrics.documents_total }}</div>
                <div class="stat-foot"><span>{{ metrics.documents_total - metrics.documents_done }} dokumen tersisa</span><span>{{ documentProgress }}%</span></div>
                <div class="progress-track"><div class="progress-fill rose" :style="{ width: `${Math.min(100, Math.max(0, documentProgress))}%` }"></div></div>
            </article>
        </div>

        <div class="dashboard-grid">
            <section class="card card-pad" data-tour="dashboard-tasks">
                <div class="section-head">
                    <h2 class="section-title">Yang perlu dikerjakan</h2>
                    <Link class="text-button" href="/timeline">Lihat semua →</Link>
                </div>
                <div class="task-list">
                    <template v-if="timelineTasks.length">
                        <div v-for="task in timelineTasks" :key="task.id" class="task-row">
                            <span class="task-check"></span>
                            <div class="task-copy"><strong>{{ task.title }}</strong><small>{{ task.assignee }} · {{ task.end_date_label }}</small></div>
                            <span class="task-due" :class="{ overdue: task.overdue }">{{ task.due_label }}</span>
                        </div>
                    </template>
                    <div v-else class="empty-state"><strong>Semua tugas selesai!</strong><p>Ambil waktu sejenak untuk merayakan progresmu.</p></div>
                </div>
            </section>
            <section class="card card-pad" data-tour="dashboard-budget">
                <div class="section-head"><h2 class="section-title">Ringkasan anggaran</h2><Link class="text-button" href="/budget">Detail →</Link></div>
                <div class="budget-overview">
                    <div class="budget-total-row">
                        <div><strong>{{ formatMoney(metrics.budget_due) }}</strong><small>Total tagihan · {{ budgetItemCount }} item</small></div>
                        <span class="status-badge" :class="metrics.budget_due > wedding.total_budget ? 'overdue' : 'done'">
                            {{ metrics.budget_due > wedding.total_budget ? 'Melebihi target' : 'Dalam target' }}
                        </span>
                    </div>
                    <div class="budget-legends">
                        <div v-for="event in eventBudgets" :key="event.key" class="legend-row">
                            <span class="legend-name"><i class="dot"></i>{{ event.label }}</span>
                            <span class="legend-value">{{ formatMoney(metrics.budget_by_event[event.key] ?? 0) }}</span>
                        </div>
                    </div>
                    <div class="divider"></div>
                    <div class="budget-total-row"><div><strong>{{ formatMoney(metrics.budget_paid) }}</strong><small>Sudah dibayarkan</small></div><strong>{{ budgetProgress }}%</strong></div>
                    <div class="progress-track"><div class="progress-fill" :style="{ width: `${Math.min(100, Math.max(0, budgetProgress))}%` }"></div></div>
                </div>
            </section>
        </div>

        <div class="welcome-note">
            <div><strong>Tarik napas, kamu sudah melangkah jauh.</strong><p>{{ metrics.gifts_done }} dari {{ metrics.gifts_total }} seserahan siap · {{ metrics.guests_total }} tamu sudah masuk daftar.</p></div>
            <span>✳</span>
        </div>

        <aside v-if="adsense.enabled && adsense.publisher_id && adsense.slot_id" class="adsense-placement" data-adsense-container aria-label="Iklan" hidden>
            <ins
                class="adsbygoogle"
                style="display:block;min-height:250px"
                :data-ad-client="adsense.publisher_id"
                :data-ad-slot="adsense.slot_id"
                data-ad-format="auto"
                data-full-width-responsive="true"
                data-adsense-slot
            ></ins>
        </aside>

        <dialog
            v-if="donationPromptEnabled"
            id="dashboard-donation-prompt"
            ref="donationDialog"
            class="app-dialog donation-dialog"
            aria-labelledby="donation-title"
            aria-describedby="donation-copy"
            @close="updateDonationPromptTimestamp"
        >
            <div class="donation-card">
                <button class="icon-button dialog-close" type="button" aria-label="Tutup ajakan donasi" @click="closeDonationPrompt">×</button>
                <div class="donation-mark" aria-hidden="true">♡</div>
                <p class="donation-eyebrow">DUKUNG PERJALANAN KAMI</p>
                <h2 id="donation-title" class="donation-title">Bantu kami terus bertumbuh</h2>
                <p id="donation-copy" class="donation-copy">Jika Bismillah Wedding Planner membantu persiapan kalian, dukunganmu berarti untuk pengembangan fitur yang lebih bermanfaat.</p>
                <div class="donation-actions">
                    <a v-if="donationUrl" class="donation-link" :href="donationUrl" target="_blank" rel="noopener noreferrer" @click="closeDonationPrompt">Donasi sekarang <span aria-hidden="true">↗</span></a>
                    <button class="donation-later" type="button" @click="closeDonationPrompt">Nanti</button>
                </div>
                <p class="donation-note">Ajakan ini hanya muncul sekali setiap 24 jam.</p>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="dashboard-walkthrough-v1"
            :steps="walkthroughSteps"
            :auto-start="!editFormHasErrors"
        />
    </AppLayout>
</template>
