<script setup lang="ts">
import type { InfiniteScrollRef } from '@inertiajs/core';
import { Head, InfiniteScroll, Link, useForm } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type EventType = 'lamaran' | 'akad_resepsi';

type RundownItem = {
    id: string;
    event_type: EventType;
    start_time: string | null;
    end_time: string | null;
    title: string;
    pic: string | null;
    description: string | null;
    is_done: boolean;
};

type RundownForm = {
    event_type: EventType;
    start_time: string;
    end_time: string;
    title: string;
    pic: string;
    description: string;
    is_done: boolean;
};

const props = defineProps<{
    items: {
        data: RundownItem[];
    };
    itemsTotal: number;
    filters: {
        event: EventType;
        mode: 'normal' | 'hari-h';
    };
    stats: {
        total: number;
        done: number;
        people: number;
    };
    nextItem: {
        title: string;
        start_time: string | null;
        pic: string | null;
    } | null;
    wedding: {
        bride_name: string;
        groom_name: string;
        wedding_date_label: string;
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
        title: 'Selamat datang di Rundown acara',
        body: 'Halaman ini membantu kalian menyusun alur acara yang jelas untuk keluarga, MC, dan vendor. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="rundown-export"]',
        title: 'Ekspor PDF',
        body: 'Unduh rundown yang siap dicetak atau dibagikan kepada keluarga, MC, dan vendor.',
    },
    {
        target: '[data-tour="rundown-mode"]',
        title: 'Mode Hari-H',
        body: 'Beralih ke tampilan ringkas yang menyorot susunan berikutnya saat acara berlangsung. Kembali ke Mode pengaturan untuk mengubah detail acara.',
    },
    {
        target: '[data-tour="rundown-tabs"]',
        title: 'Pilih acara',
        body: 'Pisahkan susunan acara untuk Lamaran dan Akad & resepsi.',
    },
    {
        target: '[data-tour="rundown-summary"]',
        title: 'Ringkasan acara',
        body: 'Pantau jumlah susunan, yang sudah selesai, yang belum dimulai, dan jumlah PIC yang terlibat.',
    },
    {
        target: '[data-tour="rundown-add"]',
        title: 'Tambah susunan',
        body: 'Catat nama susunan, acara, waktu mulai dan selesai, penanggung jawab, serta catatan.',
    },
    {
        target: '[data-tour="rundown-list"]',
        title: 'Kelola susunan acara',
        body: 'Gunakan tombol Ubah untuk memperbarui waktu, PIC, catatan, atau status selesai, dan Hapus untuk membuang susunan.',
    },
];

const createPopover = ref<HTMLDetailsElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const infiniteScroll = ref<InfiniteScrollRef | null>(null);
const editingItem = ref<RundownItem | null>(null);
const deletingItem = ref<RundownItem | null>(null);
const isPrinting = ref(false);
const printError = ref<string | null>(null);

function emptyForm(): RundownForm {
    return {
        event_type: props.filters.event,
        start_time: '',
        end_time: '',
        title: '',
        pic: '',
        description: '',
        is_done: false,
    };
}

const createForm = useForm<RundownForm>(emptyForm());
const editForm = useForm<RundownForm>(emptyForm());
const deleteForm = useForm({});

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

function rundownUrl(path: string): string {
    return `${path}${queryString({
        event: props.filters.event,
        mode: props.filters.mode === 'hari-h' ? 'hari-h' : undefined,
    })}`;
}

function resetForm(form: typeof createForm): void {
    form.defaults(emptyForm());
    form.reset();
    form.clearErrors();
}

function handleCreatePopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (details instanceof HTMLDetailsElement && details.open && !createForm.hasErrors) {
        resetForm(createForm);
    }
}

function closeCreatePopover(): void {
    if (createPopover.value) {
        createPopover.value.open = false;
    }
    resetForm(createForm);
}

function submitCreate(): void {
    createForm.post(rundownUrl('/planner/rundown-items'), {
        preserveScroll: true,
        onSuccess: closeCreatePopover,
    });
}

function openEditDialog(item: RundownItem): void {
    editingItem.value = item;
    editForm.defaults({
        event_type: item.event_type,
        start_time: item.start_time ?? '',
        end_time: item.end_time ?? '',
        title: item.title,
        pic: item.pic ?? '',
        description: item.description ?? '',
        is_done: item.is_done,
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingItem.value = null;
    resetForm(editForm);
}

function submitEdit(): void {
    if (!editingItem.value) {
        return;
    }

    editForm.patch(rundownUrl(`/planner/rundown-items/${editingItem.value.id}`), {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(item: RundownItem): void {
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

    deleteForm.delete(rundownUrl(`/planner/rundown-items/${deletingItem.value.id}`), {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}

async function exportPdf(): Promise<void> {
    printError.value = null;
    isPrinting.value = true;

    try {
        const list = infiniteScroll.value;
        while (list?.hasNext()) {
            const previousCount = props.items.data.length;
            await new Promise<void>((resolve) => {
                list.fetchNext({ onFinish: () => resolve() });
            });
            await nextTick();

            if (props.items.data.length === previousCount && list.hasNext()) {
                throw new Error('Rundown berikutnya tidak berhasil dimuat.');
            }
        }

        window.print();
    } catch {
        printError.value = 'Seluruh susunan belum berhasil dimuat. Periksa koneksi lalu coba ekspor lagi.';
    } finally {
        isPrinting.value = false;
    }
}

onMounted(() => {
    document.body.classList.add('rundown-print-mode');
});

onBeforeUnmount(() => {
    document.body.classList.remove('rundown-print-mode');
});
</script>

<template>
    <Head title="Rundown acara - Bismillah Nikah" />

    <AppLayout active-page="rundown" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Rundown acara</h1>
                <p class="page-subtitle">Susun alur acara dengan jelas untuk keluarga, MC, dan vendor.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button class="button button-quiet" type="button" data-tour="rundown-export" :disabled="isPrinting" @click="exportPdf">
                    {{ isPrinting ? 'Menyiapkan PDF...' : 'Ekspor PDF' }}
                </button>
                <Link
                    class="button button-quiet"
                    data-tour="rundown-mode"
                    :href="`/rundown${queryString({
                        event: filters.event,
                        mode: filters.mode === 'hari-h' ? undefined : 'hari-h',
                    })}`"
                    preserve-scroll
                >
                    {{ filters.mode === 'hari-h' ? 'Mode pengaturan' : 'Mode Hari-H' }}
                </Link>
                <details ref="createPopover" class="inline-form" data-tour="rundown-add" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary">＋ Tambah susunan</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah susunan</strong>
                                <button class="icon-button dialog-close" type="button" aria-label="Tutup form" @click="closeCreatePopover">×</button>
                            </div>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="new-rundown-event">Acara</label>
                                    <select id="new-rundown-event" v-model="createForm.event_type" @change="createForm.clearErrors('event_type')">
                                        <option value="lamaran">Lamaran</option>
                                        <option value="akad_resepsi">Akad &amp; resepsi</option>
                                    </select>
                                    <small v-if="createForm.errors.event_type" class="error">{{ createForm.errors.event_type }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-rundown-title">Nama susunan</label>
                                    <input id="new-rundown-title" v-model="createForm.title" maxlength="255" required @input="createForm.clearErrors('title')">
                                    <small v-if="createForm.errors.title" class="error">{{ createForm.errors.title }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-rundown-start">Mulai</label>
                                    <input id="new-rundown-start" v-model="createForm.start_time" type="time" @input="createForm.clearErrors('start_time')">
                                    <small v-if="createForm.errors.start_time" class="error">{{ createForm.errors.start_time }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-rundown-end">Selesai</label>
                                    <input id="new-rundown-end" v-model="createForm.end_time" type="time" @input="createForm.clearErrors('end_time')">
                                    <small v-if="createForm.errors.end_time" class="error">{{ createForm.errors.end_time }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-rundown-pic">Penanggung jawab</label>
                                    <input id="new-rundown-pic" v-model="createForm.pic" maxlength="255" @input="createForm.clearErrors('pic')">
                                    <small v-if="createForm.errors.pic" class="error">{{ createForm.errors.pic }}</small>
                                </div>
                                <div class="form-field full">
                                    <label for="new-rundown-description">Catatan</label>
                                    <textarea id="new-rundown-description" v-model="createForm.description" maxlength="10000" @input="createForm.clearErrors('description')"></textarea>
                                    <small v-if="createForm.errors.description" class="error">{{ createForm.errors.description }}</small>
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

        <header class="rundown-print-heading">
            <p>BISMILLAH NIKAH</p>
            <h1>Rundown {{ filters.event === 'lamaran' ? 'Lamaran' : 'Akad & resepsi' }}</h1>
            <strong>{{ wedding.bride_name }} &amp; {{ wedding.groom_name }}</strong>
            <span>{{ wedding.wedding_date_label }}</span>
        </header>

        <nav class="event-tabs" aria-label="Pilih acara" data-tour="rundown-tabs">
            <Link class="event-tab" :class="{ active: filters.event === 'lamaran' }" href="/rundown?event=lamaran">Lamaran</Link>
            <Link class="event-tab" :class="{ active: filters.event === 'akad_resepsi' }" href="/rundown?event=akad_resepsi">Akad &amp; resepsi</Link>
        </nav>

        <div class="summary-strip" data-tour="rundown-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">▤</span>
                <div class="summary-item-copy"><small>Jumlah susunan</small><strong>{{ stats.total }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">✓</span>
                <div class="summary-item-copy"><small>Selesai</small><strong>{{ stats.done }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">◷</span>
                <div class="summary-item-copy"><small>Belum dimulai</small><strong>{{ stats.total - stats.done }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">♙</span>
                <div class="summary-item-copy"><small>PIC terlibat</small><strong>{{ stats.people }}</strong></div>
            </div>
        </div>

        <div v-if="filters.mode === 'hari-h'" class="welcome-note">
            <div>
                <strong>
                    {{ nextItem
                        ? `Berikutnya: ${nextItem.start_time ? `${nextItem.start_time} — ` : ''}${nextItem.title}`
                        : 'Semua susunan acara telah selesai.' }}
                </strong>
                <p>{{ nextItem ? `Penanggung jawab: ${nextItem.pic || 'Belum ditentukan'}` : 'Terima kasih sudah menyiapkan hari istimewa ini.' }}</p>
            </div>
            <span>◷</span>
        </div>

        <InfiniteScroll ref="infiniteScroll" data="items" as="section" class="card rundown-print-list" data-tour="rundown-list" :buffer="200">
            <template #default>
                <div v-for="item in items.data" :key="item.id" class="run-item" data-infinite-item>
                    <div class="run-time">
                        {{ item.start_time || '—' }}<template v-if="item.end_time">–{{ item.end_time }}</template>
                    </div>
                    <div class="run-line"></div>
                    <div class="run-copy">
                        <strong>{{ item.title }}</strong>
                        <small>{{ item.pic || 'PIC belum ditentukan' }}{{ item.description ? ` · ${item.description}` : '' }}</small>
                    </div>
                    <div class="table-actions row-actions">
                        <span class="status-badge" :class="item.is_done ? 'done' : 'todo'">
                            {{ item.is_done ? 'Selesai' : 'Belum' }}
                        </span>
                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(item)">Ubah</button>
                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(item)">Hapus</button>
                    </div>
                </div>
                <div v-if="items.data.length === 0" class="empty-state">
                    <strong>Belum ada susunan acara</strong>
                    <p>Tambahkan item pertama untuk mulai menyusun rundown.</p>
                </div>
            </template>
            <template #next="{ loading, hasMore }">
                <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                    <span class="page-skeleton-status">Memuat susunan berikutnya</span>
                    <div class="infinite-scroll-skeleton" aria-hidden="true">
                        <span class="page-skeleton-line page-skeleton-medium-line"></span>
                        <span class="page-skeleton-line page-skeleton-short-line"></span>
                        <span class="page-skeleton-line page-skeleton-long-line"></span>
                    </div>
                </div>
                <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                    Gulir ke bawah untuk memuat susunan berikutnya
                </div>
            </template>
        </InfiniteScroll>

        <div class="welcome-note">
            <div>
                <strong>{{ stats.done }} dari {{ stats.total }} susunan selesai</strong>
                <p>Gunakan checklist ini saat gladi atau pada hari acara.</p>
            </div>
            <span>☷</span>
        </div>

        <p v-if="printError" class="error" role="alert">{{ printError }}</p>

        <dialog ref="editDialog" class="app-dialog resource-edit-dialog" aria-labelledby="edit-rundown-title">
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form ubah susunan" @click="closeEditDialog">×</button>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">RUNDOWN ACARA</p>
                <h2 id="edit-rundown-title" class="dialog-title">Ubah susunan</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="edit-rundown-event">Acara</label>
                            <select id="edit-rundown-event" v-model="editForm.event_type" @change="editForm.clearErrors('event_type')">
                                <option value="lamaran">Lamaran</option>
                                <option value="akad_resepsi">Akad &amp; resepsi</option>
                            </select>
                            <small v-if="editForm.errors.event_type" class="error">{{ editForm.errors.event_type }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-rundown-title">Nama susunan</label>
                            <input id="edit-rundown-title" v-model="editForm.title" maxlength="255" required @input="editForm.clearErrors('title')">
                            <small v-if="editForm.errors.title" class="error">{{ editForm.errors.title }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-rundown-start">Mulai</label>
                            <input id="edit-rundown-start" v-model="editForm.start_time" type="time" @input="editForm.clearErrors('start_time')">
                            <small v-if="editForm.errors.start_time" class="error">{{ editForm.errors.start_time }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-rundown-end">Selesai</label>
                            <input id="edit-rundown-end" v-model="editForm.end_time" type="time" @input="editForm.clearErrors('end_time')">
                            <small v-if="editForm.errors.end_time" class="error">{{ editForm.errors.end_time }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-rundown-pic">Penanggung jawab</label>
                            <input id="edit-rundown-pic" v-model="editForm.pic" maxlength="255" @input="editForm.clearErrors('pic')">
                            <small v-if="editForm.errors.pic" class="error">{{ editForm.errors.pic }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-rundown-status">Status</label>
                            <select id="edit-rundown-status" v-model="editForm.is_done" @change="editForm.clearErrors('is_done')">
                                <option :value="false">Belum selesai</option>
                                <option :value="true">Selesai</option>
                            </select>
                            <small v-if="editForm.errors.is_done" class="error">{{ editForm.errors.is_done }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-rundown-description">Catatan</label>
                            <textarea id="edit-rundown-description" v-model="editForm.description" maxlength="10000" @input="editForm.clearErrors('description')"></textarea>
                            <small v-if="editForm.errors.description" class="error">{{ editForm.errors.description }}</small>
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

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-rundown-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-rundown-title" class="dialog-title">Hapus susunan ini?</h2>
                <p class="delete-confirm-message">{{ deletingItem?.title }} akan dihapus.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus susunan' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="rundown-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
