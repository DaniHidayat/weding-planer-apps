<script setup lang="ts">
import { Head, InfiniteScroll, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';
import { formatCurrency, handleCurrencyInput } from '../../../currencyInput';

type OwnerSide = 'groom' | 'bride';

type SavingsEntry = {
    id: string;
    owner_side: OwnerSide;
    owner_name: string;
    month: string | null;
    month_label: string;
    amount: number;
};

type SavingsEntryForm = {
    owner_side: OwnerSide;
    month: string;
    amount: string;
};

const props = defineProps<{
    entries: {
        data: SavingsEntry[];
    };
    entriesTotal: number;
    stats: {
        total: number;
        saved: number;
        groom_saved: number;
        bride_saved: number;
    };
    wedding: {
        bride_name: string;
        groom_name: string;
        wedding_date: string | null;
        savings_target: number;
    };
    monthsLeft: number;
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di Target tabungan',
        body: 'Halaman ini membantu kalian mencatat setoran dan memantau kesiapan dana pernikahan. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="savings-add"]',
        title: 'Catat setoran',
        body: 'Tambahkan setoran dari calon pengantin pria atau wanita beserta tanggal dan nominalnya.',
    },
    {
        target: '[data-tour="savings-progress"]',
        title: 'Pantau target tabungan',
        body: 'Lihat persentase target yang sudah terkumpul dan perkiraan setoran yang perlu disisihkan setiap bulan menuju hari-H.',
    },
    {
        target: '[data-tour="savings-sides"]',
        title: 'Kontribusi masing-masing',
        body: 'Bandingkan jumlah tabungan yang sudah dikumpulkan oleh kedua calon pengantin.',
    },
    {
        target: '[data-tour="savings-search"]',
        title: 'Cari setoran',
        body: 'Temukan transaksi tertentu dengan mengetik nama atau tanggal setoran.',
    },
    {
        target: '[data-tour="savings-list"]',
        title: 'Riwayat setoran',
        body: 'Gunakan tombol Ubah atau Hapus pada tiap baris untuk mengoreksi catatan setoran.',
    },
];

const createPopover = ref<HTMLDetailsElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingEntry = ref<SavingsEntry | null>(null);
const deletingEntry = ref<SavingsEntry | null>(null);
const searchQuery = ref('');

const createForm = useForm<SavingsEntryForm>({
    owner_side: 'groom',
    month: '',
    amount: '',
});
const editForm = useForm<SavingsEntryForm>({
    owner_side: 'groom',
    month: '',
    amount: '',
});
const deleteForm = useForm({});

const hasTarget = computed(() => props.wedding.savings_target > 0);
const remaining = computed(() => Math.max(0, props.wedding.savings_target - props.stats.saved));
const progressPercent = computed(() => hasTarget.value
    ? Math.min(100, Math.round(props.stats.saved / props.wedding.savings_target * 100))
    : 0);
const neededPerMonth = computed(() => Math.ceil((remaining.value / props.monthsLeft) / 1000) * 1000);
const filteredEntries = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    if (!query) {
        return props.entries.data;
    }

    return props.entries.data.filter((entry) => (
        `${entry.month_label} ${entry.owner_name} ${formatMoney(entry.amount)}`
            .toLocaleLowerCase('id-ID')
            .includes(query)
    ));
});

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function sidePercent(amount: number): number {
    return hasTarget.value
        ? Math.min(100, Math.round(amount / props.wedding.savings_target * 100))
        : 0;
}

function sideBarWidth(amount: number): number {
    return hasTarget.value
        ? Math.min(100, amount / props.wedding.savings_target * 100)
        : 0;
}

function handleCreatePopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (!(details instanceof HTMLDetailsElement) || !details.open || createForm.hasErrors) {
        return;
    }

    createForm.reset();
    createForm.clearErrors();
}

function submitCreate(): void {
    createForm.post('/planner/savings-entries', {
        preserveScroll: true,
        onSuccess: () => {
            if (createPopover.value) {
                createPopover.value.open = false;
            }
            createForm.reset();
        },
    });
}

function openEditDialog(entry: SavingsEntry): void {
    editingEntry.value = entry;
    editForm.defaults({
        owner_side: entry.owner_side,
        month: entry.month ?? '',
        amount: String(entry.amount),
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingEntry.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingEntry.value) {
        return;
    }

    editForm.patch(`/planner/savings-entries/${editingEntry.value.id}`, {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(entry: SavingsEntry): void {
    deletingEntry.value = entry;
    deleteForm.clearErrors();
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    deletingEntry.value = null;
    deleteForm.clearErrors();
}

function confirmDelete(): void {
    if (!deletingEntry.value || deleteForm.processing) {
        return;
    }

    deleteForm.delete(`/planner/savings-entries/${deletingEntry.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}
</script>

<template>
    <Head title="Target tabungan - Bismillah Nikah" />

    <AppLayout active-page="savings" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Target tabungan</h1>
                <p class="page-subtitle">Setiap setoran kecil membawa kalian semakin dekat.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <details ref="createPopover" class="inline-form" data-tour="savings-add" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary">＋ Catat setoran</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah tabungan</strong>
                                <button
                                    class="icon-button dialog-close"
                                    type="button"
                                    aria-label="Tutup form"
                                    @click="createPopover && (createPopover.open = false)"
                                >×</button>
                            </div>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="new-savings-owner">Disetor oleh</label>
                                    <select id="new-savings-owner" v-model="createForm.owner_side" required>
                                        <option value="groom">Calon pengantin pria</option>
                                        <option value="bride">Calon pengantin wanita</option>
                                    </select>
                                    <small v-if="createForm.errors.owner_side" class="error">{{ createForm.errors.owner_side }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-savings-month">Tanggal setoran</label>
                                    <input id="new-savings-month" v-model="createForm.month" type="date" required>
                                    <small v-if="createForm.errors.month" class="error">{{ createForm.errors.month }}</small>
                                </div>
                                <div class="form-field full">
                                    <label for="new-savings-amount">Nominal (Rupiah)</label>
                                    <span class="currency-input-wrap">
                                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                        <input
                                            id="new-savings-amount"
                                            :value="formatCurrency(createForm.amount)"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            required
                                            @input="handleCurrencyInput($event, (digits) => { createForm.amount = digits; createForm.clearErrors('amount'); })"
                                        >
                                    </span>
                                    <small v-if="createForm.errors.amount" class="error">{{ createForm.errors.amount }}</small>
                                </div>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" @click="createPopover && (createPopover.open = false)">Batal</button>
                                <button class="button button-primary" type="submit" :disabled="createForm.processing">
                                    {{ createForm.processing ? 'Menyimpan...' : 'Simpan setoran' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <section class="card savings-hero" data-tour="savings-progress">
            <div class="savings-progress">
                <div
                    class="savings-ring"
                    :class="{ 'is-unset': !hasTarget }"
                    :style="`--progress: ${progressPercent * 3.6}deg`"
                    :aria-label="hasTarget ? `${progressPercent}% dari target tabungan` : 'Target tabungan belum diatur'"
                >
                    <span>{{ hasTarget ? `${progressPercent}%` : '—' }}</span>
                </div>
                <div class="savings-copy">
                    <div class="tiny-label">SUDAH TERKUMPUL</div>
                    <strong>{{ formatMoney(stats.saved) }}</strong>
                    <template v-if="hasTarget">
                        <p>
                            dari target {{ formatMoney(wedding.savings_target) }}<br>
                            {{ remaining ? `Masih perlu ${formatMoney(remaining)}.` : 'Target tabungan tercapai. Alhamdulillah!' }}
                        </p>
                    </template>
                    <template v-else>
                        <p>{{ formatMoney(stats.saved) }} sudah tercatat, tetapi target tabungan belum diatur.</p>
                        <Link class="savings-target-link" href="/dashboard">Atur target lewat Edit detail di Dashboard</Link>
                    </template>
                </div>
            </div>
            <div class="savings-needed">
                <small>Rata-rata yang perlu disisihkan</small>
                <template v-if="hasTarget">
                    <strong>{{ formatMoney(neededPerMonth) }}<small> / bulan</small></strong>
                    <small>{{ remaining ? `Perkiraan ${monthsLeft} bulan menuju hari-H` : 'Target sudah tercapai; tidak perlu setoran tambahan.' }}</small>
                </template>
                <template v-else>
                    <strong class="savings-needed-unset">Belum bisa dihitung</strong>
                    <small>Atur target tabungan untuk melihat rekomendasi per bulan.</small>
                </template>
            </div>
        </section>

        <div class="side-comparison" data-tour="savings-sides">
            <div v-for="side in [
                { key: 'groom', name: wedding.groom_name, amount: stats.groom_saved },
                { key: 'bride', name: wedding.bride_name, amount: stats.bride_saved },
            ]" :key="side.key" class="card side-card">
                <div class="side-card-head">
                    <span class="side-person">
                        <i class="person-dot" :class="{ bride: side.key === 'bride' }"></i>
                        {{ side.name }}
                    </span>
                    <span class="tiny-label">TERKUMPUL</span>
                </div>
                <strong>{{ formatMoney(side.amount) }}</strong>
                <div
                    v-if="hasTarget"
                    class="progress-track"
                    role="progressbar"
                    :aria-label="`Tabungan ${side.name}`"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-valuenow="sidePercent(side.amount)"
                    style="margin-top:12px"
                >
                    <div class="progress-fill" :class="{ rose: side.key === 'bride' }" :style="{ width: `${sideBarWidth(side.amount)}%` }"></div>
                </div>
                <small v-else class="side-card-hint">Progres muncul setelah target diatur</small>
            </div>
        </div>

        <div class="section-head">
            <h2 class="section-title">Riwayat setoran</h2>
            <span class="small muted">{{ entriesTotal }} transaksi</span>
        </div>
        <label class="data-table-search" data-tour="savings-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 4.5 4.5"></path>
            </svg>
            <input
                v-model="searchQuery"
                type="search"
                maxlength="100"
                placeholder="Cari..."
                autocomplete="off"
                aria-label="Cari setoran tabungan"
                aria-controls="savings-entries-table"
            >
        </label>

        <div class="card data-list" data-infinite-scroll data-tour="savings-list">
            <div class="table-wrap">
                <InfiniteScroll data="entries" as="div" :buffer="200">
                    <table id="savings-entries-table" class="responsive-table">
                        <thead>
                            <tr><th>Tanggal</th><th>Disetor oleh</th><th>Nominal</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="entry in filteredEntries" :key="entry.id" data-infinite-item>
                                <td data-label="Tanggal"><time :datetime="entry.month ?? undefined">{{ entry.month_label }}</time></td>
                                <td data-label="Disetor oleh">{{ entry.owner_name }}</td>
                                <td data-label="Nominal"><strong>{{ formatMoney(entry.amount) }}</strong></td>
                                <td data-label="Aksi" class="row-actions">
                                    <div class="row-action-buttons">
                                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(entry)">Ubah</button>
                                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(entry)">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredEntries.length === 0">
                                <td colspan="4">
                                    <div class="empty-state table-empty-state">
                                        <span class="table-empty-state-icon" aria-hidden="true">▤</span>
                                        <strong>{{ searchQuery ? 'Data tidak ada' : 'Belum ada setoran' }}</strong>
                                        <p>{{ searchQuery ? 'Tidak ada data yang cocok. Coba kata kunci lain.' : 'Catat setoran pertama untuk memulai progres.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <template #next="{ loading, hasMore }">
                        <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                            <span class="page-skeleton-status">Memuat 10 setoran berikutnya</span>
                            <div class="infinite-scroll-skeleton" aria-hidden="true">
                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                <span class="page-skeleton-line page-skeleton-short-line"></span>
                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                            </div>
                        </div>
                        <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                            Gulir ke bawah untuk memuat 10 setoran berikutnya
                        </div>
                    </template>
                </InfiniteScroll>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog resource-edit-dialog" aria-labelledby="edit-savings-title">
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah setoran">×</button>
            </form>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">UBAH DATA</p>
                <h2 id="edit-savings-title" class="dialog-title">Ubah setoran tabungan</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="edit-savings-owner">Disetor oleh</label>
                            <select id="edit-savings-owner" v-model="editForm.owner_side" required>
                                <option value="groom">Calon pengantin pria</option>
                                <option value="bride">Calon pengantin wanita</option>
                            </select>
                            <small v-if="editForm.errors.owner_side" class="error">{{ editForm.errors.owner_side }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-savings-month">Tanggal setoran</label>
                            <input id="edit-savings-month" v-model="editForm.month" type="date" required>
                            <small v-if="editForm.errors.month" class="error">{{ editForm.errors.month }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-savings-amount">Nominal (Rupiah)</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="edit-savings-amount"
                                    :value="formatCurrency(editForm.amount)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    required
                                    @input="handleCurrencyInput($event, (digits) => { editForm.amount = digits; editForm.clearErrors('amount'); })"
                                >
                            </span>
                            <small v-if="editForm.errors.amount" class="error">{{ editForm.errors.amount }}</small>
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

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-savings-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-savings-title" class="dialog-title">Hapus setoran ini?</h2>
                <p class="delete-confirm-message">
                    Setoran {{ deletingEntry ? formatMoney(deletingEntry.amount) : '' }} dari {{ deletingEntry?.owner_name }} akan dihapus dan tidak dapat dipulihkan.
                </p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus setoran' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="savings-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
