<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import BannerFormFields from '../../../Components/Admin/BannerFormFields.vue';
import { emptyBannerForm, type BannerFormData } from '../../../banner';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type City = {
    id: string;
    name: string;
};

type Banner = {
    id: string;
    title: string;
    advertiser_name: string | null;
    description: string;
    image_url: string | null;
    target_url: string | null;
    sort_order: number;
    starts_at: string | null;
    ends_at: string | null;
    target_city_id: string | null;
    target_city_name: string | null;
    is_active: boolean;
    is_ad: boolean;
    impressions: number;
    clicks: number;
    status: 'live' | 'scheduled' | 'ended' | 'inactive';
    status_label: string;
    created_at_label: string;
};

const props = defineProps<{
    sections: AdminSection[];
    banners: Banner[];
    cities: City[];
    urls: {
        dashboard: string;
        users: string;
        settings: string;
        password: string;
        logout: string;
        banners?: string;
        store: string;
        updateBase: string;
        destroyBase: string;
    };
    userName: string;
}>();

const createForm = useForm<BannerFormData>(emptyBannerForm());
const editForm = useForm<BannerFormData>(emptyBannerForm());
editForm.transform((data) => ({ ...data, _method: 'PUT' }));

const createFormKey = ref(0);
const editFormKey = ref(0);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingBanner = ref<Banner | null>(null);
const pendingDeleteBanner = ref<Banner | null>(null);
const deleteProcessing = ref(false);
const editCityName = ref('');

const adBanners = computed(() => props.banners.filter((banner) => banner.is_ad));
const adTotals = computed(() => {
    const impressions = adBanners.value.reduce((sum, banner) => sum + banner.impressions, 0);
    const clicks = adBanners.value.reduce((sum, banner) => sum + banner.clicks, 0);

    return {
        impressions,
        clicks,
        ctr: impressions > 0 ? (clicks / impressions) * 100 : 0,
    };
});

function formatNumber(value: number): string {
    return new Intl.NumberFormat('id-ID').format(value);
}

function formatPercent(value: number): string {
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value)}%`;
}

function ctr(banner: Banner): number {
    return banner.impressions > 0 ? (banner.clicks / banner.impressions) * 100 : 0;
}

function formatDate(value: string): string {
    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function scheduleLabel(banner: Banner): string {
    if (banner.starts_at && banner.ends_at) {
        return `${formatDate(banner.starts_at)} – ${formatDate(banner.ends_at)}`;
    }

    if (banner.starts_at) {
        return `Mulai ${formatDate(banner.starts_at)}`;
    }

    if (banner.ends_at) {
        return `Sampai ${formatDate(banner.ends_at)}`;
    }

    return 'Tanpa batas waktu';
}

function resetCreateForm(): void {
    createForm.reset();
    createForm.clearErrors();
    createFormKey.value += 1;
}

function submitCreate(): void {
    if (!createForm.image) {
        createForm.setError('image', 'Pilih gambar banner terlebih dahulu.');
        return;
    }

    createForm.post(props.urls.store, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createFormKey.value += 1;
        },
    });
}

function openEditDialog(banner: Banner): void {
    editingBanner.value = banner;
    Object.assign(editForm, {
        title: banner.title,
        advertiser_name: banner.advertiser_name ?? '',
        description: banner.description,
        image: null,
        target_url: banner.target_url ?? '',
        sort_order: banner.sort_order,
        starts_at: banner.starts_at ?? '',
        ends_at: banner.ends_at ?? '',
        target_city_id: banner.target_city_id ?? '',
        is_active: banner.is_active,
        is_ad: banner.is_ad,
    });
    editCityName.value = banner.target_city_name ?? '';
    editForm.clearErrors();
    editFormKey.value += 1;
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
}

function resetEditDialog(): void {
    editingBanner.value = null;
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingBanner.value) {
        return;
    }

    editForm.post(`${props.urls.updateBase}${editingBanner.value.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(banner: Banner): void {
    pendingDeleteBanner.value = banner;
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    pendingDeleteBanner.value = null;
}

function confirmDelete(): void {
    if (!pendingDeleteBanner.value) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(`${props.urls.destroyBase}${pendingDeleteBanner.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Banner slider — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="banners"
        page-title="Banner slider"
    >
        <header class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Banner slider</h1>
                <p class="page-subtitle">Kelola banner yang tampil di slider dashboard aplikasi. Jika belum ada banner aktif, slider tidak ditampilkan.</p>
            </div>
        </header>

        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah banner</h2>
            <p class="page-subtitle">Banner tampil dengan rasio 2.4:1 dan ukurannya menyesuaikan layar desktop maupun mobile.</p>
            <form enctype="multipart/form-data" @submit.prevent="submitCreate">
                <BannerFormFields
                    :key="createFormKey"
                    :form="createForm"
                    :cities="props.cities"
                    id-prefix="create"
                />
                <div class="banner-form-actions">
                    <button class="button button-primary" type="submit" :disabled="createForm.processing">
                        {{ createForm.processing ? 'Menyimpan...' : 'Upload banner' }}
                    </button>
                    <button class="button button-quiet" type="button" :disabled="createForm.processing" @click="resetCreateForm">
                        Reset
                    </button>
                </div>
            </form>
        </section>

        <section v-if="adBanners.length" class="card card-pad admin-form-card">
            <h2 class="section-title">Laporan iklan</h2>
            <p class="page-subtitle">Hanya banner yang ditandai "Ini Iklan" yang dihitung pada laporan ini.</p>
            <div class="banner-report-grid">
                <div class="banner-report-stat">
                    <small>Banner iklan</small>
                    <strong>{{ adBanners.length }}</strong>
                </div>
                <div class="banner-report-stat">
                    <small>Total tayangan</small>
                    <strong>{{ formatNumber(adTotals.impressions) }}</strong>
                </div>
                <div class="banner-report-stat">
                    <small>Total klik</small>
                    <strong>{{ formatNumber(adTotals.clicks) }}</strong>
                </div>
                <div class="banner-report-stat">
                    <small>CTR rata-rata</small>
                    <strong>{{ formatPercent(adTotals.ctr) }}</strong>
                </div>
            </div>
        </section>

        <section class="card card-pad">
            <div class="section-head">
                <h2 class="section-title">Daftar banner</h2>
                <span class="page-subtitle">{{ props.banners.length }} banner</span>
            </div>

            <div v-if="props.banners.length" class="banner-admin-list">
                <article v-for="banner in props.banners" :key="banner.id" class="banner-admin-item">
                    <div class="banner-admin-thumb">
                        <img v-if="banner.image_url" :src="banner.image_url" :alt="`Gambar banner ${banner.title}`" loading="lazy">
                    </div>

                    <div class="banner-admin-info">
                        <h3 class="banner-admin-title">
                            <span>{{ banner.title }}</span>
                            <span class="status-badge" :class="banner.status">{{ banner.status_label }}</span>
                            <span v-if="banner.is_ad" class="banner-tag banner-tag-ad">Iklan</span>
                            <span v-else class="banner-tag">Non-iklan</span>
                        </h3>
                        <span v-if="banner.advertiser_name" class="banner-admin-advertiser">{{ banner.advertiser_name }}</span>
                        <p class="banner-admin-desc">{{ banner.description }}</p>
                        <ul class="banner-admin-meta">
                            <li><strong>Urutan</strong> {{ banner.sort_order }}</li>
                            <li><strong>Jadwal</strong> {{ scheduleLabel(banner) }}</li>
                            <li><strong>Target</strong> {{ banner.target_city_name ?? 'Semua kota' }}</li>
                            <li v-if="banner.target_url">
                                <strong>URL</strong>
                                <a :href="banner.target_url" target="_blank" rel="noopener noreferrer">{{ banner.target_url }}</a>
                            </li>
                        </ul>
                        <div v-if="banner.is_ad" class="banner-admin-stats">
                            <span class="banner-stat-pill"><span>Tayangan</span> {{ formatNumber(banner.impressions) }}</span>
                            <span class="banner-stat-pill"><span>Klik</span> {{ formatNumber(banner.clicks) }}</span>
                            <span class="banner-stat-pill"><span>CTR</span> {{ formatPercent(ctr(banner)) }}</span>
                        </div>
                    </div>

                    <div class="banner-admin-actions">
                        <button class="button button-quiet button-small" type="button" @click="openEditDialog(banner)">Edit</button>
                        <button class="button button-danger button-small" type="button" @click="openDeleteDialog(banner)">Hapus</button>
                    </div>
                </article>
            </div>

            <div v-else class="empty-state">
                <strong>Belum ada banner</strong>
                <p>Tambahkan banner pertama lewat form di atas. Selama belum ada banner aktif, slider tidak muncul di dashboard.</p>
            </div>
        </section>

        <dialog ref="editDialog" class="app-dialog admin-banner-dialog" aria-labelledby="banner-edit-title" @close="resetEditDialog">
            <form method="dialog" class="dialog-close-form">
                <button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah banner">&times;</button>
            </form>
            <div class="dialog-body">
                <p class="dialog-eyebrow">BANNER SLIDER</p>
                <h2 id="banner-edit-title" class="dialog-title">Ubah banner</h2>
                <form v-if="editingBanner" enctype="multipart/form-data" @submit.prevent="submitEdit">
                    <BannerFormFields
                        :key="editFormKey"
                        :form="editForm"
                        :cities="props.cities"
                        id-prefix="edit"
                        :current-image-url="editingBanner.image_url"
                        :city-name="editCityName"
                    />
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" :disabled="editForm.processing" @click="closeEditDialog">Batal</button>
                        <button class="button button-primary" type="submit" :disabled="editForm.processing">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-banner-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-banner-title" class="dialog-title">Hapus banner ini?</h2>
                <p class="delete-confirm-message">{{ pendingDeleteBanner?.title }} akan dihapus dari slider banner.</p>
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
