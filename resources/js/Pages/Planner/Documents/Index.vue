<script setup lang="ts">
import { Head, InfiniteScroll, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';
import { formatCurrency, handleCurrencyInput } from '../../../currencyInput';

type DocumentStatus = 'todo' | 'in_progress' | 'done';

type AdminDocument = {
    id: string;
    name: string;
    status: DocumentStatus;
    status_label: string;
    amount: number | null;
    note: string | null;
};

type DocumentForm = {
    name: string;
    status: DocumentStatus;
    amount: string;
    note: string;
};

const props = defineProps<{
    items: {
        data: AdminDocument[];
    };
    itemsTotal: number;
    stats: {
        total: number;
        amount: number;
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
        title: 'Selamat datang di List administrasi',
        body: 'Halaman ini membantu kalian menyiapkan dokumen penting menjelang pernikahan. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="documents-add"]',
        title: 'Tambah dokumen',
        body: 'Catat nama dokumen, status pengerjaan, estimasi biaya, dan catatan tambahan.',
    },
    {
        target: '[data-tour="documents-summary"]',
        title: 'Ringkasan administrasi',
        body: 'Pantau jumlah dokumen yang sudah siap, yang belum selesai, persentase progres, dan estimasi biaya.',
    },
    {
        target: '[data-tour="documents-list"]',
        title: 'Checklist dokumen',
        body: 'Klik kotak centang untuk menandai dokumen selesai atau belum. Gunakan tombol Ubah untuk memperbarui catatan dan biaya, serta Hapus untuk membuang dokumen yang tidak diperlukan.',
    },
    {
        target: '[data-tour="documents-guide"]',
        title: 'Panduan persiapan dokumen',
        body: 'Bagian ini berisi panduan singkat urutan pengurusan dokumen nikah dan persyaratan umumnya.',
    },
];

const statusOptions: Array<{ value: DocumentStatus; label: string }> = [
    { value: 'todo', label: 'Belum' },
    { value: 'in_progress', label: 'Proses' },
    { value: 'done', label: 'Selesai' },
];

const formDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingItem = ref<AdminDocument | null>(null);
const deletingItem = ref<AdminDocument | null>(null);
const pendingDocumentId = ref<string | null>(null);

const documentForm = useForm<DocumentForm>({
    name: '',
    status: 'todo',
    amount: '',
    note: '',
});
const deleteForm = useForm({});

const progress = computed(() => props.stats.total
    ? Math.round(props.stats.done / props.stats.total * 100)
    : 0);

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function resetDocumentForm(): void {
    documentForm.defaults({
        name: '',
        status: 'todo',
        amount: '',
        note: '',
    });
    documentForm.reset();
    documentForm.clearErrors();
}

function openCreateDialog(): void {
    editingItem.value = null;
    resetDocumentForm();
    void nextTick(() => formDialog.value?.showModal());
}

function openEditDialog(item: AdminDocument): void {
    editingItem.value = item;
    documentForm.defaults({
        name: item.name,
        status: item.status,
        amount: item.amount === null ? '' : String(item.amount),
        note: item.note ?? '',
    });
    documentForm.reset();
    documentForm.clearErrors();
    void nextTick(() => formDialog.value?.showModal());
}

function closeFormDialog(): void {
    formDialog.value?.close();
    editingItem.value = null;
    resetDocumentForm();
}

function submitDocument(): void {
    const options = {
        preserveScroll: true,
        onSuccess: closeFormDialog,
    };

    if (editingItem.value) {
        documentForm.patch(`/planner/admin-documents/${editingItem.value.id}`, options);
        return;
    }

    documentForm.post('/planner/admin-documents', options);
}

function openDeleteDialog(item: AdminDocument): void {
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

    deleteForm.delete(`/planner/admin-documents/${deletingItem.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}

function toggleDocument(item: AdminDocument): void {
    if (pendingDocumentId.value !== null) {
        return;
    }

    pendingDocumentId.value = item.id;
    router.patch(`/planner/admin-documents/${item.id}`, {
        status: item.status === 'done' ? 'todo' : 'done',
    }, {
        preserveScroll: true,
        reset: ['items'],
        onFinish: () => {
            pendingDocumentId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Administrasi - Bismillah Nikah" />

    <AppLayout active-page="documents" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>List administrasi</h1>
                <p class="page-subtitle">Checklist dokumen penting, agar urusan menjelang hari-H lebih tenang.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button class="button button-primary" type="button" data-tour="documents-add" @click="openCreateDialog">＋ Tambah dokumen</button>
            </div>
        </div>

        <div class="summary-strip" data-tour="documents-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon completed" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 3h7l4 4v14H7z"></path>
                        <path d="M14 3v5h5M9 14l2 2 4-4"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Dokumen siap</small><strong>{{ stats.done }} / {{ stats.total }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon progress" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="4" width="14" height="17" rx="2"></rect>
                        <path d="M9 8h6M9 12h3"></path>
                        <circle cx="16" cy="16" r="3"></circle>
                        <path d="M16 14.5V16l1 1"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Belum selesai</small><strong>{{ stats.total - stats.done }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 3v9h9"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Progres</small><strong>{{ progress }}%</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon purchased" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="6" width="18" height="14" rx="2"></rect>
                        <path d="M3 10h18M7 6V4h10v2"></path>
                        <circle cx="16" cy="15" r="1"></circle>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Estimasi biaya</small><strong>{{ formatMoney(stats.amount) }}</strong></div>
            </div>
        </div>

        <section class="card checklist" data-infinite-scroll data-tour="documents-list">
            <InfiniteScroll data="items" as="div" :buffer="200">
                <div
                    v-for="item in items.data"
                    :key="item.id"
                    class="checklist-row"
                    data-infinite-item
                >
                    <button
                        type="button"
                        class="task-check"
                        :class="{ checked: item.status === 'done' }"
                        role="checkbox"
                        :aria-checked="item.status === 'done'"
                        :aria-busy="pendingDocumentId === item.id"
                        :aria-label="item.status === 'done' ? `Tandai belum selesai: ${item.name}` : `Tandai selesai: ${item.name}`"
                        :disabled="pendingDocumentId !== null"
                        @click="toggleDocument(item)"
                    >
                        <span v-if="pendingDocumentId === item.id" class="timeline-checkbox-spinner" aria-hidden="true"></span>
                        <span v-else aria-hidden="true">{{ item.status === 'done' ? '✓' : '' }}</span>
                    </button>
                    <div class="checklist-copy">
                        <strong>{{ item.name }}</strong>
                        <small>{{ item.note || 'Tambahkan catatan atau biaya jika diperlukan.' }}</small>
                    </div>
                    <span v-if="item.amount" class="checklist-meta">{{ formatMoney(item.amount) }}</span>
                    <div class="row-actions row-action-buttons">
                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(item)">Ubah</button>
                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(item)">Hapus</button>
                    </div>
                </div>
                <div v-if="items.data.length === 0" class="empty-state">
                    <strong>Belum ada dokumen</strong>
                    <p>Tambahkan checklist dokumen yang diperlukan.</p>
                </div>
                <template #next="{ loading, hasMore }">
                    <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                        <span class="page-skeleton-status">Memuat 10 dokumen berikutnya</span>
                        <div class="infinite-scroll-skeleton" aria-hidden="true">
                            <span class="page-skeleton-line page-skeleton-medium-line"></span>
                            <span class="page-skeleton-line page-skeleton-short-line"></span>
                            <span class="page-skeleton-line page-skeleton-long-line"></span>
                        </div>
                    </div>
                    <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                        Gulir ke bawah untuk memuat 10 dokumen berikutnya
                    </div>
                </template>
            </InfiniteScroll>
        </section>

        <details class="card accordion" data-tour="documents-guide">
            <summary>Panduan singkat persiapan dokumen nikah</summary>
            <p>Mulai dari RT/RW dan kelurahan untuk memperoleh surat pengantar (N1, N2, N4), lalu siapkan KTP, Kartu Keluarga, akta kelahiran, dan pas foto. Persyaratan dapat berbeda antarwilayah; konfirmasi langsung ke KUA setempat.</p>
        </details>

        <dialog
            ref="formDialog"
            class="app-dialog resource-edit-dialog"
            :aria-labelledby="editingItem ? 'edit-admin-document-title' : 'add-admin-document-title'"
        >
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form dokumen" @click="closeFormDialog">×</button>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">ADMINISTRASI</p>
                <h2
                    :id="editingItem ? 'edit-admin-document-title' : 'add-admin-document-title'"
                    class="dialog-title"
                >{{ editingItem ? 'Ubah dokumen' : 'Tambah dokumen' }}</h2>
                <form class="resource-form" @submit.prevent="submitDocument">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="admin-document-name">Nama dokumen</label>
                            <input
                                id="admin-document-name"
                                v-model="documentForm.name"
                                maxlength="255"
                                required
                                @input="documentForm.clearErrors('name')"
                            >
                            <small v-if="documentForm.errors.name" class="error">{{ documentForm.errors.name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="admin-document-status">Status</label>
                            <select
                                id="admin-document-status"
                                v-model="documentForm.status"
                                required
                                @change="documentForm.clearErrors('status')"
                            >
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <small v-if="documentForm.errors.status" class="error">{{ documentForm.errors.status }}</small>
                        </div>
                        <div class="form-field">
                            <label for="admin-document-amount">Biaya (Rupiah)</label>
                            <span class="currency-input-wrap">
                                <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                                <input
                                    id="admin-document-amount"
                                    :value="formatCurrency(documentForm.amount)"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    @input="handleCurrencyInput($event, (digits) => { documentForm.amount = digits; documentForm.clearErrors('amount'); })"
                                >
                            </span>
                            <small v-if="documentForm.errors.amount" class="error">{{ documentForm.errors.amount }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="admin-document-note">Catatan</label>
                            <textarea
                                id="admin-document-note"
                                v-model="documentForm.note"
                                maxlength="10000"
                                @input="documentForm.clearErrors('note')"
                            ></textarea>
                            <small v-if="documentForm.errors.note" class="error">{{ documentForm.errors.note }}</small>
                        </div>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closeFormDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="documentForm.processing">
                            {{ documentForm.processing ? 'Menyimpan...' : editingItem ? 'Simpan perubahan' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-admin-document-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-admin-document-title" class="dialog-title">Hapus dokumen ini?</h2>
                <p class="delete-confirm-message">{{ deletingItem?.name }} akan dihapus dan tidak dapat dipulihkan.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus dokumen' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="documents-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
