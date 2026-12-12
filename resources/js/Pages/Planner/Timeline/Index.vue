<script setup lang="ts">
import { Head, InfiniteScroll, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onUnmounted, reactive, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type TaskStatus = 'todo' | 'in_progress' | 'done';
type Assignee = 'groom' | 'bride' | 'family' | 'other';

type TimelineTask = {
    id: string;
    title: string;
    notes: string | null;
    start_date: string | null;
    end_date: string | null;
    schedule_label: string;
    assignee: Assignee | null;
    assignee_label: string;
    status: TaskStatus;
    status_label: string;
};

type PaginatedTasks = {
    data: TimelineTask[];
};

type GanttTask = {
    id: string;
    title: string;
    start_date: string | null;
    end_date: string | null;
    start_label: string;
    end_label: string;
    duration_label: string;
    status: TaskStatus;
    status_label: string;
};

type GanttCalendarDay = {
    date: string;
    day: number;
    weekday: string;
    is_today: boolean;
};

type GanttWeek = {
    label: string;
    range: string;
};

type GanttData = {
    start_date: string;
    week: number;
    week_count: number;
    duration_total: number;
    calendar: GanttCalendarDay[];
    weeks: GanttWeek[];
};

const props = defineProps<{
    view?: 'list' | 'gantt';
    tasks: PaginatedTasks;
    ganttTasks?: GanttTask[];
    gantt?: GanttData;
    filters: {
        status: 'all' | TaskStatus;
        q: string;
    };
    stats: {
        total: number;
        done: number;
        progress: number;
        displayed: number;
        next: number;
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

const statusOptions: Array<{ value: TaskStatus | 'all'; label: string }> = [
    { value: 'all', label: 'Semua status' },
    { value: 'todo', label: 'Belum' },
    { value: 'in_progress', label: 'Proses' },
    { value: 'done', label: 'Selesai' },
];

const assigneeOptions: Array<{ value: Assignee; label: string }> = [
    { value: 'groom', label: 'Calon pengantin pria' },
    { value: 'bride', label: 'Calon pengantin wanita' },
    { value: 'family', label: 'Keluarga' },
    { value: 'other', label: 'Lainnya' },
];

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di Timeline',
        body: 'Halaman ini membantu Anda menyusun langkah persiapan pernikahan dari awal sampai hari-H. Ikuti tur singkat untuk mengenal fitur utamanya.',
    },
    {
        target: '[data-tour="timeline-add"]',
        title: 'Tambah tugas',
        body: 'Catat langkah baru seperti memesan venue atau fitting baju. Klik tombol ini untuk membuka formulir tugas.',
    },
    {
        target: '[data-tour="timeline-summary"]',
        title: 'Pantau progres',
        body: 'Ringkasan ini menampilkan jumlah tugas selesai, progres keseluruhan, tugas berikutnya, dan jumlah tugas yang sedang ditampilkan.',
    },
    {
        target: '[data-tour="timeline-filter"]',
        title: 'Cari dan filter tugas',
        body: 'Gunakan kolom pencarian dan filter status untuk menemukan tugas tertentu dengan cepat tanpa menggulir seluruh daftar.',
    },
    {
        target: '[data-tour="timeline-view"]',
        title: 'Pilih tampilan',
        body: 'Lihat tugas sebagai daftar, atau beralih ke tampilan mingguan untuk melihat jadwal secara visual.',
    },
    {
        target: '[data-tour="timeline-list"]',
        title: 'Kelola tugas',
        body: 'Centang bulatan untuk menandai tugas selesai. Gunakan tombol Ubah dan Hapus pada setiap baris untuk mengelola detailnya.',
    },
];

const filterForm = reactive({
    status: props.filters.status,
    q: props.filters.q,
});
const hasActiveFilters = computed(
    () => filterForm.status !== 'all' || filterForm.q.trim() !== '',
);
let searchTimeout: number | undefined;
const isGantt = computed(() => props.view === 'gantt');
const ganttTaskList = computed(() => props.ganttTasks ?? []);
const ganttForm = reactive({
    start_date: props.gantt?.start_date ?? '',
    week: props.gantt?.week ?? 1,
});
const taskDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingTask = ref<TimelineTask | null>(null);
const pendingTaskId = ref<string | null>(null);
const deletingTask = ref<TimelineTask | null>(null);
const pendingDelete = ref(false);
const taskForm = useForm({
    title: '',
    start_date: '',
    end_date: '',
    status: 'todo' as TaskStatus,
    assignee: 'groom' as Assignee,
    notes: '',
});

watch(() => props.filters.status, (status) => {
    filterForm.status = status;
});

watch(() => props.filters.q, (q) => {
    filterForm.q = q;
});

watch(() => filterForm.status, (status) => {
    if (status === props.filters.status) {
        return;
    }

    applyFilters();
});

watch(() => filterForm.q, (query) => {
    const normalizedQuery = query.trim();
    window.clearTimeout(searchTimeout);

    if (normalizedQuery === props.filters.q) {
        return;
    }

    searchTimeout = window.setTimeout(applyFilters, 300);
});

onUnmounted(() => {
    window.clearTimeout(searchTimeout);
});

watch(() => props.gantt, (gantt) => {
    if (gantt) {
        ganttForm.start_date = gantt.start_date;
        ganttForm.week = gantt.week;
    }
});

function currentViewParams(): Record<string, string | number> {
    const params: Record<string, string | number> = {
        view: props.view ?? 'list',
        status: props.filters.status,
    };

    if (props.filters.q) {
        params.q = props.filters.q;
    }

    if (isGantt.value && props.gantt) {
        params.start_date = props.gantt.start_date;
        params.week = props.gantt.week;
    }

    return params;
}

function queryString(): string {
    const params = new URLSearchParams();

    Object.entries(currentViewParams()).forEach(([key, value]) => {
        params.set(key, String(value));
    });

    return params.toString();
}

function filterParams(): Record<string, string | number> {
    const params: Record<string, string | number> = {
        view: props.view ?? 'list',
        status: filterForm.status,
    };

    if (filterForm.q) {
        params.q = filterForm.q;
    }

    if (isGantt.value && props.gantt) {
        params.start_date = props.gantt.start_date;
        params.week = props.gantt.week;
    }

    return params;
}

function timelineUrl(view: 'list' | 'gantt'): string {
    const params = new URLSearchParams({
        view,
        status: props.filters.status,
    });

    if (props.filters.q) {
        params.set('q', props.filters.q);
    }

    return `/timeline?${params.toString()}`;
}

function applyFilters(): void {
    window.clearTimeout(searchTimeout);
    router.get('/timeline', filterParams(), {
        preserveScroll: true,
        replace: true,
        reset: ['tasks'],
    });
}

function clearSearch(): void {
    window.clearTimeout(searchTimeout);
    filterForm.q = '';
    const params: Record<string, string | number> = {
        view: props.view ?? 'list',
        status: filterForm.status,
    };

    if (isGantt.value && props.gantt) {
        params.start_date = props.gantt.start_date;
        params.week = props.gantt.week;
    }

    router.get('/timeline', params, {
        preserveScroll: true,
        replace: true,
        reset: ['tasks'],
    });
}

function resetFilters(): void {
    window.clearTimeout(searchTimeout);
    const params: Record<string, string | number> = {
        view: props.view ?? 'list',
        status: 'all',
    };

    if (isGantt.value && props.gantt) {
        params.start_date = props.gantt.start_date;
        params.week = props.gantt.week;
    }

    router.get('/timeline', params, {
        preserveScroll: true,
        replace: true,
        reset: ['tasks'],
    });
}

function showGantt(): void {
    window.clearTimeout(searchTimeout);
    router.get('/timeline', {
        view: 'gantt',
        status: filterForm.status,
        ...(filterForm.q ? { q: filterForm.q } : {}),
        start_date: ganttForm.start_date,
        week: ganttForm.week,
    }, {
        preserveScroll: true,
        replace: true,
    });
}

function goToWeek(week: number): void {
    if (!props.gantt || week < 1 || week > 520) {
        return;
    }

    router.get('/timeline', {
        ...currentViewParams(),
        week,
    }, {
        preserveScroll: true,
        replace: true,
    });
}

function isScheduled(task: GanttTask, date: string): boolean {
    return Boolean(task.start_date && task.end_date && date >= task.start_date && date <= task.end_date);
}

function openTaskDialog(task: TimelineTask | null = null): void {
    editingTask.value = task;
    taskForm.reset();
    taskForm.clearErrors();

    if (task) {
        taskForm.title = task.title;
        taskForm.start_date = task.start_date ?? '';
        taskForm.end_date = task.end_date ?? '';
        taskForm.status = task.status;
        taskForm.assignee = task.assignee ?? 'groom';
        taskForm.notes = task.notes ?? '';
    }

    void nextTick(() => taskDialog.value?.showModal());
}

function closeTaskDialog(): void {
    taskDialog.value?.close();
    editingTask.value = null;
    taskForm.reset();
    taskForm.clearErrors();
}

function submitTask(): void {
    const action = editingTask.value
        ? `/planner/timeline-tasks/${editingTask.value.id}?${queryString()}`
        : `/planner/timeline-tasks?${queryString()}`;
    const options = {
        preserveScroll: true,
        reset: ['tasks'],
        onSuccess: closeTaskDialog,
    };

    if (editingTask.value) {
        taskForm.patch(action, options);
    } else {
        taskForm.post(action, options);
    }
}

function toggleTask(task: TimelineTask | GanttTask): void {
    if (pendingTaskId.value !== null) {
        return;
    }

    pendingTaskId.value = task.id;
    router.patch(`/planner/timeline-tasks/${task.id}?${queryString()}`, {
        status: task.status === 'done' ? 'in_progress' : 'done',
    }, {
        preserveScroll: true,
        reset: ['tasks'],
        onFinish: () => {
            pendingTaskId.value = null;
        },
    });
}

function deleteTask(task: TimelineTask): void {
    deletingTask.value = task;
    void nextTick(() => deleteDialog.value?.showModal());
}

function confirmDelete(): void {
    const task = deletingTask.value;
    if (!task || pendingDelete.value) {
        return;
    }

    pendingDelete.value = true;
    deleteDialog.value?.close();
    router.delete(`/planner/timeline-tasks/${task.id}?${queryString()}`, {
        preserveScroll: true,
        reset: ['tasks'],
        onFinish: () => {
            deletingTask.value = null;
            pendingDelete.value = false;
        },
    });
}
</script>

<template>
    <Head>
        <title>Timeline — Bismillah Nikah</title>
        <meta name="description" content="Atur dan pantau timeline persiapan pernikahan." />
    </Head>

    <AppLayout active-page="timeline" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Timeline persiapan</h1>
                <p class="page-subtitle">Langkah demi langkah, dengan waktu yang lebih terencana.</p>
            </div>
            <div class="heading-actions">
                <button v-if="!isGantt" class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <button class="button button-primary" type="button" data-tour="timeline-add" @click="openTaskDialog()">
                    ＋ Tambah tugas
                </button>
            </div>
        </div>

        <div class="summary-strip" data-tour="timeline-summary">
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon completed" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Tugas selesai</small><strong>{{ stats.done }} / {{ stats.total }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon progress" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19V5M4 19h17"></path><path d="m7 15 4-4 3 2 6-7"></path><path d="M16 6h4v4"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Progres keseluruhan</small><strong>{{ stats.progress }}%</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon next" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Tugas berikutnya</small><strong>{{ stats.next }}</strong></div>
            </div>
            <div class="card summary-item summary-item-with-icon">
                <span class="summary-item-icon displayed" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 5h16M4 12h16M4 19h16"></path><circle cx="7" cy="5" r="1"></circle><circle cx="7" cy="12" r="1"></circle><circle cx="7" cy="19" r="1"></circle>
                    </svg>
                </span>
                <div class="summary-item-copy"><small>Tugas ditampilkan</small><strong>{{ stats.displayed }}</strong></div>
            </div>
        </div>

        <div class="toolbar timeline-toolbar">
            <form class="toolbar-left timeline-filter-form" data-tour="timeline-filter" @submit.prevent="applyFilters">
                <label class="search-field">
                    <svg class="timeline-search-icon" width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="8.5" cy="8.5" r="5.5"></circle><path d="m13 13 4 4"></path>
                    </svg>
                    <input
                        v-model="filterForm.q"
                        type="search"
                        name="q"
                        maxlength="100"
                        placeholder="Cari tugas atau catatan"
                        autocomplete="off"
                        aria-label="Cari tugas timeline"
                        @keydown.esc.prevent="clearSearch"
                    >
                </label>
                <label class="form-field">
                    <span class="tiny-label">FILTER STATUS</span>
                    <select v-model="filterForm.status" class="filter-select" name="status">
                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </label>
                <button
                    class="button button-quiet button-small"
                    type="button"
                    :disabled="!hasActiveFilters"
                    title="Reset pencarian dan status"
                    @click="resetFilters"
                >
                    Reset
                </button>
                <button
                    class="button button-quiet button-small"
                    type="button"
                    :disabled="!filterForm.q"
                    :style="{ visibility: filterForm.q ? 'visible' : 'hidden' }"
                    @click="clearSearch"
                >
                    Hapus pencarian
                </button>
            </form>
            <div class="toolbar-right" data-tour="timeline-view">
                <span v-if="!isGantt" class="button button-quiet button-small is-disabled" aria-current="page">Daftar</span>
                <a v-else class="button button-quiet button-small" :href="timelineUrl('list')">Daftar</a>
                <span v-if="isGantt" class="button button-quiet button-small is-disabled" aria-current="page">Mingguan</span>
                <a v-else class="button button-quiet button-small" :href="timelineUrl('gantt')">Mingguan</a>
            </div>
        </div>

        <template v-if="isGantt && gantt">
            <form class="card gantt-settings" @submit.prevent="showGantt">
                <label class="gantt-setting">
                    <span>Tanggal dimulai</span>
                    <input v-model="ganttForm.start_date" type="date" name="start_date">
                </label>
                <div class="gantt-setting">
                    <span>Wedding</span>
                    <strong>{{ wedding.bride_name }} &amp; {{ wedding.groom_name }}</strong>
                </div>
                <label class="gantt-setting">
                    <span>Tampilkan minggu</span>
                    <input v-model.number="ganttForm.week" type="number" min="1" max="520" name="week">
                </label>
                <button class="button button-primary button-small" type="submit">Tampilkan</button>
                <nav class="gantt-week-navigation" aria-label="Navigasi minggu">
                    <button
                        class="button button-quiet button-small"
                        type="button"
                        aria-label="Minggu sebelumnya"
                        :disabled="gantt.week <= 1"
                        @click="goToWeek(gantt.week - 1)"
                    >‹</button>
                    <span class="gantt-week-range">Minggu {{ gantt.week }}–{{ gantt.week + gantt.week_count - 1 }}</span>
                    <button
                        class="button button-quiet button-small"
                        type="button"
                        aria-label="Minggu berikutnya"
                        :disabled="gantt.week >= 520"
                        @click="goToWeek(gantt.week + 1)"
                    >›</button>
                </nav>
                <div class="gantt-duration-total"><small>Durasi keseluruhan</small><strong>{{ gantt.duration_total }} Hari</strong></div>
            </form>

            <div class="card gantt-container">
                <div class="gantt-table-scroll" tabindex="0" aria-label="Timeline Gantt mingguan, geser untuk melihat seluruh tanggal">
                    <table class="weekly-timeline-table">
                        <colgroup>
                            <col class="weekly-col-task">
                            <col class="weekly-col-start">
                            <col class="weekly-col-end">
                            <col class="weekly-col-duration">
                            <col class="weekly-col-status">
                            <col class="weekly-col-check">
                            <col v-for="day in gantt.calendar" :key="`col-${day.date}`" class="weekly-col-day">
                        </colgroup>
                        <thead>
                            <tr class="weekly-week-row">
                                <th class="weekly-task-heading" rowspan="4" scope="col">Persiapan</th>
                                <th rowspan="4" scope="col">Start Date</th>
                                <th rowspan="4" scope="col">End Date</th>
                                <th rowspan="4" scope="col">Durasi</th>
                                <th rowspan="4" scope="col">Status</th>
                                <th rowspan="4" scope="col" aria-label="Tandai selesai">✓</th>
                                <th v-for="week in gantt.weeks" :key="week.label" colspan="7" scope="colgroup">{{ week.label }}</th>
                            </tr>
                            <tr class="weekly-date-row">
                                <th v-for="week in gantt.weeks" :key="`range-${week.label}`" colspan="7">{{ week.range }}</th>
                            </tr>
                            <tr class="weekly-number-row">
                                <th v-for="day in gantt.calendar" :key="`num-${day.date}`" :class="{ 'is-today': day.is_today }">{{ day.day }}</th>
                            </tr>
                            <tr class="weekly-day-row">
                                <th v-for="day in gantt.calendar" :key="`weekday-${day.date}`" :class="{ 'is-today': day.is_today }">{{ day.weekday }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-if="ganttTaskList.length">
                                <tr v-for="task in ganttTaskList" :key="task.id">
                                    <th class="weekly-task-cell" scope="row">
                                        <span class="completed-item-title" :class="{ 'is-completed': task.status === 'done' }">{{ task.title }}</span>
                                    </th>
                                    <td>{{ task.start_label }}</td>
                                    <td>{{ task.end_label }}</td>
                                    <td>{{ task.duration_label }}</td>
                                    <td><span class="status-badge" :class="task.status">{{ task.status_label }}</span></td>
                                    <td class="weekly-completion-cell">
                                        <button
                                            class="timeline-completion-toggle"
                                            :class="{ 'is-checked': task.status === 'done' }"
                                            type="button"
                                            role="checkbox"
                                            :aria-checked="task.status === 'done'"
                                            :aria-busy="pendingTaskId === task.id"
                                            :aria-label="task.status === 'done' ? `Tandai belum selesai: ${task.title}` : `Tandai selesai: ${task.title}`"
                                            :disabled="pendingTaskId !== null"
                                            @click="toggleTask(task)"
                                        >
                                            <span v-if="pendingTaskId === task.id" class="timeline-checkbox-spinner" aria-hidden="true"></span>
                                            <span v-else aria-hidden="true">{{ task.status === 'done' ? '✓' : '' }}</span>
                                        </button>
                                    </td>
                                    <td
                                        v-for="day in gantt.calendar"
                                        :key="`cell-${task.id}-${day.date}`"
                                        class="weekly-day-cell"
                                        :class="{ 'is-today': day.is_today }"
                                    >
                                        <span
                                            v-if="isScheduled(task, day.date)"
                                            class="weekly-schedule-block"
                                            :class="[
                                                task.status,
                                                {
                                                    'is-range-start': day.date === task.start_date,
                                                    'is-range-end': day.date === task.end_date,
                                                },
                                            ]"
                                        ></span>
                                    </td>
                                </tr>
                            </template>
                            <tr v-else>
                                <td :colspan="6 + gantt.calendar.length">
                                    <div class="empty-state table-empty-state weekly-empty-cell">
                                        <span class="table-empty-state-icon" aria-hidden="true">◷</span>
                                        <strong>{{ filters.q ? 'Data tidak ada' : 'Belum ada tugas pada filter ini' }}</strong>
                                        <p>{{ filters.q ? 'Tidak ada tugas yang cocok. Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan tugas untuk mulai menyusun timeline.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <template v-else>
            <div class="card data-list" data-infinite-scroll data-tour="timeline-list">
            <div class="table-wrap">
                <InfiniteScroll data="tasks" as="div" :buffer="200">
                    <table class="responsive-table">
                        <thead>
                            <tr><th>Tugas</th><th>Jadwal</th><th>Penanggung jawab</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="task in tasks.data" :key="task.id" data-infinite-item>
                                <td data-label="Tugas">
                                    <div class="timeline-task-row">
                                        <button
                                            class="timeline-completion-toggle timeline-list-completion-toggle"
                                            :class="{ 'is-checked': task.status === 'done' }"
                                            type="button"
                                            role="checkbox"
                                            :aria-checked="task.status === 'done'"
                                            :aria-busy="pendingTaskId === task.id"
                                            :aria-label="task.status === 'done' ? `Tandai belum selesai: ${task.title}` : `Tandai selesai: ${task.title}`"
                                            :disabled="pendingTaskId !== null"
                                            @click="toggleTask(task)"
                                        >
                                            <span v-if="pendingTaskId === task.id" class="timeline-checkbox-spinner" aria-hidden="true"></span>
                                            <span v-else aria-hidden="true">{{ task.status === 'done' ? '✓' : '' }}</span>
                                        </button>
                                        <div class="budget-row-title">
                                            <i class="budget-color"></i>
                                            <div>
                                                <strong class="completed-item-title" :class="{ 'is-completed': task.status === 'done' }">
                                                    {{ task.title }}
                                                </strong>
                                                <small>{{ task.notes || 'Persiapan pernikahan' }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Jadwal">{{ task.schedule_label }}</td>
                                <td data-label="Penanggung jawab">{{ task.assignee_label }}</td>
                                <td data-label="Status">
                                    <span class="status-badge" :class="task.status">{{ task.status_label }}</span>
                                </td>
                                <td data-label="Aksi">
                                    <div class="table-actions">
                                        <button class="button button-quiet button-small" type="button" @click="openTaskDialog(task)">
                                            Ubah
                                        </button>
                                        <button class="button button-danger button-small" type="button" @click="deleteTask(task)">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="tasks.data.length === 0">
                                <td colspan="5">
                                    <div class="empty-state table-empty-state">
                                        <span class="table-empty-state-icon" aria-hidden="true">◷</span>
                                        <strong>{{ filters.q ? 'Data tidak ada' : 'Belum ada tugas pada filter ini' }}</strong>
                                        <p>{{ filters.q ? 'Tidak ada tugas yang cocok. Coba kata kunci lain atau hapus pencarian.' : 'Tambahkan tugas untuk mulai menyusun timeline.' }}</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <template #next="{ loading, hasMore }">
                        <div
                            v-if="loading"
                            class="infinite-scroll-sentinel infinite-scroll-loading"
                            role="status"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <span class="page-skeleton-status">Memuat 10 tugas berikutnya</span>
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
        </template>

        <dialog ref="taskDialog" class="app-dialog resource-edit-dialog" aria-labelledby="task-dialog-title">
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form tugas">×</button>
            </form>
            <div class="dialog-body resource-edit-dialog-body">
                <p class="dialog-eyebrow">TIMELINE</p>
                <h2 id="task-dialog-title" class="dialog-title">
                    {{ editingTask ? 'Ubah tugas' : 'Tambah tugas' }}
                </h2>
                <form class="resource-form" @submit.prevent="submitTask">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="timeline-task-title">Nama tugas</label>
                            <input id="timeline-task-title" v-model="taskForm.title" maxlength="255" required>
                            <small v-if="taskForm.errors.title" class="error">{{ taskForm.errors.title }}</small>
                        </div>
                        <div class="form-field">
                            <label for="timeline-task-start">Tanggal mulai</label>
                            <input id="timeline-task-start" v-model="taskForm.start_date" type="date">
                            <small v-if="taskForm.errors.start_date" class="error">{{ taskForm.errors.start_date }}</small>
                        </div>
                        <div class="form-field">
                            <label for="timeline-task-end">Tanggal selesai</label>
                            <input id="timeline-task-end" v-model="taskForm.end_date" type="date">
                            <small v-if="taskForm.errors.end_date" class="error">{{ taskForm.errors.end_date }}</small>
                        </div>
                        <div class="form-field">
                            <label for="timeline-task-assignee">Penanggung jawab</label>
                            <select id="timeline-task-assignee" v-model="taskForm.assignee">
                                <option v-for="option in assigneeOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                            <small v-if="taskForm.errors.assignee" class="error">{{ taskForm.errors.assignee }}</small>
                        </div>
                        <div class="form-field">
                            <label for="timeline-task-status">Status</label>
                            <select id="timeline-task-status" v-model="taskForm.status">
                                <option value="todo">Belum</option>
                                <option value="in_progress">Proses</option>
                                <option value="done">Selesai</option>
                            </select>
                            <small v-if="taskForm.errors.status" class="error">{{ taskForm.errors.status }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="timeline-task-notes">Catatan</label>
                            <textarea id="timeline-task-notes" v-model="taskForm.notes" maxlength="10000"></textarea>
                            <small v-if="taskForm.errors.notes" class="error">{{ taskForm.errors.notes }}</small>
                        </div>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closeTaskDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="taskForm.processing">
                            {{ taskForm.processing ? 'Menyimpan...' : editingTask ? 'Simpan perubahan' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-task-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-task-title" class="dialog-title">Hapus tugas ini?</h2>
                <p class="delete-confirm-message">
                    {{ deletingTask?.title }} akan dihapus dan tidak dapat dipulihkan.
                </p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="deleteDialog?.close()">
                        Batal
                    </button>
                    <button class="button button-danger" type="button" :disabled="pendingDelete" @click="confirmDelete">
                        {{ pendingDelete ? 'Menghapus...' : 'Hapus tugas' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="timeline-walkthrough-v1"
            :steps="walkthroughSteps"
            :auto-start="!isGantt"
        />
    </AppLayout>
</template>
