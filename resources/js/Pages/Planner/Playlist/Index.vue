<script setup lang="ts">
import type { InfiniteScrollRef } from '@inertiajs/core';
import { Head, InfiniteScroll, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type PlaylistMoment = 'akad' | 'masuk' | 'makan' | 'penutup';
type PlaylistSong = {
    id: string;
    title: string;
    artist: string;
    moment: PlaylistMoment;
    url: string | null;
    thumbnail: string | null;
    sort_order: number;
};
type PlaylistSearchResult = {
    title: string;
    artist: string;
    url: string;
    thumbnail: string;
};
type PlaylistForm = {
    title: string;
    artist: string;
    moment: PlaylistMoment | '';
    url: string;
};

const momentOptions: Array<{ value: PlaylistMoment; label: string }> = [
    { value: 'akad', label: 'Akad' },
    { value: 'masuk', label: 'Masuk' },
    { value: 'makan', label: 'Resepsi' },
    { value: 'penutup', label: 'Penutup' },
];

const props = defineProps<{
    items: {
        data: PlaylistSong[];
    };
    itemsTotal: number;
    stats: {
        total: number;
        moments: number;
        akad: number;
        makan: number;
    };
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

const createPopover = ref<HTMLDetailsElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const infiniteScroll = ref<InfiniteScrollRef | null>(null);
const editingSong = ref<PlaylistSong | null>(null);
const deletingSong = ref<PlaylistSong | null>(null);
const orderedSongs = ref<PlaylistSong[]>([...props.items.data]);
const searchQuery = ref('');
const searchResults = ref<PlaylistSearchResult[]>([]);
const selectedSong = ref<PlaylistSearchResult | null>(null);
const playingSongUrl = ref<string | null>(null);
const searchMessage = ref('');
const searchError = ref(false);
const isSearching = ref(false);
const isLoadingAll = ref(false);
const isSavingOrder = ref(false);
const isPrinting = ref(false);
const draggedSongId = ref<string | null>(null);
const dropTarget = ref<{ id: string | null; moment: PlaylistMoment; after: boolean } | null>(null);
const orderMessage = ref('');
const orderError = ref(false);

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di Playlist pernikahan',
        body: 'Halaman ini membantu kalian memilih lagu untuk setiap momen istimewa. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="playlist-add"]',
        title: 'Tambah lagu',
        body: 'Cari judul lagu di YouTube, putar pratinjau, pilih lagu yang diinginkan, lalu tentukan momennya.',
    },
    {
        target: '[data-tour="playlist-export"]',
        title: 'Ekspor PDF',
        body: 'Cetak playlist yang rapi untuk dibagikan kepada vendor musik atau MC.',
    },
    {
        target: '[data-tour="playlist-summary"]',
        title: 'Ringkasan playlist',
        body: 'Lihat jumlah lagu, momen yang sudah terisi, serta banyaknya lagu untuk akad dan resepsi.',
    },
    {
        target: '[data-tour="playlist-list"]',
        title: 'Atur urutan lagu',
        body: 'Geser ikon titik untuk memindahkan lagu ke momen lain atau mengubah urutannya. Gunakan tombol Ubah dan Hapus untuk mengelola lagu.',
    },
];

const createForm = useForm<PlaylistForm>({
    title: '',
    artist: '',
    moment: '',
    url: '',
});
const editForm = useForm<PlaylistForm>({
    title: '',
    artist: '',
    moment: 'akad',
    url: '',
});
const deleteForm = useForm({});

const groupedSongs = computed(() => momentOptions.map((moment) => ({
    ...moment,
    songs: orderedSongs.value.filter((song) => song.moment === moment.value),
})));

watch(() => props.items.data, (songs) => {
    if (!draggedSongId.value && !isSavingOrder.value) {
        orderedSongs.value = [...songs];
    }
});

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function isSearchResult(value: unknown): value is PlaylistSearchResult {
    if (!isRecord(value)
        || typeof value.title !== 'string'
        || typeof value.artist !== 'string'
        || typeof value.url !== 'string'
        || typeof value.thumbnail !== 'string') {
        return false;
    }

    return value.url.startsWith('https://www.youtube.com/watch?v=')
        && value.thumbnail.startsWith('https://img.youtube.com/vi/');
}

function clearSearchSelection(): void {
    selectedSong.value = null;
    playingSongUrl.value = null;
    searchResults.value = [];
    searchMessage.value = '';
    searchError.value = false;
    createForm.title = '';
    createForm.artist = '';
    createForm.url = '';
}

async function searchSongs(): Promise<void> {
    const query = searchQuery.value.trim();
    clearSearchSelection();

    if (query.length < 2) {
        searchError.value = true;
        searchMessage.value = 'Masukkan minimal 2 karakter untuk mencari lagu.';
        return;
    }

    isSearching.value = true;
    searchMessage.value = 'Mencari lagu...';

    try {
        const response = await fetch(`/planner/playlist/search?q=${encodeURIComponent(query)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const payload: unknown = await response.json();

        if (!response.ok) {
            const message = isRecord(payload) && typeof payload.message === 'string'
                ? payload.message
                : 'Pencarian lagu gagal. Coba lagi.';
            throw new Error(message);
        }

        if (!isRecord(payload) || !Array.isArray(payload.data)) {
            throw new Error('Respons pencarian lagu tidak valid. Coba lagi.');
        }

        searchResults.value = payload.data.filter(isSearchResult);
        searchMessage.value = searchResults.value.length
            ? 'Pilih lagu dari hasil pencarian.'
            : 'Tidak ada lagu yang cocok. Coba kata kunci lain.';
    } catch (error) {
        searchError.value = true;
        searchMessage.value = error instanceof Error ? error.message : 'Pencarian lagu gagal. Coba lagi.';
    } finally {
        isSearching.value = false;
    }
}

function selectSong(song: PlaylistSearchResult): void {
    selectedSong.value = song;
    playingSongUrl.value = null;
    createForm.title = song.title;
    createForm.artist = song.artist;
    createForm.url = song.url;
    searchMessage.value = 'Lagu dipilih. Pilih momen lalu simpan.';
    searchError.value = false;
}

function youtubeVideoId(url: string): string {
    try {
        return new URL(url).searchParams.get('v') ?? '';
    } catch {
        return '';
    }
}

function youtubeEmbedUrl(url: string): string {
    const videoId = youtubeVideoId(url);

    return `https://www.youtube-nocookie.com/embed/${encodeURIComponent(videoId)}?autoplay=1&rel=0&playsinline=1&modestbranding=1`;
}

function toggleSongPreview(song: PlaylistSearchResult): void {
    playingSongUrl.value = playingSongUrl.value === song.url ? null : song.url;
}

function resetCreateForm(): void {
    createForm.reset();
    createForm.clearErrors();
    searchQuery.value = '';
    clearSearchSelection();
}

function handleCreatePopoverToggle(event: Event): void {
    const details = event.currentTarget;
    if (details instanceof HTMLDetailsElement && details.open && !createForm.hasErrors) {
        resetCreateForm();
        return;
    }

    if (details instanceof HTMLDetailsElement && !details.open) {
        playingSongUrl.value = null;
    }
}

function closeCreatePopover(): void {
    if (createPopover.value) {
        createPopover.value.open = false;
    }
    resetCreateForm();
}

function submitCreate(): void {
    if (!selectedSong.value || !createForm.moment) {
        searchError.value = true;
        searchMessage.value = selectedSong.value
            ? 'Pilih momen untuk lagu ini.'
            : 'Cari dan pilih lagu sebelum menyimpan.';
        return;
    }

    createForm.post('/planner/playlist-songs', {
        preserveScroll: true,
        onSuccess: closeCreatePopover,
    });
}

function openEditDialog(song: PlaylistSong): void {
    editingSong.value = song;
    editForm.defaults({
        title: song.title,
        artist: song.artist,
        moment: song.moment,
        url: song.url ?? '',
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingSong.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingSong.value || !editForm.moment) {
        return;
    }

    editForm.patch(`/planner/playlist-songs/${editingSong.value.id}`, {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(song: PlaylistSong): void {
    deletingSong.value = song;
    deleteForm.clearErrors();
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    deletingSong.value = null;
    deleteForm.clearErrors();
}

function confirmDelete(): void {
    if (!deletingSong.value || deleteForm.processing) {
        return;
    }

    deleteForm.delete(`/planner/playlist-songs/${deletingSong.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}

async function loadAllSongs(): Promise<void> {
    const list = infiniteScroll.value;
    while (list?.hasNext()) {
        const previousCount = props.items.data.length;
        await new Promise<void>((resolve) => {
            list.fetchNext({ onFinish: () => resolve() });
        });
        await nextTick();

        if (props.items.data.length === previousCount && list.hasNext()) {
            throw new Error('Lagu berikutnya tidak berhasil dimuat.');
        }
    }

    orderedSongs.value = [...props.items.data];
}

async function loadSongsBeforeAction(action: 'mengubah urutan' | 'mencetak'): Promise<boolean> {
    if (!infiniteScroll.value?.hasNext()) {
        return true;
    }

    isLoadingAll.value = true;
    orderError.value = false;
    orderMessage.value = 'Memuat seluruh lagu...';

    try {
        await loadAllSongs();
        orderMessage.value = `Seluruh ${props.itemsTotal} lagu sudah dimuat. Ulangi untuk ${action === 'mencetak' ? 'mencetak' : 'mengubah urutan'}.`;
    } catch {
        orderError.value = true;
        orderMessage.value = 'Gagal memuat seluruh lagu. Periksa koneksi lalu coba lagi.';
    } finally {
        isLoadingAll.value = false;
    }

    return false;
}

async function exportPdf(): Promise<void> {
    isPrinting.value = true;
    try {
        await loadAllSongs();
        window.print();
    } catch {
        orderError.value = true;
        orderMessage.value = 'Seluruh lagu belum berhasil dimuat. Periksa koneksi lalu coba ekspor lagi.';
    } finally {
        isPrinting.value = false;
    }
}

function setDragTarget(event: DragEvent, song: PlaylistSong): void {
    if (!draggedSongId.value || draggedSongId.value === song.id) {
        return;
    }

    event.preventDefault();
    const row = event.currentTarget;
    if (!(row instanceof HTMLElement)) {
        return;
    }

    dropTarget.value = {
        id: song.id,
        moment: song.moment,
        after: event.clientY > row.getBoundingClientRect().top + row.getBoundingClientRect().height / 2,
    };
}

function startDrag(event: DragEvent, song: PlaylistSong): void {
    if (isSavingOrder.value) {
        event.preventDefault();
        return;
    }

    if (infiniteScroll.value?.hasNext()) {
        event.preventDefault();
        void loadSongsBeforeAction('mengubah urutan');
        return;
    }

    draggedSongId.value = song.id;
    dropTarget.value = null;
    orderError.value = false;
    orderMessage.value = 'Geser lagu; garis hijau menunjukkan posisi barunya.';
    event.dataTransfer?.setData('text/plain', song.id);
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
    }
}

function clearDrag(): void {
    draggedSongId.value = null;
    dropTarget.value = null;
}

function insertionIndex(songs: PlaylistSong[], targetId: string | null, moment: PlaylistMoment, after: boolean): number {
    if (targetId) {
        const targetIndex = songs.findIndex((song) => song.id === targetId);
        if (targetIndex >= 0) {
            return targetIndex + (after ? 1 : 0);
        }
    }

    const momentIndex = momentOptions.findIndex((option) => option.value === moment);
    const nextMomentIndex = songs.findIndex((song) => momentOptions.findIndex((option) => option.value === song.moment) > momentIndex);
    return nextMomentIndex < 0 ? songs.length : nextMomentIndex;
}

async function persistOrder(previous: PlaylistSong[]): Promise<void> {
    if (previous.every((song, index) => {
        const current = orderedSongs.value[index];
        return current?.id === song.id && current?.moment === song.moment;
    })) {
        return;
    }

    isSavingOrder.value = true;
    orderError.value = false;
    orderMessage.value = 'Menyimpan urutan lagu...';

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (!csrfToken) {
            throw new Error('Token keamanan tidak tersedia. Muat ulang halaman lalu coba lagi.');
        }

        const response = await fetch('/api/v1/playlist-songs/reorder', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                items: orderedSongs.value.map((song, sort_order) => ({
                    id: song.id,
                    sort_order,
                    moment: song.moment,
                })),
            }),
        });
        const payload: unknown = await response.json();
        if (!response.ok) {
            const message = isRecord(payload) && typeof payload.message === 'string'
                ? payload.message
                : 'Urutan lagu gagal disimpan.';
            throw new Error(message);
        }

        orderMessage.value = 'Urutan lagu berhasil disimpan.';
    } catch (error) {
        orderedSongs.value = previous;
        orderError.value = true;
        orderMessage.value = `Urutan gagal disimpan. Urutan sebelumnya dipulihkan. ${error instanceof Error ? error.message : 'Coba lagi.'}`;
    } finally {
        isSavingOrder.value = false;
    }
}

async function dropSong(event: DragEvent, targetSong: PlaylistSong): Promise<void> {
    event.preventDefault();
    event.stopPropagation();
    const movingId = draggedSongId.value;
    const target = dropTarget.value;
    clearDrag();
    if (!movingId || movingId === targetSong.id) {
        return;
    }

    const previous = [...orderedSongs.value];
    const movingSong = previous.find((song) => song.id === movingId);
    if (!movingSong) {
        return;
    }

    const next = previous.filter((song) => song.id !== movingId);
    const after = target?.id === targetSong.id ? target.after : false;
    const index = insertionIndex(next, targetSong.id, targetSong.moment, after);
    next.splice(index, 0, { ...movingSong, moment: targetSong.moment });
    orderedSongs.value = next;
    await persistOrder(previous);
}

async function dropOnMoment(event: DragEvent, moment: PlaylistMoment): Promise<void> {
    event.preventDefault();
    event.stopPropagation();
    const movingId = draggedSongId.value;
    const after = dropTarget.value?.moment === moment ? dropTarget.value.after : true;
    const targetId = dropTarget.value?.moment === moment ? dropTarget.value.id : null;
    clearDrag();
    if (!movingId) {
        return;
    }

    const previous = [...orderedSongs.value];
    const movingSong = previous.find((song) => song.id === movingId);
    if (!movingSong) {
        return;
    }

    const next = previous.filter((song) => song.id !== movingId);
    const index = insertionIndex(next, targetId, moment, after);
    next.splice(index, 0, { ...movingSong, moment });
    orderedSongs.value = next;
    await persistOrder(previous);
}

async function moveWithKeyboard(song: PlaylistSong, offset: -1 | 1): Promise<void> {
    if (isSavingOrder.value) {
        return;
    }
    if (await loadSongsBeforeAction('mengubah urutan')) {
        const group = orderedSongs.value.filter((item) => item.moment === song.moment);
        const index = group.findIndex((item) => item.id === song.id);
        const target = group[index + offset];
        if (!target) {
            return;
        }

        const previous = [...orderedSongs.value];
        const currentIndex = orderedSongs.value.findIndex((item) => item.id === song.id);
        const targetIndex = orderedSongs.value.findIndex((item) => item.id === target.id);
        const next = [...orderedSongs.value];
        [next[currentIndex], next[targetIndex]] = [next[targetIndex], next[currentIndex]];
        orderedSongs.value = next;
        await persistOrder(previous);
    }
}

onMounted(() => {
    document.body.classList.add('playlist-print-mode');
});

onBeforeUnmount(() => {
    document.body.classList.remove('playlist-print-mode');
});
</script>

<template>
    <Head title="Playlist pernikahan - Bismillah Nikah" />

    <AppLayout active-page="playlist" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Playlist pernikahan</h1>
                <p class="page-subtitle">Pilih lagu untuk menemani setiap momen istimewa.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button class="button button-quiet" type="button" data-tour="playlist-export" :disabled="isPrinting" @click="exportPdf">
                    {{ isPrinting ? 'Menyiapkan PDF...' : 'Ekspor PDF' }}
                </button>
                <details ref="createPopover" class="inline-form" data-tour="playlist-add" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary">＋ Tambah lagu</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah lagu</strong>
                                <button class="icon-button dialog-close" type="button" aria-label="Tutup form" @click="closeCreatePopover">×</button>
                            </div>
                            <div class="form-field playlist-search-field">
                                <label for="playlist-song-query">Cari judul lagu di YouTube</label>
                                <div class="playlist-search-control">
                                    <input
                                        id="playlist-song-query"
                                        v-model="searchQuery"
                                        type="search"
                                        maxlength="100"
                                        placeholder="Contoh: A Thousand Years"
                                        autocomplete="off"
                                        @input="clearSearchSelection"
                                        @keydown.enter.prevent="searchSongs"
                                    >
                                    <button class="button button-quiet" type="button" :disabled="isSearching" @click="searchSongs">
                                        {{ isSearching ? 'Mencari...' : 'Cari' }}
                                    </button>
                                </div>
                                <small class="form-hint playlist-search-status" :data-error="searchError ? 'true' : undefined" role="status" aria-live="polite">
                                    {{ searchMessage }}
                                </small>
                            </div>
                            <div class="playlist-search-results" aria-live="polite">
                                <div
                                    v-for="song in searchResults"
                                    :key="song.url"
                                    class="playlist-search-result"
                                    :class="{ 'is-selected': selectedSong?.url === song.url, 'is-playing': playingSongUrl === song.url }"
                                >
                                    <img class="playlist-result-thumbnail" :src="song.thumbnail" alt="" loading="lazy">
                                    <span class="playlist-search-result-copy">
                                        <strong>{{ song.title }}</strong>
                                        <small>{{ song.artist }}</small>
                                    </span>
                                    <span class="playlist-search-result-actions">
                                        <button
                                            class="playlist-search-play-button"
                                            type="button"
                                            :aria-label="playingSongUrl === song.url ? `Hentikan pratinjau ${song.title}` : `Putar pratinjau ${song.title}`"
                                            :aria-pressed="playingSongUrl === song.url"
                                            @click="toggleSongPreview(song)"
                                        >
                                            <span aria-hidden="true">{{ playingSongUrl === song.url ? '■' : '▶' }}</span>
                                            {{ playingSongUrl === song.url ? 'Jeda' : 'Putar' }}
                                        </button>
                                        <button
                                            class="playlist-search-result-action"
                                            type="button"
                                            :aria-pressed="selectedSong?.url === song.url"
                                            @click="selectSong(song)"
                                        >
                                            {{ selectedSong?.url === song.url ? 'Dipilih' : 'Pilih lagu' }}
                                        </button>
                                    </span>
                                    <div v-if="playingSongUrl === song.url" class="playlist-search-player">
                                        <iframe
                                            :src="youtubeEmbedUrl(song.url)"
                                            :title="`Pratinjau ${song.title}`"
                                            loading="lazy"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                            referrerpolicy="strict-origin-when-cross-origin"
                                            allowfullscreen
                                        ></iframe>
                                    </div>
                                </div>
                            </div>
                            <div v-if="selectedSong" class="playlist-song-preview">
                                <img :src="selectedSong.thumbnail" alt="" loading="lazy">
                                <div>
                                    <small>Lagu dipilih</small>
                                    <strong>{{ selectedSong.title }}</strong>
                                    <span>{{ selectedSong.artist }}</span>
                                </div>
                            </div>
                            <small v-if="createForm.errors.title" class="error">{{ createForm.errors.title }}</small>
                            <small v-if="createForm.errors.artist" class="error">{{ createForm.errors.artist }}</small>
                            <small v-if="createForm.errors.url" class="error">{{ createForm.errors.url }}</small>
                            <div class="form-field">
                                <label for="playlist-song-moment">Momen</label>
                                <select id="playlist-song-moment" v-model="createForm.moment" required @change="createForm.clearErrors('moment')">
                                    <option value="">Pilih momen</option>
                                    <option v-for="moment in momentOptions" :key="moment.value" :value="moment.value">{{ moment.label }}</option>
                                </select>
                                <small v-if="createForm.errors.moment" class="error">{{ createForm.errors.moment }}</small>
                            </div>
                            <div class="dialog-actions">
                                <button class="button button-quiet" type="button" @click="closeCreatePopover">Batal</button>
                                <button class="button button-primary" type="submit" :disabled="createForm.processing || !selectedSong || !createForm.moment">
                                    {{ createForm.processing ? 'Menyimpan...' : 'Simpan lagu' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        <div class="summary-strip" data-tour="playlist-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">♫</span>
                <div class="summary-item-copy"><small>Total lagu</small><strong>{{ stats.total }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">▦</span>
                <div class="summary-item-copy"><small>Momen terisi</small><strong>{{ stats.moments }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">◉</span>
                <div class="summary-item-copy"><small>Akad</small><strong>{{ stats.akad }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon" aria-hidden="true">♙</span>
                <div class="summary-item-copy"><small>Resepsi</small><strong>{{ stats.makan }}</strong></div>
            </div>
        </div>

        <header class="playlist-print-heading">
            <p>BISMILLAH NIKAH</p>
            <h1>Playlist Pernikahan</h1>
            <strong>{{ wedding.bride_name }} &amp; {{ wedding.groom_name }}</strong>
            <span>{{ wedding.wedding_date_label }}</span>
        </header>

        <InfiniteScroll ref="infiniteScroll" data="items" as="div" class="playlist-order-root" data-tour="playlist-list" :buffer="200">
            <template #default>
                <p v-if="itemsTotal > 0" class="playlist-order-hint">
                    Geser ikon titik ke momen lain untuk pindah kategori. Garis hijau menunjukkan posisi lagu.
                </p>
                <p v-if="orderMessage" class="playlist-order-status" :data-error="orderError ? 'true' : undefined" role="status" aria-live="polite">
                    {{ orderMessage }}
                </p>
                <section
                    v-for="moment in groupedSongs"
                    v-show="moment.songs.length || draggedSongId"
                    :key="moment.value"
                    class="playlist-moment"
                >
                    <div class="section-head">
                        <h2 class="section-title">{{ moment.label }}</h2>
                        <span class="small muted">{{ moment.songs.length }} lagu</span>
                    </div>
                    <div
                        class="card playlist-song-list"
                        :class="{
                            'is-drop-list': dropTarget?.moment === moment.value,
                            'is-drop-empty': dropTarget?.moment === moment.value && moment.songs.length === 0,
                        }"
                        @dragover.prevent
                        @drop.prevent.stop="dropOnMoment($event, moment.value)"
                    >
                        <div
                            v-for="(song, index) in moment.songs"
                            :key="song.id"
                            class="song-row"
                            :class="{
                                'is-dragging': draggedSongId === song.id,
                                'is-drop-target': dropTarget?.id === song.id,
                                'is-drop-before': dropTarget?.id === song.id && !dropTarget.after,
                                'is-drop-after': dropTarget?.id === song.id && dropTarget.after,
                            }"
                            data-infinite-item
                            @dragover="setDragTarget($event, song)"
                            @drop="dropSong($event, song)"
                        >
                            <button
                                class="playlist-drag-handle"
                                type="button"
                                :draggable="!isSavingOrder && !isLoadingAll"
                                :disabled="isSavingOrder || isLoadingAll"
                                :aria-label="`Geser lagu ${song.title}`"
                                title="Geser untuk mengubah urutan"
                                aria-keyshortcuts="ArrowUp ArrowDown"
                                @dragstart="startDrag($event, song)"
                                @dragend="clearDrag"
                                @keydown.up.prevent="moveWithKeyboard(song, -1)"
                                @keydown.down.prevent="moveWithKeyboard(song, 1)"
                            >
                                <svg viewBox="0 0 16 16" aria-hidden="true">
                                    <circle cx="5" cy="4" r="1.2"/><circle cx="11" cy="4" r="1.2"/>
                                    <circle cx="5" cy="8" r="1.2"/><circle cx="11" cy="8" r="1.2"/>
                                    <circle cx="5" cy="12" r="1.2"/><circle cx="11" cy="12" r="1.2"/>
                                </svg>
                            </button>
                            <span class="song-number">{{ String(index + 1).padStart(2, '0') }}</span>
                            <div class="playlist-song-thumbnail">
                                <img v-if="song.thumbnail" :src="song.thumbnail" alt="" loading="lazy">
                                <span v-else aria-hidden="true">♫</span>
                            </div>
                            <div class="song-copy"><strong>{{ song.title }}</strong><small>{{ song.artist }}</small></div>
                            <a v-if="song.url" class="button button-quiet button-small" :href="song.url" target="_blank" rel="noopener noreferrer">Buka lagu</a>
                            <div class="table-actions">
                                <button class="button button-quiet button-small" type="button" @click="openEditDialog(song)">Ubah</button>
                                <button class="button button-danger button-small" type="button" @click="openDeleteDialog(song)">Hapus</button>
                            </div>
                        </div>
                        <div v-if="draggedSongId" class="playlist-empty-drop">
                            Lepas di sini untuk memindahkan lagu ke {{ moment.label }}
                        </div>
                    </div>
                </section>
                <div v-if="itemsTotal === 0" class="card empty-state">
                    <div class="empty-icon">♫</div>
                    <strong>Playlist masih kosong</strong>
                    <p>Tambahkan lagu favorit untuk momen akad, masuk, atau resepsi.</p>
                </div>
            </template>
            <template #next="{ loading, hasMore }">
                <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                    <span class="page-skeleton-status">Memuat lagu berikutnya</span>
                    <div class="infinite-scroll-skeleton" aria-hidden="true">
                        <span class="page-skeleton-line page-skeleton-medium-line"></span>
                        <span class="page-skeleton-line page-skeleton-short-line"></span>
                        <span class="page-skeleton-line page-skeleton-long-line"></span>
                    </div>
                </div>
                <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                    Gulir ke bawah untuk memuat lagu berikutnya
                </div>
            </template>
        </InfiniteScroll>

        <dialog ref="editDialog" class="app-dialog resource-edit-dialog" aria-labelledby="edit-song-title">
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form ubah lagu" @click="closeEditDialog">×</button>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">PLAYLIST PERNIKAHAN</p>
                <h2 id="edit-song-title" class="dialog-title">Ubah lagu</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="edit-song-title-input">Judul lagu</label>
                            <input id="edit-song-title-input" v-model="editForm.title" maxlength="255" required @input="editForm.clearErrors('title')">
                            <small v-if="editForm.errors.title" class="error">{{ editForm.errors.title }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-song-artist">Penyanyi</label>
                            <input id="edit-song-artist" v-model="editForm.artist" maxlength="255" required @input="editForm.clearErrors('artist')">
                            <small v-if="editForm.errors.artist" class="error">{{ editForm.errors.artist }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-song-moment">Momen</label>
                            <select id="edit-song-moment" v-model="editForm.moment" required @change="editForm.clearErrors('moment')">
                                <option v-for="moment in momentOptions" :key="moment.value" :value="moment.value">{{ moment.label }}</option>
                            </select>
                            <small v-if="editForm.errors.moment" class="error">{{ editForm.errors.moment }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-song-url">Tautan lagu</label>
                            <input id="edit-song-url" v-model="editForm.url" type="url" maxlength="2048" @input="editForm.clearErrors('url')">
                            <small v-if="editForm.errors.url" class="error">{{ editForm.errors.url }}</small>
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

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-song-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-song-title" class="dialog-title">Hapus lagu ini?</h2>
                <p class="delete-confirm-message">{{ deletingSong?.title }} akan dihapus.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus lagu' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="playlist-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
