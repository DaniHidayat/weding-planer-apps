<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AdminLayout from '../../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type City = {
    id: string;
    name: string;
    latitude: number | null;
    longitude: number | null;
    weddings_count: number;
    vendor_catalog_count: number;
};

type CityForm = {
    name: string;
    latitude: string;
    longitude: string;
};

const props = defineProps<{
    sections: AdminSection[];
    cities: City[];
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

const createForm = useForm<CityForm>({
    name: '',
    latitude: '',
    longitude: '',
});
const editForm = useForm<CityForm>({
    name: '',
    latitude: '',
    longitude: '',
});

const searchQuery = ref('');
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingCity = ref<City | null>(null);
const pendingDeleteCity = ref<City | null>(null);
const deleteProcessing = ref(false);

const filteredCities = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');

    if (!query) {
        return props.cities;
    }

    return props.cities.filter((city) => [
        city.name,
        formatCoordinates(city),
    ].some((value) => value.toLocaleLowerCase('id-ID').includes(query)));
});

function formatCoordinates(city: City): string {
    if (city.latitude === null || city.longitude === null) {
        return 'â€”';
    }

    return `${city.latitude.toFixed(6)}, ${city.longitude.toFixed(6)}`;
}

function submitCreate(): void {
    createForm.post(props.urls.store, {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

function openEditDialog(city: City): void {
    editingCity.value = city;
    editForm.name = city.name;
    editForm.latitude = city.latitude === null ? '' : String(city.latitude);
    editForm.longitude = city.longitude === null ? '' : String(city.longitude);
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
}

function resetEditDialog(): void {
    editingCity.value = null;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingCity.value) {
        return;
    }

    editForm.put(`${props.urls.updateBase}${editingCity.value.id}`, {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(city: City): void {
    pendingDeleteCity.value = city;
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    pendingDeleteCity.value = null;
}

function confirmDelete(): void {
    if (!pendingDeleteCity.value) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(`${props.urls.destroyBase}${pendingDeleteCity.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Kota venue â€” Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="cities"
        page-title="Kota venue"
    >
        <div class="admin-tabs">
            <template v-for="section in props.sections" :key="section.key">
                <Link
                    v-if="section.key === 'cities' || section.key === 'vendors'"
                    :class="{ active: section.key === 'cities' }"
                    :href="section.url"
                    :aria-current="section.key === 'cities' ? 'page' : undefined"
                >{{ section.label }}</Link>
                <a
                    v-else
                    :class="{ active: section.key === 'cities' }"
                    :href="section.url"
                    :aria-current="section.key === 'cities' ? 'page' : undefined"
                >{{ section.label }}</a>
            </template>
        </div>

        <header class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Kota venue</h1>
                <p class="page-subtitle">Data di sini dipakai bersama oleh seluruh customer.</p>
            </div>
        </header>

        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah kota venue</h2>
            <p class="page-subtitle">Master data mencakup kota dan kabupaten Indonesia beserta koordinatnya. Kota manual juga dapat ditambahkan tanpa koordinat.</p>
            <form class="admin-grid-form" @submit.prevent="submitCreate">
                <label>Nama kota
                    <input v-model="createForm.name" name="name" maxlength="120" required>
                    <small v-if="createForm.errors.name" class="form-field-error">{{ createForm.errors.name }}</small>
                </label>
                <label>Latitude
                    <input v-model="createForm.latitude" name="latitude" type="number" min="-90" max="90" step="any" placeholder="Contoh: -6.200000">
                    <small v-if="createForm.errors.latitude" class="form-field-error">{{ createForm.errors.latitude }}</small>
                </label>
                <label>Longitude
                    <input v-model="createForm.longitude" name="longitude" type="number" min="-180" max="180" step="any" placeholder="Contoh: 106.816666">
                    <small v-if="createForm.errors.longitude" class="form-field-error">{{ createForm.errors.longitude }}</small>
                </label>
                <button class="button button-primary admin-full-width" type="submit" :disabled="createForm.processing">
                    {{ createForm.processing ? 'Menyimpan...' : 'Tambah kota' }}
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
                    placeholder="Cari kota venue"
                    autocomplete="off"
                    aria-label="Cari kota venue"
                >
            </label>
            <span class="small muted">{{ filteredCities.length }} kota</span>
        </div>

        <div class="card data-list">
            <div class="table-wrap">
                <table class="responsive-table">
                    <thead>
                        <tr>
                            <th>Kota / kabupaten</th>
                            <th>Koordinat</th>
                            <th>Dipakai rencana</th>
                            <th>Vendor katalog</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="city in filteredCities" :key="city.id">
                            <td data-label="Kota / kabupaten"><strong>{{ city.name }}</strong></td>
                            <td data-label="Koordinat">{{ formatCoordinates(city) }}</td>
                            <td data-label="Dipakai rencana">{{ city.weddings_count }}</td>
                            <td data-label="Vendor katalog">{{ city.vendor_catalog_count }}</td>
                            <td data-label="Aksi">
                                <div class="table-actions">
                                    <button class="button button-quiet button-small" type="button" @click="openEditDialog(city)">Ubah</button>
                                    <button class="button button-danger button-small" type="button" @click="openDeleteDialog(city)">Hapus</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredCities.length === 0">
                            <td colspan="5" class="table-empty-cell">
                                <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                    <svg class="table-empty-state-icon" viewBox="12 8 74 78" fill="none" aria-hidden="true">
                                        <path d="M24 10h32l14 14v36a9 9 0 0 1-9 9H24a9 9 0 0 1-9-9V19a9 9 0 0 1 9-9Z" fill="#fff" stroke="var(--sage-dark)" stroke-width="4" stroke-linejoin="round"/>
                                        <path d="M56 11v14h14M27 29h19M27 39h19M27 49h13" stroke="var(--sage)" stroke-width="3.5" stroke-linecap="round"/>
                                        <circle cx="61" cy="57" r="16" fill="var(--sage-light)" stroke="var(--sage-dark)" stroke-width="4"/>
                                        <path d="m72 69 12 12" stroke="var(--sage-dark)" stroke-width="6" stroke-linecap="round"/>
                                        <path d="m56 52 10 10m0-10L56 62" stroke="#bc7c77" stroke-width="4" stroke-linecap="round"/>
                                    </svg>
                                    <strong>{{ props.cities.length ? 'Kota tidak ditemukan' : 'Belum ada kota venue' }}</strong>
                                    <p>{{ props.cities.length ? 'Coba kata kunci pencarian lain.' : 'Impor data koordinat atau tambahkan kota secara manual.' }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog" aria-labelledby="city-edit-title" @close="resetEditDialog">
            <form method="dialog" class="dialog-close-form"><button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah kota">Ã—</button></form>
            <div class="dialog-body">
                <p class="dialog-eyebrow">MASTER DATA KOTA</p>
                <h2 id="city-edit-title" class="dialog-title">Ubah kota venue</h2>
                <p class="dialog-desc">Perbarui nama kota dan koordinatnya. Koordinat dipakai untuk pencocokan vendor.</p>
                <form v-if="editingCity" class="admin-grid-form" @submit.prevent="submitEdit">
                    <label>Nama kota
                        <input v-model="editForm.name" name="name" maxlength="120" required>
                        <small v-if="editForm.errors.name" class="form-field-error">{{ editForm.errors.name }}</small>
                    </label>
                    <label>Latitude
                        <input v-model="editForm.latitude" name="latitude" type="number" min="-90" max="90" step="any">
                        <small v-if="editForm.errors.latitude" class="form-field-error">{{ editForm.errors.latitude }}</small>
                    </label>
                    <label>Longitude
                        <input v-model="editForm.longitude" name="longitude" type="number" min="-180" max="180" step="any">
                        <small v-if="editForm.errors.longitude" class="form-field-error">{{ editForm.errors.longitude }}</small>
                    </label>
                    <div class="dialog-actions admin-full-width">
                        <button class="button button-quiet" type="button" @click="closeEditDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="editForm.processing">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-city-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-city-title" class="dialog-title">Hapus kota ini?</h2>
                <p class="delete-confirm-message">{{ pendingDeleteCity?.name }} akan dihapus dari daftar kota venue.</p>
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
