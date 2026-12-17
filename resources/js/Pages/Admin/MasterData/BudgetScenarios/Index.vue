<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AdminLayout from '../../../../Layouts/AdminLayout.vue';
import { formatCurrency, handleCurrencyInput } from '../../../../currencyInput';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type ScenarioItem = {
    label: string;
    amount: number;
};

type Scenario = {
    id: string;
    name: string;
    amount: number;
    items: ScenarioItem[];
};

type ScenarioForm = {
    name: string;
    amount: string;
    items_text: string;
};

const props = defineProps<{
    sections: AdminSection[];
    scenarios: Scenario[];
    urls: {
        dashboard: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
        store: string;
        updateBase: string;
        destroyBase: string;
    };
    userName: string;
}>();

const createForm = useForm<ScenarioForm>({
    name: '',
    amount: '',
    items_text: '',
});
const editForm = useForm<ScenarioForm>({
    name: '',
    amount: '',
    items_text: '',
});

const searchQuery = ref('');
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingScenario = ref<Scenario | null>(null);
const pendingDeleteScenario = ref<Scenario | null>(null);
const deleteProcessing = ref(false);

const filteredScenarios = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');

    if (!query) {
        return props.scenarios;
    }

    return props.scenarios.filter((scenario) => [
        scenario.name,
        formatCurrency(scenario.amount),
    ].some((value) => String(value).toLocaleLowerCase('id-ID').includes(query)));
});

function formatRupiah(amount: number): string {
    return `Rp${formatCurrency(amount)}`;
}

function scenarioItemsText(scenario: Scenario): string {
    return scenario.items
        .map((item) => `${item.label} | ${item.amount}`)
        .join('\n');
}

function submitCreate(): void {
    createForm.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

function openEditDialog(scenario: Scenario): void {
    editingScenario.value = scenario;
    editForm.name = scenario.name;
    editForm.amount = String(scenario.amount);
    editForm.items_text = scenarioItemsText(scenario);
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
}

function resetEditDialog(): void {
    editingScenario.value = null;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingScenario.value) {
        return;
    }

    editForm.put(`${props.urls.updateBase}${editingScenario.value.id}`, {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(scenario: Scenario): void {
    pendingDeleteScenario.value = scenario;
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    pendingDeleteScenario.value = null;
}

function confirmDelete(): void {
    if (!pendingDeleteScenario.value) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(`${props.urls.destroyBase}${pendingDeleteScenario.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Skenario anggaran â€” Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="budget-scenarios"
        page-title="Skenario anggaran"
    >
        <div class="admin-tabs">
            <template v-for="section in props.sections" :key="section.key">
                <Link
                    v-if="['cities', 'vendors', 'budget-scenarios'].includes(section.key)"
                    :class="{ active: section.key === 'budget-scenarios' }"
                    :href="section.url"
                    :aria-current="section.key === 'budget-scenarios' ? 'page' : undefined"
                >{{ section.label }}</Link>
                <a
                    v-else
                    :class="{ active: section.key === 'budget-scenarios' }"
                    :href="section.url"
                    :aria-current="section.key === 'budget-scenarios' ? 'page' : undefined"
                >{{ section.label }}</a>
            </template>
        </div>

        <header class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Skenario anggaran</h1>
                <p class="page-subtitle">Data di sini dipakai bersama oleh seluruh customer.</p>
            </div>
        </header>

        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah skenario anggaran</h2>
            <form class="admin-scenario-form" @submit.prevent="submitCreate">
                <label>Nama skenario
                    <input v-model="createForm.name" name="name" maxlength="120" required>
                    <small v-if="createForm.errors.name" class="form-field-error">{{ createForm.errors.name }}</small>
                </label>
                <label>Total anggaran
                    <span class="currency-input-wrap">
                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                        <input
                            :value="formatCurrency(createForm.amount)"
                            name="amount"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            required
                            @input="handleCurrencyInput($event, (value) => (createForm.amount = value))"
                        >
                    </span>
                    <small v-if="createForm.errors.amount" class="form-field-error">{{ createForm.errors.amount }}</small>
                </label>
                <label class="admin-full-width">Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small>
                    <textarea v-model="createForm.items_text" name="items_text" rows="8" placeholder="Venue | 2000000&#10;Catering | 3000000" required></textarea>
                    <small v-if="createForm.errors.items_text" class="form-field-error">{{ createForm.errors.items_text }}</small>
                </label>
                <button class="button button-primary" type="submit" :disabled="createForm.processing">
                    {{ createForm.processing ? 'Menyimpan...' : 'Tambah skenario' }}
                </button>
            </form>
        </section>

        <div class="toolbar">
            <label class="data-table-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.8"></circle>
                    <path d="m16 16 4.5 4.5"></path>
                </svg>
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari skenario anggaran"
                    autocomplete="off"
                    aria-label="Cari skenario anggaran"
                >
            </label>
            <span class="small muted">{{ filteredScenarios.length }} skenario</span>
        </div>

        <div class="card data-list">
            <div class="table-wrap">
                <table class="responsive-table">
                    <thead>
                        <tr>
                            <th>Skenario</th>
                            <th>Jumlah pos</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="scenario in filteredScenarios" :key="scenario.id">
                            <td data-label="Skenario">
                                <strong>{{ scenario.name }}</strong>
                                <small class="admin-subline">{{ formatRupiah(scenario.amount) }}</small>
                            </td>
                            <td data-label="Jumlah pos">{{ scenario.items.length }}</td>
                            <td data-label="Aksi">
                                <div class="table-actions">
                                    <button class="button button-quiet button-small" type="button" @click="openEditDialog(scenario)">Ubah</button>
                                    <button class="button button-danger button-small" type="button" @click="openDeleteDialog(scenario)">Hapus</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredScenarios.length === 0">
                            <td colspan="3" class="table-empty-cell">
                                <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                    <svg class="table-empty-state-icon" viewBox="12 8 74 78" fill="none" aria-hidden="true">
                                        <path d="M24 10h32l14 14v36a9 9 0 0 1-9 9H24a9 9 0 0 1-9-9V19a9 9 0 0 1 9-9Z" fill="#fff" stroke="var(--sage-dark)" stroke-width="4" stroke-linejoin="round"/>
                                        <path d="M56 11v14h14M27 29h19M27 39h19M27 49h13" stroke="var(--sage)" stroke-width="3.5" stroke-linecap="round"/>
                                        <circle cx="61" cy="57" r="16" fill="var(--sage-light)" stroke="var(--sage-dark)" stroke-width="4"/>
                                        <path d="m72 69 12 12" stroke="var(--sage-dark)" stroke-width="6" stroke-linecap="round"/>
                                        <path d="m56 52 10 10m0-10L56 62" stroke="#bc7c77" stroke-width="4" stroke-linecap="round"/>
                                    </svg>
                                    <strong>{{ props.scenarios.length ? 'Skenario tidak ditemukan' : 'Belum ada skenario anggaran' }}</strong>
                                    <p>{{ props.scenarios.length ? 'Coba kata kunci pencarian lain.' : 'Tambahkan skenario untuk membantu customer menyusun anggaran.' }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog admin-gift-template-dialog" aria-labelledby="scenario-edit-title" @close="resetEditDialog">
            <form method="dialog" class="dialog-close-form"><button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah skenario">Ã—</button></form>
            <div class="dialog-body">
                <p class="dialog-eyebrow">MASTER DATA ANGGARAN</p>
                <h2 id="scenario-edit-title" class="dialog-title">Ubah skenario anggaran</h2>
                <p class="dialog-desc">Perbarui nama, total anggaran, dan alokasi per kategori.</p>
                <form v-if="editingScenario" class="admin-scenario-form" @submit.prevent="submitEdit">
                    <label>Nama skenario
                        <input v-model="editForm.name" name="name" maxlength="120" required>
                        <small v-if="editForm.errors.name" class="form-field-error">{{ editForm.errors.name }}</small>
                    </label>
                    <label>Total anggaran
                        <span class="currency-input-wrap">
                            <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                            <input
                                :value="formatCurrency(editForm.amount)"
                                name="amount"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                                @input="handleCurrencyInput($event, (value) => (editForm.amount = value))"
                            >
                        </span>
                        <small v-if="editForm.errors.amount" class="form-field-error">{{ editForm.errors.amount }}</small>
                    </label>
                    <label class="admin-full-width">Alokasi per kategori <small>Satu kategori per baris: Nama kategori | Nominal</small>
                        <textarea v-model="editForm.items_text" name="items_text" rows="8" required></textarea>
                        <small v-if="editForm.errors.items_text" class="form-field-error">{{ editForm.errors.items_text }}</small>
                    </label>
                    <div class="dialog-actions admin-full-width">
                        <button class="button button-quiet" type="button" @click="closeEditDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="editForm.processing">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="scenario-delete-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="scenario-delete-title" class="dialog-title">Hapus skenario ini?</h2>
                <p class="delete-confirm-message">{{ pendingDeleteScenario?.name }} akan dihapus dari daftar skenario anggaran.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" :disabled="deleteProcessing" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-delete-confirm" type="button" :disabled="deleteProcessing" @click="confirmDelete">
                        {{ deleteProcessing ? 'Menghapus...' : 'Ya, hapus' }}
                    </button>
                </div>
            </div>
        </dialog>
    </AdminLayout>
</template>
