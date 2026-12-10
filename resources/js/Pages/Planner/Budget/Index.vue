<script setup lang="ts">
import { Head, InfiniteScroll, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';
import { formatCurrency, handleCurrencyInput } from '../../../currencyInput';

type EventName = 'lamaran' | 'akad' | 'resepsi';
type EventFilter = 'all' | EventName;
type PaymentType = 'dp' | 'termin' | 'lunas';

type Payment = {
    id: string;
    type: PaymentType;
    amount: number;
    paid_at: string | null;
    paid_at_label: string;
};

type BudgetItem = {
    id: string;
    name: string;
    category: string;
    event: EventName;
    event_label: string;
    amount_due: number;
    paid: number;
    remaining: number;
    paid_percent: number;
    is_settled: boolean;
    due_date: string | null;
    due_date_label: string;
    vendor_id: string | null;
    vendor_name: string | null;
    payments: Payment[];
};

type BudgetItemForm = {
    name: string;
    category: string;
    event: EventName;
    amount_due: string;
    due_date: string;
    vendor_id: string;
};

type PaymentForm = {
    type: PaymentType;
    amount: string;
    paid_at: string;
    note: string;
    allow_overpay: boolean;
};

const props = defineProps<{
    items: {
        data: BudgetItem[];
    };
    itemsTotal: number;
    filters: {
        event: EventFilter;
        q: string;
    };
    stats: {
        total: number;
        total_due: number;
        total_paid: number;
        paid_items: number;
    };
    wedding: {
        bride_name: string;
        groom_name: string;
        total_budget: number;
    };
    vendors: Array<{
        id: string;
        name: string;
    }>;
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
    today: string;
}>();

const eventOptions: Array<{ value: EventFilter; label: string }> = [
    { value: 'all', label: 'Semua acara' },
    { value: 'lamaran', label: 'Lamaran' },
    { value: 'akad', label: 'Akad' },
    { value: 'resepsi', label: 'Resepsi' },
];
const paymentOptions: Array<{ value: PaymentType; label: string }> = [
    { value: 'dp', label: 'DP' },
    { value: 'termin', label: 'Termin' },
    { value: 'lunas', label: 'Lunas' },
];

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di Anggaran',
        body: 'Halaman ini membantu Anda mencatat semua biaya pernikahan dan memantau pembayarannya. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="budget-add"]',
        title: 'Tambah anggaran',
        body: 'Catat pengeluaran baru seperti venue, katering, atau dekorasi. Isi nama item, kategori, acara, tagihan, dan jatuh tempo lewat formulir ini.',
    },
    {
        target: '[data-tour="budget-summary"]',
        title: 'Ringkasan anggaran',
        body: 'Pantau total tagihan, jumlah yang sudah dibayar, sisa tagihan, dan seberapa besar anggaran terpakai dari target yang Anda tetapkan.',
    },
    {
        target: '[data-tour="budget-filter"]',
        title: 'Filter per acara',
        body: 'Pilih acara untuk melihat anggaran lamaran, akad, atau resepsi saja, tanpa menggulir seluruh daftar.',
    },
    {
        target: '[data-tour="budget-search"]',
        title: 'Cari item anggaran',
        body: 'Gunakan kolom pencarian untuk menemukan item tertentu dengan cepat berdasarkan nama atau kategori.',
    },
    {
        target: '[data-tour="budget-list"]',
        title: 'Kelola pembayaran',
        body: 'Di setiap baris Anda bisa mencatat pembayaran, mengubah atau menghapus item, serta melihat riwayat transaksi yang sudah dicatat.',
    },
];

const selectedEvent = ref<EventFilter>(props.filters.event);
const searchQuery = ref(props.filters.q);
const createPopover = ref<HTMLDetailsElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const paymentDialog = ref<HTMLDialogElement | null>(null);
const historyDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingItem = ref<BudgetItem | null>(null);
const paymentItem = ref<BudgetItem | null>(null);
const historyItem = ref<BudgetItem | null>(null);
const deletingItem = ref<BudgetItem | null>(null);
let searchTimeout: number | undefined;

const createForm = useForm<BudgetItemForm>({
    name: '',
    category: '',
    event: 'lamaran',
    amount_due: '',
    due_date: '',
    vendor_id: '',
});
const editForm = useForm<BudgetItemForm>({
    name: '',
    category: '',
    event: 'lamaran',
    amount_due: '',
    due_date: '',
    vendor_id: '',
});
const paymentForm = useForm<PaymentForm>({
    type: 'dp',
    amount: '',
    paid_at: props.today,
    note: '',
    allow_overpay: false,
});
const deleteForm = useForm({});

const paymentProgress = computed(() => props.stats.total_due > 0
    ? Math.min(100, Math.round(props.stats.total_paid / props.stats.total_due * 100))
    : 0);
const remainingItems = computed(() => props.stats.total - props.stats.paid_items);
const targetProgress = computed(() => props.wedding.total_budget > 0
    ? Math.round(props.stats.total_due / props.wedding.total_budget * 100)
    : null);
const targetProgressBar = computed(() => targetProgress.value === null
    ? 0
    : Math.min(100, targetProgress.value));
const isOverTarget = computed(() => props.wedding.total_budget > 0
    && props.stats.total_due > props.wedding.total_budget);

watch(() => props.filters.event, (event) => {
    selectedEvent.value = event;
});

watch(() => props.filters.q, (query) => {
    searchQuery.value = query;
});

watch(searchQuery, (query) => {
    const normalizedQuery = query.trim();
    if (normalizedQuery === props.filters.q) {
        return;
    }

    window.clearTimeout(searchTimeout);
    searchTimeout = window.setTimeout(() => {
        visitBudget(selectedEvent.value, normalizedQuery);
    }, 250);
});

onUnmounted(() => {
    window.clearTimeout(searchTimeout);
});

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function filterParams(event: EventFilter, query: string): Record<string, string> {
    const params: Record<string, string> = { event };
    if (query) {
        params.q = query;
    }

    return params;
}

function visitBudget(event: EventFilter, query: string): void {
    router.get('/budget', filterParams(event, query), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        reset: ['items'],
    });
}

function eventUrl(event: EventFilter): string {
    const params = new URLSearchParams(filterParams(event, props.filters.q));
    return `/budget?${params.toString()}`;
}

function mutationUrl(path: string): string {
    const params = new URLSearchParams(filterParams(props.filters.event, props.filters.q));
    return `${path}?${params.toString()}`;
}

function handleCreatePopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (!(details instanceof HTMLDetailsElement) || !details.open || createForm.hasErrors) {
        return;
    }

    createForm.reset();
    createForm.clearErrors();
    if (props.filters.event !== 'all') {
        createForm.event = props.filters.event;
    }
}

function submitCreate(): void {
    createForm.post(mutationUrl('/planner/budget-items'), {
        preserveScroll: true,
        onSuccess: () => {
            if (createPopover.value) {
                createPopover.value.open = false;
            }
            createForm.reset();
        },
    });
}

function openEditDialog(item: BudgetItem): void {
    editingItem.value = item;
    editForm.defaults({
        name: item.name,
        category: item.category,
        event: item.event,
        amount_due: String(item.amount_due),
        due_date: item.due_date ?? '',
        vendor_id: item.vendor_id ?? '',
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingItem.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingItem.value) {
        return;
    }

    editForm.patch(mutationUrl(`/planner/budget-items/${editingItem.value.id}`), {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openPaymentDialog(item: BudgetItem): void {
    paymentItem.value = item;
    paymentForm.defaults({
        type: 'dp',
        amount: '',
        paid_at: props.today,
        note: '',
        allow_overpay: false,
    });
    paymentForm.reset();
    paymentForm.clearErrors();
    void nextTick(() => paymentDialog.value?.showModal());
}

function closePaymentDialog(): void {
    paymentDialog.value?.close();
    paymentItem.value = null;
    paymentForm.reset();
    paymentForm.clearErrors();
}

function submitPayment(): void {
    if (!paymentItem.value) {
        return;
    }

    paymentForm.post(mutationUrl(`/planner/budget-items/${paymentItem.value.id}/payments`), {
        preserveScroll: true,
        onSuccess: closePaymentDialog,
    });
}

function openHistoryDialog(item: BudgetItem): void {
    historyItem.value = item;
    void nextTick(() => historyDialog.value?.showModal());
}

function closeHistoryDialog(): void {
    historyDialog.value?.close();
    historyItem.value = null;
}

function openDeleteDialog(item: BudgetItem): void {
    deletingItem.value = item;
    deleteForm.clearErrors();
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    deletingItem.value = null;
    deleteForm.clearErrors();
}

function confirmDelete(): void {
    if (!deletingItem.value || deleteForm.processing) {
        return;
    }

    deleteForm.delete(mutationUrl(`/planner/budget-items/${deletingItem.value.id}`), {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}
</script>

<template>
    <Head>
        <title>Anggaran — Bismillah Nikah</title>
        <meta name="description" content="Atur anggaran pernikahan, tagihan, dan pembayaran dalam satu tempat." />
    </Head>

    <AppLayout active-page="budget" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Anggaran pernikahan</h1>
                <p class="page-subtitle">Semua biaya dan pembayaran, tersusun tanpa hitungan yang membingungkan.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <details ref="createPopover" class="inline-form" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary" data-tour="budget-add">＋ Tambah anggaran</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah anggaran</strong>
                                <button class="icon-button dialog-close" type="button" aria-label="Tutup form" @click="createPopover && (createPopover.open = false)">×</button>
                            </div>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="new-budget-name">Nama item</label>
                                    <input id="new-budget-name" v-model="createForm.name" maxlength="255" required>
                                    <small v-if="createForm.errors.name" class="error">{{ createForm.errors.name }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-budget-category">Kategori</label>
                                    <input id="new-budget-category" v-model="createForm.category" maxlength="80" required>
                                    <small v-if="createForm.errors.category" class="error">{{ createForm.errors.category }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-budget-event">Acara</label>
                                    <select id="new-budget-event" v-model="createForm.event" required>
                                        <option value="lamaran">Lamaran</option>
                                        <option value="akad">Akad</option>
                                        <option value="resepsi">Resepsi</option>
                                    </select>
                                    <small v-if="createForm.errors.event" class="error">{{ createForm.errors.event }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-budget-amount">Tagihan (Rupiah)</label>
                                    <span class="currency-input-wrap">
                                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                        <input
                                            id="new-budget-amount"
                                            :value="formatCurrency(createForm.amount_due)"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            required
                                            @input="handleCurrencyInput($event, (digits) => { createForm.amount_due = digits; createForm.clearErrors('amount_due'); })"
                                        >
                                    </span>
                                    <small v-if="createForm.errors.amount_due" class="error">{{ createForm.errors.amount_due }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-budget-due-date">Jatuh tempo</label>
                                    <input id="new-budget-due-date" v-model="createForm.due_date" type="date">
                                    <small v-if="createForm.errors.due_date" class="error">{{ createForm.errors.due_date }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-budget-vendor">Vendor</label>
                                    <select id="new-budget-vendor" v-model="createForm.vendor_id">
                                        <option value="">Tanpa vendor</option>
                                        <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendor.name }}</option>
                                    </select>
                                    <small v-if="createForm.errors.vendor_id" class="error">{{ createForm.errors.vendor_id }}</small>
                                </div>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" @click="createPopover && (createPopover.open = false)">Batal</button>
                                <button class="button button-primary" type="submit" :disabled="createForm.processing">
                                    {{ createForm.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <div class="summary-strip" data-tour="budget-summary">
            <div class="card summary-item">
                <small>Total tagihan</small>
                <strong>{{ formatMoney(stats.total_due) }}</strong>
                <span class="summary-item-detail">{{ stats.total }} item pengeluaran di semua acara</span>
            </div>
            <div class="card summary-item">
                <small>Sudah dibayar</small>
                <strong>{{ formatMoney(stats.total_paid) }}</strong>
                <div
                    class="summary-progress"
                    role="progressbar"
                    aria-label="Persentase pembayaran anggaran"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-valuenow="paymentProgress"
                >
                    <span class="summary-progress-fill" :style="{ width: `${paymentProgress}%` }"></span>
                </div>
                <span class="summary-item-detail">{{ paymentProgress }}% terbayar · {{ stats.paid_items }} item lunas</span>
            </div>
            <div class="card summary-item">
                <small>Sisa tagihan</small>
                <strong>{{ formatMoney(stats.total_due - stats.total_paid) }}</strong>
                <span class="summary-item-detail">{{ remainingItems }} item belum lunas</span>
            </div>
            <div class="card summary-item">
                <small>Target anggaran</small>
                <strong>{{ formatMoney(wedding.total_budget) }}</strong>
                <template v-if="targetProgress === null">
                    <span class="summary-item-detail">Target belum diatur</span>
                </template>
                <template v-else>
                    <div
                        class="summary-progress"
                        role="progressbar"
                        aria-label="Anggaran digunakan dari target"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-valuenow="targetProgressBar"
                        :aria-valuetext="`${targetProgress}% dari target`"
                    >
                        <span class="summary-progress-fill" :class="{ 'is-over': isOverTarget }" :style="{ width: `${targetProgressBar}%` }"></span>
                    </div>
                    <span class="summary-item-detail">
                        {{ isOverTarget ? 'Melebihi target' : 'Terpakai' }} {{ targetProgress }}%{{ isOverTarget ? ` · ${formatMoney(stats.total_due - wedding.total_budget)} di atas target` : '' }}
                    </span>
                </template>
            </div>
        </div>

        <div v-if="stats.total_due > wedding.total_budget" class="budget-warning">
            <span>!</span>
            <span>Total anggaran melewati target sebesar <strong>{{ formatMoney(stats.total_due - wedding.total_budget) }}</strong>. Tinjau kembali pos yang masih bisa disesuaikan.</span>
        </div>

        <div class="section-head" style="margin-top:22px">
            <h2 class="section-title">Rincian pengeluaran</h2>
            <span class="small muted">{{ itemsTotal }} item tercatat</span>
        </div>
        <div class="event-tabs" data-tour="budget-filter">
            <Link
                v-for="option in eventOptions"
                :key="option.value"
                class="event-tab"
                :class="{ active: selectedEvent === option.value }"
                :href="eventUrl(option.value)"
                :aria-current="selectedEvent === option.value ? 'page' : undefined"
                preserve-scroll
            >{{ option.label }}</Link>
        </div>
        <label class="data-table-search" data-tour="budget-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 4.5 4.5"></path>
            </svg>
            <input
                v-model="searchQuery"
                id="budget-items-search"
                type="search"
                maxlength="100"
                placeholder="Cari..."
                autocomplete="off"
                aria-label="Cari anggaran"
                aria-controls="budget-items-table"
            >
        </label>

        <div class="card data-list" data-infinite-scroll data-tour="budget-list">
            <div class="table-wrap">
                <InfiniteScroll data="items" as="div" :buffer="200">
                    <table id="budget-items-table" class="responsive-table">
                        <thead>
                            <tr><th>Item / acara</th><th>Tagihan</th><th>Sudah dibayar</th><th>Sisa</th><th>Jatuh tempo</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in items.data" :key="item.id" data-infinite-item>
                                <td data-label="Item / acara">
                                    <div class="budget-row-title">
                                        <i class="budget-color"></i>
                                        <div>
                                            <strong class="completed-item-title" :class="{ 'is-completed': item.is_settled }">{{ item.name }}</strong>
                                            <small>{{ item.category }} · {{ item.event_label }}{{ item.vendor_name ? ` · ${item.vendor_name}` : '' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Tagihan">{{ formatMoney(item.amount_due) }}</td>
                                <td data-label="Sudah dibayar">
                                    <div class="progress-cell">
                                        <div class="progress-track"><div class="progress-fill" :style="{ width: `${item.paid_percent}%` }"></div></div>
                                        <small>{{ item.paid_percent }}%</small>
                                    </div>
                                    <strong>{{ formatMoney(item.paid) }}</strong>
                                </td>
                                <td data-label="Sisa"><strong>{{ formatMoney(item.remaining) }}</strong></td>
                                <td data-label="Jatuh tempo">{{ item.due_date_label }}</td>
                                <td data-label="Aksi" class="row-actions">
                                    <div class="row-action-buttons">
                                        <button class="button button-quiet button-small" type="button" @click="openPaymentDialog(item)">＋ Bayar</button>
                                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(item)">Ubah</button>
                                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(item)">Hapus</button>
                                        <button v-if="item.payments.length" class="text-button" type="button" @click="openHistoryDialog(item)">Riwayat</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="items.data.length === 0">
                                <td colspan="6">
                                    <div class="empty-state table-empty-state">
                                        <span class="table-empty-state-icon" aria-hidden="true">▤</span>
                                        <strong>{{ filters.q ? 'Data tidak ada' : 'Belum ada anggaran' }}</strong>
                                        <p>{{ filters.q ? 'Tidak ada data yang cocok. Coba kata kunci lain.' : 'Tambahkan item pertama atau terapkan skenario budget.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <template #next="{ loading, hasMore }">
                        <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                            <span class="page-skeleton-status">Memuat 10 anggaran berikutnya</span>
                            <div class="infinite-scroll-skeleton" aria-hidden="true">
                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                <span class="page-skeleton-line page-skeleton-short-line"></span>
                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                            </div>
                        </div>
                        <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                            Gulir ke bawah untuk memuat 10 data berikutnya
                        </div>
                    </template>
                </InfiniteScroll>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog resource-edit-dialog" aria-labelledby="edit-budget-title">
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah anggaran">×</button>
            </form>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">UBAH DATA</p>
                <h2 id="edit-budget-title" class="dialog-title">Ubah anggaran</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="edit-budget-name">Nama item</label>
                            <input id="edit-budget-name" v-model="editForm.name" maxlength="255" required>
                            <small v-if="editForm.errors.name" class="error">{{ editForm.errors.name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-budget-category">Kategori</label>
                            <input id="edit-budget-category" v-model="editForm.category" maxlength="80" required>
                            <small v-if="editForm.errors.category" class="error">{{ editForm.errors.category }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-budget-event">Acara</label>
                            <select id="edit-budget-event" v-model="editForm.event" required>
                                <option value="lamaran">Lamaran</option>
                                <option value="akad">Akad</option>
                                <option value="resepsi">Resepsi</option>
                            </select>
                            <small v-if="editForm.errors.event" class="error">{{ editForm.errors.event }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-budget-amount">Tagihan (Rupiah)</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="edit-budget-amount"
                                    :value="formatCurrency(editForm.amount_due)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    required
                                    @input="handleCurrencyInput($event, (digits) => { editForm.amount_due = digits; editForm.clearErrors('amount_due'); })"
                                >
                            </span>
                            <small v-if="editForm.errors.amount_due" class="error">{{ editForm.errors.amount_due }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-budget-due-date">Jatuh tempo</label>
                            <input id="edit-budget-due-date" v-model="editForm.due_date" type="date">
                            <small v-if="editForm.errors.due_date" class="error">{{ editForm.errors.due_date }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-budget-vendor">Vendor</label>
                            <select id="edit-budget-vendor" v-model="editForm.vendor_id">
                                <option value="">Tanpa vendor</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendor.name }}</option>
                            </select>
                            <small v-if="editForm.errors.vendor_id" class="error">{{ editForm.errors.vendor_id }}</small>
                        </div>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closeEditDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="editForm.processing">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="paymentDialog" class="app-dialog resource-edit-dialog" aria-labelledby="payment-dialog-title">
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form pembayaran">×</button>
            </form>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">CATAT TRANSAKSI</p>
                <h2 id="payment-dialog-title" class="dialog-title">Tambah pembayaran</h2>
                <p v-if="paymentItem" class="dialog-desc">{{ paymentItem.name }} · sisa {{ formatMoney(paymentItem.remaining) }}</p>
                <form class="resource-form" @submit.prevent="submitPayment">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="payment-type">Jenis pembayaran</label>
                            <select id="payment-type" v-model="paymentForm.type" required>
                                <option v-for="option in paymentOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <small v-if="paymentForm.errors.type" class="error">{{ paymentForm.errors.type }}</small>
                        </div>
                        <div class="form-field">
                            <label for="payment-amount">Nominal</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="payment-amount"
                                    :value="formatCurrency(paymentForm.amount)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    required
                                    @input="handleCurrencyInput($event, (digits) => { paymentForm.amount = digits; paymentForm.clearErrors('amount'); })"
                                >
                            </span>
                            <small v-if="paymentForm.errors.amount" class="error">{{ paymentForm.errors.amount }}</small>
                        </div>
                        <div class="form-field">
                            <label for="payment-date">Tanggal</label>
                            <input id="payment-date" v-model="paymentForm.paid_at" type="date" required>
                            <small v-if="paymentForm.errors.paid_at" class="error">{{ paymentForm.errors.paid_at }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="payment-note">Catatan</label>
                            <textarea id="payment-note" v-model="paymentForm.note" maxlength="10000"></textarea>
                            <small v-if="paymentForm.errors.note" class="error">{{ paymentForm.errors.note }}</small>
                        </div>
                        <label v-if="paymentForm.errors.amount?.includes('Centang konfirmasi pembayaran lebih')" class="form-field full">
                            <span><input v-model="paymentForm.allow_overpay" type="checkbox"> Konfirmasi pembayaran lebih dari sisa tagihan</span>
                        </label>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closePaymentDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="paymentForm.processing">
                            {{ paymentForm.processing ? 'Menyimpan...' : 'Simpan pembayaran' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="historyDialog" class="app-dialog payment-history-dialog" aria-labelledby="payment-history-title">
            <div class="dialog-body">
                <div class="payment-history-heading">
                    <div>
                        <p class="dialog-eyebrow">RINCIAN TRANSAKSI</p>
                        <h2 id="payment-history-title" class="dialog-title">Riwayat pembayaran</h2>
                    </div>
                    <button class="icon-button dialog-close" type="button" aria-label="Tutup riwayat pembayaran" @click="closeHistoryDialog">×</button>
                </div>
                <p v-if="historyItem" class="dialog-desc">{{ historyItem.name }} · {{ historyItem.event_label }}</p>
                <div v-if="historyItem" class="payment-history-list">
                    <div v-for="payment in historyItem.payments" :key="payment.id" class="payment-history-row">
                        <div class="payment-history-details">
                            <span class="payment-history-type">{{ payment.type.toUpperCase() }}</span>
                            <time :datetime="payment.paid_at ?? undefined">{{ payment.paid_at_label }}</time>
                        </div>
                        <strong>{{ formatMoney(payment.amount) }}</strong>
                    </div>
                </div>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-budget-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-budget-title" class="dialog-title">Hapus anggaran ini?</h2>
                <p class="delete-confirm-message">{{ deletingItem?.name }} akan dihapus dan tidak dapat dipulihkan.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus anggaran' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="budget-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
