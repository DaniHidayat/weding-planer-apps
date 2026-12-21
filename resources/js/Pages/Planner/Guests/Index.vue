<script setup lang="ts">
import { Head, InfiniteScroll, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type GuestSide = 'groom' | 'bride';
type GuestCategory = 'teman' | 'kolega' | 'keluarga' | 'tetangga' | 'teman_orang_tua' | 'vip';

type Guest = {
    id: string;
    name: string;
    side: GuestSide;
    side_label: string;
    category: GuestCategory;
    category_label: string;
    pax: number;
    phone: string | null;
    note: string | null;
};

type GuestForm = {
    name: string;
    side: GuestSide;
    category: GuestCategory;
    phone: string;
    pax: string;
    note: string;
};

type ImportFailure = {
    line: number;
    errors: string[];
};

const categoryOptions: Array<{ value: GuestCategory; label: string }> = [
    { value: 'teman', label: 'Teman' },
    { value: 'kolega', label: 'Kolega' },
    { value: 'keluarga', label: 'Keluarga' },
    { value: 'tetangga', label: 'Tetangga' },
    { value: 'teman_orang_tua', label: 'Teman orang tua' },
    { value: 'vip', label: 'VIP' },
];

const props = defineProps<{
    guests: {
        data: Guest[];
    };
    guestsTotal: number;
    filters: {
        q: string;
    };
    stats: {
        total: number;
        pax: number;
        groom_pax: number;
        bride_pax: number;
        categories: Partial<Record<GuestCategory, number>>;
    };
    importFailures: ImportFailure[];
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
        title: 'Selamat datang di Daftar tamu',
        body: 'Halaman ini membantu kalian mencatat undangan dari kedua keluarga dan memperkirakan kapasitas acara. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="guests-add"]',
        title: 'Tambah tamu',
        body: 'Catat nama atau keluarga, sisi mempelai, kategori, jumlah orang, nomor HP, dan catatan.',
    },
    {
        target: '[data-tour="guests-summary"]',
        title: 'Ringkasan tamu',
        body: 'Lihat total undangan serta pembagian jumlah tamu untuk calon pengantin pria dan wanita.',
    },
    {
        target: '[data-tour="guests-categories"]',
        title: 'Jumlah per kategori',
        body: 'Pantau banyaknya tamu di setiap kelompok undangan, seperti keluarga, teman, kolega, atau VIP.',
    },
    {
        target: '[data-tour="guests-tools"]',
        title: 'Cari, impor, dan ekspor',
        body: 'Cari tamu berdasarkan nama atau nomor HP, unduh daftar dalam format CSV, atau impor daftar tamu sekaligus.',
    },
    {
        target: '[data-tour="guests-list"]',
        title: 'Kelola daftar tamu',
        body: 'Gunakan tombol Ubah atau Hapus pada tiap baris untuk memperbarui data tamu.',
    },
];

const createPopover = ref<HTMLDetailsElement | null>(null);
const importPopover = ref<HTMLDetailsElement | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingGuest = ref<Guest | null>(null);
const deletingGuest = ref<Guest | null>(null);
const searchQuery = ref(props.filters.q);

const createForm = useForm<GuestForm>({
    name: '',
    side: 'groom',
    category: 'teman',
    phone: '',
    pax: '1',
    note: '',
});
const editForm = useForm<GuestForm>({
    name: '',
    side: 'groom',
    category: 'teman',
    phone: '',
    pax: '1',
    note: '',
});
const importForm = useForm<{ file: File | null }>({
    file: null,
});
const deleteForm = useForm({});

const categoryStats = computed(() => categoryOptions.map((category) => ({
    ...category,
    pax: props.stats.categories[category.value] ?? 0,
})));

function queryString(params: Record<string, string | undefined>): string {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value) {
            query.set(key, value);
        }
    });

    const serialized = query.toString();
    return serialized ? `?${serialized}` : '';
}

function resourceUrl(path: string): string {
    return `${path}${queryString({ q: props.filters.q })}`;
}

function resetGuestForm(form: typeof createForm): void {
    form.defaults({
        name: '',
        side: 'groom',
        category: 'teman',
        phone: '',
        pax: '1',
        note: '',
    });
    form.reset();
    form.clearErrors();
}

function handleCreatePopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (!(details instanceof HTMLDetailsElement) || !details.open || createForm.hasErrors) {
        return;
    }

    resetGuestForm(createForm);
}

function closeCreatePopover(): void {
    if (createPopover.value) {
        createPopover.value.open = false;
    }
    resetGuestForm(createForm);
}

function submitCreate(): void {
    createForm.post(resourceUrl('/planner/guests'), {
        preserveScroll: true,
        onSuccess: closeCreatePopover,
    });
}

function setImportFile(event: Event): void {
    const input = event.currentTarget;
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    importForm.file = input.files?.[0] ?? null;
    importForm.clearErrors('file');
}

function resetImportForm(): void {
    importForm.reset();
    importForm.clearErrors();
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function handleImportPopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (!(details instanceof HTMLDetailsElement) || !details.open || importForm.hasErrors) {
        return;
    }

    resetImportForm();
}

function closeImportPopover(): void {
    if (importPopover.value) {
        importPopover.value.open = false;
    }
    resetImportForm();
}

function submitImport(): void {
    if (!importForm.file) {
        importForm.setError('file', 'Pilih file CSV terlebih dahulu.');
        return;
    }

    importForm.post('/planner/guests/import', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: resetImportForm,
    });
}

function searchGuests(): void {
    router.get('/guests', {
        q: searchQuery.value.trim() || undefined,
    }, {
        preserveScroll: true,
        reset: ['guests'],
    });
}

function openEditDialog(guest: Guest): void {
    editingGuest.value = guest;
    editForm.defaults({
        name: guest.name,
        side: guest.side,
        category: guest.category,
        phone: guest.phone ?? '',
        pax: String(guest.pax),
        note: guest.note ?? '',
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingGuest.value = null;
    resetGuestForm(editForm);
}

function submitEdit(): void {
    if (!editingGuest.value) {
        return;
    }

    editForm.patch(resourceUrl(`/planner/guests/${editingGuest.value.id}`), {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(guest: Guest): void {
    deletingGuest.value = guest;
    deleteForm.clearErrors();
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    deletingGuest.value = null;
    deleteForm.clearErrors();
}

function confirmDelete(): void {
    if (!deletingGuest.value || deleteForm.processing) {
        return;
    }

    deleteForm.delete(resourceUrl(`/planner/guests/${deletingGuest.value.id}`), {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}
</script>

<template>
    <Head title="Daftar tamu - Bismillah Nikah" />

    <AppLayout active-page="guests" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Daftar tamu</h1>
                <p class="page-subtitle">Hitung undangan dari kedua keluarga dan rencanakan kapasitas acara.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <details ref="createPopover" class="inline-form" data-tour="guests-add" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary">＋ Tambah tamu</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah tamu</strong>
                                <button class="icon-button dialog-close" type="button" aria-label="Tutup form" @click="closeCreatePopover">×</button>
                            </div>
                            <div class="form-grid">
                                <div class="form-field full">
                                    <label for="new-guest-name">Nama / keluarga</label>
                                    <input id="new-guest-name" v-model="createForm.name" maxlength="255" required @input="createForm.clearErrors('name')">
                                    <small v-if="createForm.errors.name" class="error">{{ createForm.errors.name }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-guest-side">Sisi mempelai</label>
                                    <select id="new-guest-side" v-model="createForm.side" required @change="createForm.clearErrors('side')">
                                        <option value="groom">{{ wedding.groom_name }}</option>
                                        <option value="bride">{{ wedding.bride_name }}</option>
                                    </select>
                                    <small v-if="createForm.errors.side" class="error">{{ createForm.errors.side }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-guest-category">Kategori</label>
                                    <select id="new-guest-category" v-model="createForm.category" required @change="createForm.clearErrors('category')">
                                        <option v-for="category in categoryOptions" :key="category.value" :value="category.value">{{ category.label }}</option>
                                    </select>
                                    <small v-if="createForm.errors.category" class="error">{{ createForm.errors.category }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-guest-pax">Jumlah orang</label>
                                    <input id="new-guest-pax" v-model="createForm.pax" type="number" min="1" max="1000" required @input="createForm.clearErrors('pax')">
                                    <small v-if="createForm.errors.pax" class="error">{{ createForm.errors.pax }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-guest-phone">Nomor HP</label>
                                    <input id="new-guest-phone" v-model="createForm.phone" type="tel" maxlength="24" @input="createForm.clearErrors('phone')">
                                    <small v-if="createForm.errors.phone" class="error">{{ createForm.errors.phone }}</small>
                                </div>
                                <div class="form-field full">
                                    <label for="new-guest-note">Catatan</label>
                                    <textarea id="new-guest-note" v-model="createForm.note" maxlength="10000" @input="createForm.clearErrors('note')"></textarea>
                                    <small v-if="createForm.errors.note" class="error">{{ createForm.errors.note }}</small>
                                </div>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" @click="closeCreatePopover">Batal</button>
                                <button class="button button-primary" type="submit" :disabled="createForm.processing">
                                    {{ createForm.processing ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <div class="guest-summary" data-tour="guests-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Total undangan</small><strong>{{ stats.pax }} orang</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="7" r="4"></circle>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Sisi {{ wedding.groom_name }}</small><strong>{{ stats.groom_pax }} orang</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon progress" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="5.5" r="3.5"></circle>
                        <path d="m9 9.5-3 11.5h12L15 9.5M9 10l3 3 3-3"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Sisi {{ wedding.bride_name }}</small><strong>{{ stats.bride_pax }} orang</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon next" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                        <path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Kelompok tamu</small><strong>{{ stats.total }}</strong></div>
            </div>
        </div>

        <div class="section-head">
            <h2 class="section-title">Jumlah per kategori</h2>
            <span class="small muted">Dihitung dari jumlah orang tiap undangan</span>
        </div>
        <div class="guest-category-grid" data-tour="guests-categories">
            <div v-for="category in categoryStats" :key="category.value" class="card guest-category">
                <div>{{ category.label }}<strong>{{ category.pax }}</strong></div>
            </div>
        </div>

        <div class="toolbar guest-toolbar" data-tour="guests-tools">
            <form class="toolbar-left guest-search-form" @submit.prevent="searchGuests">
                <label class="form-field">
                    <span class="tiny-label">CARI TAMU</span>
                    <input v-model="searchQuery" type="search" maxlength="100" placeholder="Nama atau nomor HP">
                </label>
                <button class="button button-quiet button-small" type="submit">Cari</button>
            </form>
            <div class="toolbar-right">
                <a class="button button-quiet button-small" href="/api/v1/guests/export">⇩ Ekspor CSV</a>
                <details ref="importPopover" class="inline-form" @toggle="handleImportPopoverToggle">
                    <summary class="button button-quiet button-small">⇧ Impor CSV</summary>
                    <div class="form-popover">
                        <p class="small muted">Kolom CSV: Nama, sisi (groom/bride), kategori (teman/kolega/keluarga/tetangga/teman_orang_tua/vip), nomor HP, jumlah orang, catatan. Maksimal 1.000 baris tamu dan ukuran file 5 MB.</p>
                        <form class="resource-form" @submit.prevent="submitImport">
                            <div class="form-field">
                                <label for="guest-csv-file">Pilih file CSV</label>
                                <input
                                    id="guest-csv-file"
                                    ref="fileInput"
                                    type="file"
                                    accept=".csv,text/csv"
                                    required
                                    @change="setImportFile"
                                >
                                <small v-if="importForm.errors.file" class="error">{{ importForm.errors.file }}</small>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" @click="closeImportPopover">Batal</button>
                                <button class="button button-primary" type="submit" :disabled="importForm.processing">
                                    {{ importForm.processing ? 'Mengimpor...' : 'Impor data' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <div v-if="importFailures.length" class="budget-warning" role="status" aria-live="polite">
            <span>!</span>
            <div>
                Beberapa baris CSV tidak dapat diimpor:
                <ul>
                    <li v-for="failure in importFailures" :key="failure.line">
                        Baris {{ failure.line }}: {{ failure.errors.join(', ') }}
                    </li>
                </ul>
            </div>
        </div>

        <div class="card data-list guest-list" data-infinite-scroll data-tour="guests-list">
            <div class="table-wrap">
                <InfiniteScroll data="guests" as="div" :buffer="200">
                    <table class="responsive-table">
                        <thead>
                            <tr><th>Nama / keluarga</th><th>Sisi</th><th>Kategori</th><th>Jumlah</th><th>Nomor HP</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="guest in guests.data" :key="guest.id" data-infinite-item>
                                <td data-label="Nama tamu"><strong>{{ guest.name }}</strong></td>
                                <td data-label="Sisi">{{ guest.side_label }}</td>
                                <td data-label="Kategori">{{ guest.category_label }}</td>
                                <td data-label="Jumlah orang"><strong>{{ guest.pax }} orang</strong></td>
                                <td data-label="Kontak">{{ guest.phone || '—' }}</td>
                                <td data-label="Aksi" class="row-actions">
                                    <div class="row-action-buttons">
                                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(guest)">Ubah</button>
                                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(guest)">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="guests.data.length === 0">
                                <td colspan="6">
                                    <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                        <span class="table-empty-state-icon" aria-hidden="true">▤</span>
                                        <strong>{{ filters.q ? 'Data tidak ada' : 'Belum ada tamu' }}</strong>
                                        <p>{{ filters.q ? 'Tidak ada tamu yang cocok. Coba ubah kata kunci.' : 'Tambahkan nama atau keluarga untuk mulai menyusun daftar tamu.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <template #next="{ loading, hasMore }">
                        <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                            <span class="page-skeleton-status">Memuat tamu berikutnya</span>
                            <div class="infinite-scroll-skeleton" aria-hidden="true">
                                <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                <span class="page-skeleton-line page-skeleton-short-line"></span>
                                <span class="page-skeleton-line page-skeleton-long-line"></span>
                            </div>
                        </div>
                        <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                            Gulir ke bawah untuk memuat 10 tamu berikutnya
                        </div>
                    </template>
                </InfiniteScroll>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog resource-edit-dialog" aria-labelledby="edit-guest-title">
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form ubah tamu" @click="closeEditDialog">×</button>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">DAFTAR TAMU</p>
                <h2 id="edit-guest-title" class="dialog-title">Ubah tamu</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="edit-guest-name">Nama / keluarga</label>
                            <input id="edit-guest-name" v-model="editForm.name" maxlength="255" required @input="editForm.clearErrors('name')">
                            <small v-if="editForm.errors.name" class="error">{{ editForm.errors.name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-guest-side">Sisi mempelai</label>
                            <select id="edit-guest-side" v-model="editForm.side" required @change="editForm.clearErrors('side')">
                                <option value="groom">{{ wedding.groom_name }}</option>
                                <option value="bride">{{ wedding.bride_name }}</option>
                            </select>
                            <small v-if="editForm.errors.side" class="error">{{ editForm.errors.side }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-guest-category">Kategori</label>
                            <select id="edit-guest-category" v-model="editForm.category" required @change="editForm.clearErrors('category')">
                                <option v-for="category in categoryOptions" :key="category.value" :value="category.value">{{ category.label }}</option>
                            </select>
                            <small v-if="editForm.errors.category" class="error">{{ editForm.errors.category }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-guest-pax">Jumlah orang</label>
                            <input id="edit-guest-pax" v-model="editForm.pax" type="number" min="1" max="1000" required @input="editForm.clearErrors('pax')">
                            <small v-if="editForm.errors.pax" class="error">{{ editForm.errors.pax }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-guest-phone">Nomor HP</label>
                            <input id="edit-guest-phone" v-model="editForm.phone" type="tel" maxlength="24" @input="editForm.clearErrors('phone')">
                            <small v-if="editForm.errors.phone" class="error">{{ editForm.errors.phone }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-guest-note">Catatan</label>
                            <textarea id="edit-guest-note" v-model="editForm.note" maxlength="10000" @input="editForm.clearErrors('note')"></textarea>
                            <small v-if="editForm.errors.note" class="error">{{ editForm.errors.note }}</small>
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

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-guest-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-guest-title" class="dialog-title">Hapus tamu ini?</h2>
                <p class="delete-confirm-message">{{ deletingGuest?.name }} akan dihapus dan tidak dapat dipulihkan.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus tamu' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="guests-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
