<script setup lang="ts">
import { Head, InfiniteScroll, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';
import { formatCurrency, handleCurrencyInput } from '../../../currencyInput';

type GiftStatus = 'todo' | 'in_progress' | 'done';

type PurchaseLink = {
    url: string;
    host: string;
};

type GiftItem = {
    id: string;
    name: string;
    category: string;
    price: number;
    status: GiftStatus;
    status_label: string;
    note: string | null;
    purchase_urls: string[];
    purchase_links: PurchaseLink[];
};

type GiftItemForm = {
    name: string;
    category: string;
    price: string;
    status: GiftStatus;
    purchase_urls: string[];
    note: string;
};

const props = defineProps<{
    items: {
        data: GiftItem[];
    };
    itemsTotal: number;
    stats: {
        total: number;
        estimate: number;
        purchased: number;
        done: number;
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

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di List seserahan',
        body: 'Halaman ini membantu kalian menyusun daftar barang seserahan beserta estimasi biaya dan progres pembeliannya. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="gifts-add"]',
        title: 'Tambah barang',
        body: 'Catat nama barang, kategori, estimasi harga, status, tautan pembelian, dan catatan.',
    },
    {
        target: '[data-tour="gifts-summary"]',
        title: 'Ringkasan seserahan',
        body: 'Pantau total estimasi biaya, nilai barang yang sudah dibeli, dan progres kesiapan seserahan.',
    },
    {
        target: '[data-tour="gifts-search"]',
        title: 'Cari barang',
        body: 'Gunakan kolom pencarian untuk menemukan barang seserahan tertentu dengan cepat.',
    },
    {
        target: '[data-tour="gifts-list"]',
        title: 'Kelola daftar seserahan',
        body: 'Buka tautan pembelian, perbarui status lewat Ubah, atau hapus barang yang tidak diperlukan.',
    },
];

const statusOptions: Array<{ value: GiftStatus; label: string }> = [
    { value: 'todo', label: 'Belum' },
    { value: 'in_progress', label: 'Proses' },
    { value: 'done', label: 'Selesai' },
];

const formDialog = ref<HTMLDialogElement | null>(null);
const purchaseDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingItem = ref<GiftItem | null>(null);
const selectedPurchaseItem = ref<GiftItem | null>(null);
const deletingItem = ref<GiftItem | null>(null);
const searchQuery = ref('');

const giftForm = useForm<GiftItemForm>({
    name: '',
    category: '',
    price: '',
    status: 'todo',
    purchase_urls: [''],
    note: '',
});
const deleteForm = useForm({});

const progress = computed(() => props.stats.total
    ? Math.round(props.stats.done / props.stats.total * 100)
    : 0);
const purchaseUrlErrors = computed(() => Object.entries(giftForm.errors)
    .filter(([field]) => field.startsWith('purchase_urls'))
    .map(([, message]) => message)
    .filter((message): message is string => Boolean(message)));
const filteredItems = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    if (!query) {
        return props.items.data;
    }

    return props.items.data.filter((item) => {
        const searchableText = [
            item.name,
            item.category,
            item.status_label,
            formatMoney(item.price),
            item.purchase_urls.length ? `Link pembelian (${item.purchase_urls.length})` : '—',
        ].join(' ').toLocaleLowerCase('id-ID');

        return searchableText.includes(query);
    });
});

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function resetGiftForm(): void {
    giftForm.defaults({
        name: '',
        category: '',
        price: '',
        status: 'todo',
        purchase_urls: [''],
        note: '',
    });
    giftForm.reset();
    giftForm.clearErrors();
}

function openCreateDialog(): void {
    editingItem.value = null;
    resetGiftForm();
    void nextTick(() => formDialog.value?.showModal());
}

function openEditDialog(item: GiftItem): void {
    editingItem.value = item;
    giftForm.defaults({
        name: item.name,
        category: item.category,
        price: String(item.price),
        status: item.status,
        purchase_urls: item.purchase_urls.length ? [...item.purchase_urls] : [''],
        note: item.note ?? '',
    });
    giftForm.reset();
    giftForm.clearErrors();
    void nextTick(() => formDialog.value?.showModal());
}

function closeFormDialog(): void {
    formDialog.value?.close();
    editingItem.value = null;
    resetGiftForm();
}

function addPurchaseLink(): void {
    if (giftForm.purchase_urls.length >= 10) {
        return;
    }

    giftForm.purchase_urls.push('');
    giftForm.clearErrors();
}

function removePurchaseLink(index: number): void {
    if (giftForm.purchase_urls.length === 1) {
        giftForm.purchase_urls[0] = '';
    } else {
        giftForm.purchase_urls.splice(index, 1);
    }

    giftForm.clearErrors();
}

function submitGift(): void {
    const submitOptions = {
        preserveScroll: true,
        onSuccess: closeFormDialog,
    };
    const form = giftForm.transform((data) => ({
        ...data,
        price: data.price || '0',
    }));

    if (editingItem.value) {
        form.patch(`/planner/gift-items/${editingItem.value.id}`, submitOptions);
        return;
    }

    form.post('/planner/gift-items', submitOptions);
}

function openPurchaseDialog(item: GiftItem): void {
    selectedPurchaseItem.value = item;
    void nextTick(() => purchaseDialog.value?.showModal());
}

function closePurchaseDialog(): void {
    purchaseDialog.value?.close();
    selectedPurchaseItem.value = null;
}

function openDeleteDialog(item: GiftItem): void {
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

    deleteForm.delete(`/planner/gift-items/${deletingItem.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}
</script>

<template>
    <Head title="List seserahan - Bismillah Nikah" />

    <AppLayout active-page="gifts" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>List seserahan</h1>
                <p class="page-subtitle">Kebutuhan Terpilih, dengan anggaran yang selalu terlihat.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button class="button button-primary" type="button" data-tour="gifts-add" @click="openCreateDialog">＋ Tambah barang</button>
            </div>
        </div>

        <div class="summary-strip" data-tour="gifts-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon estimate" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="14" rx="2"></rect>
                        <path d="M16 14h5M3 10h18M7 6V4h10v2"></path>
                        <circle cx="16" cy="14" r="1"></circle>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Total estimasi</small><strong>{{ formatMoney(stats.estimate) }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon purchased" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 8h14l1 12H4L5 8Z"></path>
                        <path d="M9 9V6a3 3 0 0 1 6 0v3"></path>
                        <path d="m9 15 2 2 4-4"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Sudah dibeli</small><strong>{{ formatMoney(stats.purchased) }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon completed" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="m8 12 2.5 2.5L16 9"></path>
                    </svg>
                </span>
                <div class="summary-item-copy">
                    <small>Barang selesai</small>
                    <strong>{{ stats.done }} / {{ stats.total }}</strong>
                    <div class="summary-progress" role="progressbar" aria-label="Barang selesai" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress">
                        <span class="summary-progress-fill" :style="{ width: `${progress}%` }"></span>
                    </div>
                    <span class="summary-item-detail">{{ stats.total - stats.done }} barang perlu disiapkan</span>
                </div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon progress" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19V5M4 19h17"></path>
                        <path d="m7 15 4-4 3 2 6-7"></path>
                        <path d="M16 6h4v4"></path>
                    </svg>
                </span>
                <div class="summary-item-copy">
                    <small>Progres</small>
                    <strong>{{ progress }}%</strong>
                    <div class="summary-progress" role="progressbar" aria-label="Progres seserahan" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="progress">
                        <span class="summary-progress-fill" :style="{ width: `${progress}%` }"></span>
                    </div>
                    <span class="summary-item-detail">{{ stats.done }} dari {{ stats.total }} barang selesai</span>
                </div>
            </div>
        </div>

        <label class="data-table-search" data-tour="gifts-search">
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
                aria-label="Cari barang seserahan"
                aria-controls="gift-items-table"
            >
        </label>

        <div class="card data-list" data-infinite-scroll data-tour="gifts-list">
            <div class="table-wrap">
                <InfiniteScroll data="items" as="div" :buffer="200">
                    <table id="gift-items-table" class="responsive-table">
                        <thead>
                            <tr><th>Barang</th><th>Rekomendasi Pembelian</th><th>Kategori</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in filteredItems" :key="item.id" data-infinite-item>
                                <td data-label="Barang">
                                    <div class="budget-row-title">
                                        <i class="budget-color"></i>
                                        <div><strong>{{ item.name }}</strong></div>
                                    </div>
                                </td>
                                <td data-label="Rekomendasi Pembelian">
                                    <button
                                        v-if="item.purchase_links.length"
                                        class="gift-purchase-link"
                                        type="button"
                                        :aria-label="`Lihat ${item.purchase_links.length} tautan pembelian ${item.name}`"
                                        @click="openPurchaseDialog(item)"
                                    >Link pembelian ({{ item.purchase_links.length }}) ↗</button>
                                    <span v-else>—</span>
                                </td>
                                <td data-label="Kategori">{{ item.category }}</td>
                                <td data-label="Estimasi"><strong>{{ formatMoney(item.price) }}</strong></td>
                                <td data-label="Status"><span class="status-badge" :class="item.status">{{ item.status_label }}</span></td>
                                <td data-label="Aksi" class="row-actions">
                                    <div class="row-action-buttons">
                                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(item)">Ubah</button>
                                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(item)">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredItems.length === 0">
                                <td colspan="6">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <span class="table-empty-state-icon" aria-hidden="true">▤</span>
                                        <strong>{{ searchQuery ? 'Data tidak ada' : 'Belum ada barang seserahan' }}</strong>
                                        <p>{{ searchQuery ? 'Tidak ada data yang cocok. Coba kata kunci lain.' : 'Mulai susun daftar seserahan kalian.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <template #next="{ loading, hasMore }">
                        <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                            <span class="page-skeleton-status">Memuat 10 barang berikutnya</span>
                            <div class="infinite-scroll-skeleton" aria-hidden="true">
                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                <span class="page-skeleton-line page-skeleton-short-line"></span>
                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                            </div>
                        </div>
                        <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                            Gulir ke bawah untuk memuat 10 barang berikutnya
                        </div>
                    </template>
                </InfiniteScroll>
            </div>
        </div>

        <dialog ref="formDialog" class="app-dialog resource-edit-dialog" :aria-labelledby="editingItem ? 'edit-gift-item-title' : 'add-gift-item-title'">
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form barang" @click="closeFormDialog">×</button>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">LIST SESERAHAN</p>
                <h2 :id="editingItem ? 'edit-gift-item-title' : 'add-gift-item-title'" class="dialog-title">
                    {{ editingItem ? 'Ubah barang seserahan' : 'Tambah barang seserahan' }}
                </h2>
                <p v-if="!editingItem" class="dialog-desc">Lengkapi detail barang dan tambahkan tautan toko jika dibutuhkan.</p>
                <form class="resource-form" @submit.prevent="submitGift">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="gift-name">Nama barang</label>
                            <input id="gift-name" v-model="giftForm.name" maxlength="255" required @input="giftForm.clearErrors('name')">
                            <small v-if="giftForm.errors.name" class="error">{{ giftForm.errors.name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="gift-category">Kategori</label>
                            <input id="gift-category" v-model="giftForm.category" maxlength="80" required @input="giftForm.clearErrors('category')">
                            <small v-if="giftForm.errors.category" class="error">{{ giftForm.errors.category }}</small>
                        </div>
                        <div class="form-field">
                            <label for="gift-price">Harga (Rupiah)</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="gift-price"
                                    :value="formatCurrency(giftForm.price)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    @input="handleCurrencyInput($event, (digits) => { giftForm.price = digits; giftForm.clearErrors('price'); })"
                                >
                            </span>
                            <small v-if="giftForm.errors.price" class="error">{{ giftForm.errors.price }}</small>
                        </div>
                        <div class="form-field">
                            <label for="gift-status">Status</label>
                            <select id="gift-status" v-model="giftForm.status" required @change="giftForm.clearErrors('status')">
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <small v-if="giftForm.errors.status" class="error">{{ giftForm.errors.status }}</small>
                        </div>
                        <div class="form-field full">
                            <div class="purchase-links-editor">
                                <span class="purchase-links-label">Tautan pembelian</span>
                                <div class="purchase-link-rows">
                                    <div v-for="(_, index) in giftForm.purchase_urls" :key="index" class="purchase-link-row">
                                        <label :for="`gift-purchase-url-${index}`">
                                            <span>URL toko</span>
                                            <input
                                                :id="`gift-purchase-url-${index}`"
                                                v-model="giftForm.purchase_urls[index]"
                                                type="url"
                                                maxlength="2048"
                                                placeholder="https://..."
                                                autocomplete="url"
                                            >
                                        </label>
                                        <button
                                            class="button button-quiet button-small"
                                            type="button"
                                            aria-label="Hapus tautan pembelian"
                                            @click="removePurchaseLink(index)"
                                        >Hapus</button>
                                    </div>
                                </div>
                                <small v-if="giftForm.errors.purchase_urls" class="error">{{ giftForm.errors.purchase_urls }}</small>
                                <small v-for="(message, index) in purchaseUrlErrors" :key="index" class="error">{{ message }}</small>
                                <button
                                    class="button button-quiet button-small purchase-link-add"
                                    type="button"
                                    :disabled="giftForm.purchase_urls.length >= 10"
                                    @click="addPurchaseLink"
                                >＋ Tambah tautan</button>
                                <small>Tambahkan maksimal 10 tautan. Pembeli dapat memilih salah satunya.</small>
                            </div>
                        </div>
                        <div class="form-field full">
                            <label for="gift-note">Catatan</label>
                            <textarea id="gift-note" v-model="giftForm.note" maxlength="10000" @input="giftForm.clearErrors('note')"></textarea>
                            <small v-if="giftForm.errors.note" class="error">{{ giftForm.errors.note }}</small>
                        </div>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closeFormDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="giftForm.processing">
                            {{ giftForm.processing ? 'Menyimpan...' : editingItem ? 'Simpan perubahan' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="purchaseDialog" class="app-dialog gift-purchase-dialog" aria-labelledby="gift-purchase-title">
            <div class="dialog-body">
                <p class="dialog-eyebrow">REKOMENDASI PEMBELIAN</p>
                <h2 id="gift-purchase-title" class="dialog-title">{{ selectedPurchaseItem?.name }}</h2>
                <p class="dialog-desc">Pilih salah satu tautan toko berikut untuk membeli barang ini.</p>
                <div class="gift-purchase-options">
                    <a
                        v-for="(link, index) in selectedPurchaseItem?.purchase_links ?? []"
                        :key="link.url"
                        class="gift-purchase-option"
                        :href="link.url"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <span>Pilihan {{ index + 1 }}</span>
                        <strong>{{ link.host }}</strong>
                        <small>Buka tautan ↗</small>
                    </a>
                </div>
                <div class="dialog-actions">
                    <button class="button button-quiet" type="button" @click="closePurchaseDialog">Tutup</button>
                </div>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-gift-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-gift-title" class="dialog-title">Hapus barang ini?</h2>
                <p class="delete-confirm-message">{{ deletingItem?.name }} akan dihapus dan tidak dapat dipulihkan.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus barang' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="gifts-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
