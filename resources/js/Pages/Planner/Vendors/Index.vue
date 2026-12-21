<script setup lang="ts">
import { Head, InfiniteScroll, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type VendorTab = 'recommendations' | 'mine';
type VendorStatus = 'candidate' | 'negotiation' | 'fix';

type City = {
    id: string;
    name: string;
};

type VendorCategory = {
    id: string;
    name: string;
};

type CardDetail = {
    label: string;
    value: string;
};

type RecommendedVendor = {
    id: string;
    category: string;
    city: string;
    name: string;
    tagline: string | null;
    description: string | null;
    address: string | null;
    image_url: string | null;
    is_verified: boolean;
    is_featured: boolean;
    card_details: CardDetail[];
    pic: string | null;
    note: string | null;
    price_min: number | null;
    price_max: number | null;
    price_unit: string | null;
    whatsapp: string | null;
};

type MyVendor = {
    id: string;
    category: string;
    name: string;
    phone: string | null;
    pic: string | null;
    website_url: string | null;
    status: VendorStatus;
    status_label: string;
    note: string | null;
};

type VendorForm = {
    category: string;
    name: string;
    phone: string;
    pic: string;
    website_url: string;
    status: VendorStatus;
    note: string;
};

const props = defineProps<{
    vendorTab: VendorTab;
    myVendors: {
        data: MyVendor[];
    };
    myVendorsTotal: number;
    recommendedVendors: {
        data: RecommendedVendor[];
    };
    recommendedVendorCount: number;
    stats: {
        total: number;
        fix: number;
        negotiation: number;
        candidate: number;
    };
    filters: {
        category: string;
    };
    recommendationCity: City | null;
    recommendationCityId: string | null;
    cities: City[];
    vendorCategories: VendorCategory[];
    wedding: {
        bride_name: string;
        groom_name: string;
        venue_city_id: string | null;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const statusOptions: Array<{ value: VendorStatus; label: string }> = [
    { value: 'candidate', label: 'Kandidat' },
    { value: 'negotiation', label: 'Negosiasi' },
    { value: 'fix', label: 'Fix' },
];

const createPopover = ref<HTMLDetailsElement | null>(null);
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingVendor = ref<MyVendor | null>(null);
const deletingVendor = ref<MyVendor | null>(null);
const searchQuery = ref('');
const cityQuery = ref('');
const cityOptionsOpen = ref(false);
const featuredTrack = ref<HTMLDivElement | null>(null);
const featuredIndex = ref(0);

const createForm = useForm<VendorForm>({
    category: '',
    name: '',
    phone: '',
    pic: '',
    website_url: '',
    status: 'candidate',
    note: '',
});
const editForm = useForm<VendorForm>({
    category: '',
    name: '',
    phone: '',
    pic: '',
    website_url: '',
    status: 'candidate',
    note: '',
});
const deleteForm = useForm({});

const filteredCities = computed(() => {
    const query = cityQuery.value.trim().toLocaleLowerCase('id-ID');
    return query
        ? props.cities.filter((city) => city.name.toLocaleLowerCase('id-ID').includes(query))
        : props.cities;
});
const featuredVendors = computed(() => props.recommendedVendors.data
    .filter((vendor) => vendor.is_featured)
    .slice(0, 4));
const filteredMyVendors = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    if (!query) {
        return props.myVendors.data;
    }

    return props.myVendors.data.filter((vendor) => [
        vendor.category,
        vendor.name,
        vendor.phone ?? '',
        vendor.pic ?? '',
        vendor.status_label,
        vendor.note ?? '',
    ].join(' ').toLocaleLowerCase('id-ID').includes(query));
});

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps = computed<WalkthroughStep[]>(() => {
    const steps: WalkthroughStep[] = [
        {
            title: 'Selamat datang di Kontak vendor',
            body: 'Halaman ini membantu kalian mencari rekomendasi vendor dan mengelola vendor pilihan. Ikuti tur singkat untuk mengenal fitur utamanya.',
        },
        {
            target: '[data-tour="vendors-tabs"]',
            title: 'Rekomendasi atau vendor pilihan',
            body: 'Gunakan tab Rekomendasi untuk mencari vendor terkurasi, atau tab Vendor saya untuk mengelola vendor yang sudah kalian pilih.',
        },
    ];

    if (props.vendorTab === 'recommendations') {
        if (props.cities.length) {
            steps.push({
                target: '[data-tour="vendors-discovery"]',
                title: 'Pilih kota',
                body: 'Tentukan kota untuk melihat rekomendasi vendor di wilayah tersebut. Pilihan ini hanya untuk pencarian dan tidak mengubah kota venue.',
            });
        }

        if (featuredVendors.value.length) {
            steps.push({
                target: '[data-tour="vendors-featured"]',
                title: 'Vendor unggulan',
                body: 'Telusuri sorotan vendor pilihan dan gunakan panah untuk melihat lainnya.',
            });
        }

        steps.push({
            target: '[data-tour="vendors-results"]',
            title: 'Pilih vendor',
            body: 'Lihat detail, kisaran harga, dan kontak. Klik Pilih vendor untuk menyimpannya ke daftar Vendor saya, atau hubungi lewat WhatsApp.',
        });
    } else {
        steps.push(
            {
                target: '[data-tour="vendors-add"]',
                title: 'Tambah vendor manual',
                body: 'Simpan nama vendor, kategori, kontak, status, dan catatan negosiasi.',
            },
            {
                target: '[data-tour="vendors-list"]',
                title: 'Kelola vendor pilihan',
                body: 'Cari vendor, lalu gunakan tombol Telepon, WhatsApp, Ubah, atau Hapus pada tiap baris.',
            },
        );
    }

    return steps;
});

function queryString(params: Record<string, string | null | undefined>): string {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value) {
            query.set(key, value);
        }
    });

    const serialized = query.toString();
    return serialized ? `?${serialized}` : '';
}

function tabUrl(tab: VendorTab): string {
    return `/vendors${queryString({
        tab,
        city_id: props.recommendationCityId,
    })}`;
}

function resourceUrl(path: string): string {
    return `${path}${queryString({
        tab: 'mine',
        city_id: props.recommendationCityId,
    })}`;
}

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function formatPriceUnit(unit: string): string {
    return ({
        paket: 'paket',
        pax: 'orang',
        jam: 'jam',
        hari: 'hari',
        item: 'item',
    } as Record<string, string>)[unit] ?? unit;
}

function whatsappUrl(phone: string | null): string | null {
    const digits = (phone ?? '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }

    return `https://wa.me/${digits.startsWith('0') ? `62${digits.slice(1)}` : digits}`;
}

function closeCityOptions(): void {
    window.setTimeout(() => {
        cityOptionsOpen.value = false;
    }, 120);
}

function selectCity(city: City): void {
    cityOptionsOpen.value = false;
    cityQuery.value = '';
    router.get('/vendors', {
        tab: 'recommendations',
        city_id: city.id,
    }, {
        preserveScroll: true,
        reset: ['recommendedVendors'],
    });
}

function applyCategoryFilter(event: Event): void {
    const select = event.currentTarget;
    if (!(select instanceof HTMLSelectElement) || !props.recommendationCityId) {
        return;
    }

    router.get('/vendors', {
        tab: 'recommendations',
        city_id: props.recommendationCityId,
        category: select.value || undefined,
    }, {
        preserveScroll: true,
        reset: ['recommendedVendors'],
    });
}

function scrollFeatured(direction: -1 | 1): void {
    featuredTrack.value?.scrollBy({
        left: featuredTrack.value.clientWidth * 0.8 * direction,
        behavior: 'smooth',
    });
}

function updateFeaturedIndex(): void {
    const track = featuredTrack.value;
    const card = track?.firstElementChild;
    if (!track || !(card instanceof HTMLElement)) {
        featuredIndex.value = 0;
        return;
    }

    const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;
    featuredIndex.value = Math.min(
        featuredVendors.value.length - 1,
        Math.max(0, Math.round(track.scrollLeft / (card.offsetWidth + gap))),
    );
}

function resetForm(form: typeof createForm): void {
    form.defaults({
        category: '',
        name: '',
        phone: '',
        pic: '',
        website_url: '',
        status: 'candidate',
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

    resetForm(createForm);
}

function closeCreatePopover(): void {
    if (createPopover.value) {
        createPopover.value.open = false;
    }
    resetForm(createForm);
}

function submitCreate(): void {
    createForm.post(resourceUrl('/planner/vendors'), {
        preserveScroll: true,
        onSuccess: closeCreatePopover,
    });
}

function openEditDialog(vendor: MyVendor): void {
    editingVendor.value = vendor;
    editForm.defaults({
        category: vendor.category,
        name: vendor.name,
        phone: vendor.phone ?? '',
        pic: vendor.pic ?? '',
        website_url: vendor.website_url ?? '',
        status: vendor.status,
        note: vendor.note ?? '',
    });
    editForm.reset();
    editForm.clearErrors();
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
    editingVendor.value = null;
    resetForm(editForm);
}

function submitEdit(): void {
    if (!editingVendor.value) {
        return;
    }

    editForm.patch(resourceUrl(`/planner/vendors/${editingVendor.value.id}`), {
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(vendor: MyVendor): void {
    deletingVendor.value = vendor;
    deleteForm.clearErrors();
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    deletingVendor.value = null;
    deleteForm.clearErrors();
}

function confirmDelete(): void {
    if (!deletingVendor.value || deleteForm.processing) {
        return;
    }

    deleteForm.delete(resourceUrl(`/planner/vendors/${deletingVendor.value.id}`), {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
    });
}

function chooseRecommendedVendor(vendor: RecommendedVendor): void {
    router.post(`/planner/vendor-recommendations/${vendor.id}`, {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Kontak vendor - Bismillah Nikah" />

    <AppLayout active-page="vendors" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Kontak vendor</h1>
                <p class="page-subtitle">Cari rekomendasi berdasarkan kota mana pun atau kelola vendor pilihanmu.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
                <details v-if="vendorTab === 'mine'" ref="createPopover" class="inline-form" data-tour="vendors-add" @toggle="handleCreatePopoverToggle">
                    <summary class="button button-primary">＋ Tambah manual</summary>
                    <div class="form-popover">
                        <form class="resource-form" @submit.prevent="submitCreate">
                            <div class="form-popover-heading">
                                <strong>Tambah vendor</strong>
                                <button
                                    class="icon-button dialog-close"
                                    type="button"
                                    aria-label="Tutup form"
                                    @click="closeCreatePopover"
                                >×</button>
                            </div>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="new-vendor-category">Kategori</label>
                                    <input id="new-vendor-category" v-model="createForm.category" maxlength="60" required @input="createForm.clearErrors('category')">
                                    <small v-if="createForm.errors.category" class="error">{{ createForm.errors.category }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-vendor-name">Nama vendor</label>
                                    <input id="new-vendor-name" v-model="createForm.name" maxlength="255" required @input="createForm.clearErrors('name')">
                                    <small v-if="createForm.errors.name" class="error">{{ createForm.errors.name }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-vendor-phone">Nomor telepon</label>
                                    <input id="new-vendor-phone" v-model="createForm.phone" type="tel" maxlength="24" @input="createForm.clearErrors('phone')">
                                    <small v-if="createForm.errors.phone" class="error">{{ createForm.errors.phone }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-vendor-pic">Nama PIC</label>
                                    <input id="new-vendor-pic" v-model="createForm.pic" maxlength="255" @input="createForm.clearErrors('pic')">
                                    <small v-if="createForm.errors.pic" class="error">{{ createForm.errors.pic }}</small>
                                </div>
                                <div class="form-field full">
                                    <label for="new-vendor-website">Tautan website / kontak</label>
                                    <input id="new-vendor-website" v-model="createForm.website_url" type="url" maxlength="2048" @input="createForm.clearErrors('website_url')">
                                    <small v-if="createForm.errors.website_url" class="error">{{ createForm.errors.website_url }}</small>
                                </div>
                                <div class="form-field">
                                    <label for="new-vendor-status">Status</label>
                                    <select id="new-vendor-status" v-model="createForm.status" required @change="createForm.clearErrors('status')">
                                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                    </select>
                                    <small v-if="createForm.errors.status" class="error">{{ createForm.errors.status }}</small>
                                </div>
                                <div class="form-field full">
                                    <label for="new-vendor-note">Catatan</label>
                                    <textarea id="new-vendor-note" v-model="createForm.note" maxlength="10000" @input="createForm.clearErrors('note')"></textarea>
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

        <nav class="vendor-tabs" aria-label="Daftar vendor" data-tour="vendors-tabs">
            <Link
                :href="tabUrl('recommendations')"
                class="vendor-tab-link"
                :class="{ active: vendorTab === 'recommendations' }"
                :aria-current="vendorTab === 'recommendations' ? 'page' : undefined"
            >
                Rekomendasi <span>{{ recommendedVendorCount }}</span>
            </Link>
            <Link
                :href="tabUrl('mine')"
                class="vendor-tab-link"
                :class="{ active: vendorTab === 'mine' }"
                :aria-current="vendorTab === 'mine' ? 'page' : undefined"
            >
                Vendor saya <span>{{ stats.total }}</span>
            </Link>
        </nav>

        <section v-if="vendorTab === 'recommendations' && cities.length" class="vendor-discovery" data-tour="vendors-discovery">
            <div class="vendor-discovery-hero">
                <div class="vendor-discovery-hero-copy">
                    <span class="vendor-discovery-eyebrow">PERSIAPAN HARI ISTIMEWA</span>
                    <h2>
                        {{ recommendationCity
                            ? `Temukan vendor pernikahan di ${recommendationCity.name}`
                            : 'Temukan vendor yang cocok untuk kalian' }}
                    </h2>
                    <p>Pilihan vendor terkurasi untuk membantu setiap momen pernikahan terasa lebih istimewa.</p>
                </div>
                <div class="vendor-discovery-hero-art" aria-hidden="true">
                    <span class="vendor-hero-orbit vendor-hero-orbit-one"></span>
                    <span class="vendor-hero-orbit vendor-hero-orbit-two"></span>
                    <svg viewBox="0 0 120 120" fill="none">
                        <path d="M60 105s-34-22-34-53a34 34 0 1 1 68 0c0 31-34 53-34 53Z" />
                        <path d="M60 65a13 13 0 1 0 0-26 13 13 0 0 0 0 26Z" />
                        <path d="M43 85c7-8 12-17 17-28 5 11 10 20 17 28M48 72l-12-4m36 4 12-4" />
                    </svg>
                    <span>Direncanakan dengan hati</span>
                </div>
            </div>

            <div class="vendor-discovery-search">
                <div class="vendor-city-picker">
                    <label for="vendor-city-list-search">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2.3" /></svg>
                        Cari kota rekomendasi
                    </label>
                    <input
                        id="vendor-city-list-search"
                        v-model="cityQuery"
                        type="search"
                        placeholder="Ketik nama kota..."
                        autocomplete="off"
                        aria-controls="vendor-city-options"
                        :aria-expanded="cityOptionsOpen"
                        @focus="cityOptionsOpen = true"
                        @blur="closeCityOptions"
                        @keydown.esc="cityOptionsOpen = false"
                    >
                    <div
                        v-if="cityOptionsOpen"
                        id="vendor-city-options"
                        class="vendor-city-options"
                        role="listbox"
                        aria-label="Pilih kota rekomendasi"
                    >
                        <button
                            v-for="city in filteredCities"
                            :key="city.id"
                            class="vendor-city-option"
                            :class="{ active: recommendationCityId === city.id }"
                            type="button"
                            role="option"
                            :aria-selected="recommendationCityId === city.id"
                            @mousedown.prevent
                            @click="selectCity(city)"
                        >
                            <span>{{ city.name }}</span>
                            <small v-if="city.id === wedding.venue_city_id">Kota venue</small>
                        </button>
                        <p v-if="filteredCities.length === 0" class="vendor-city-empty">Tidak ada kota yang cocok.</p>
                    </div>
                </div>

                <div v-if="recommendationCity" class="vendor-search-current">
                    <span>KOTA TERPILIH</span>
                    <strong>{{ recommendationCity.name }}</strong>
                </div>

                <div v-if="recommendationCity" class="vendor-category-filter">
                    <label for="vendor-category-filter">Kategori vendor</label>
                    <select id="vendor-category-filter" :value="filters.category" @change="applyCategoryFilter">
                        <option value="">Semua kategori</option>
                        <option v-for="category in vendorCategories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                </div>
            </div>

            <div v-if="recommendationCity" class="vendor-recommendation-content">
                <section v-if="featuredVendors.length" class="vendor-featured" aria-labelledby="vendor-featured-title" data-tour="vendors-featured">
                    <div class="vendor-featured-intro">
                        <span class="vendor-section-eyebrow">PILIHAN ADMIN</span>
                        <h2 id="vendor-featured-title">Vendor unggulan</h2>
                        <p>Pilihan istimewa untuk hari pernikahanmu.</p>
                    </div>
                    <div class="vendor-featured-carousel">
                        <div
                            ref="featuredTrack"
                            class="vendor-featured-track"
                            tabindex="0"
                            aria-label="Daftar vendor unggulan"
                            @scroll.passive="updateFeaturedIndex"
                        >
                            <a
                                v-for="vendor in featuredVendors"
                                :key="vendor.id"
                                class="vendor-featured-card"
                                :href="`#vendor-${vendor.id}`"
                                :aria-label="`Lihat detail ${vendor.name}`"
                            >
                                <img v-if="vendor.image_url" :src="vendor.image_url" alt="" loading="lazy">
                                <span v-else class="vendor-featured-placeholder" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.2-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.8-7 10-7 10Z" /></svg>
                                </span>
                                <span class="vendor-featured-copy">
                                    <small>{{ vendor.category }}</small>
                                    <strong>{{ vendor.name }}</strong>
                                    <span>{{ vendor.price_min !== null ? `Mulai ${formatMoney(vendor.price_min)}` : 'Lihat detail vendor' }}</span>
                                </span>
                                <span class="vendor-featured-mark" aria-hidden="true">✦</span>
                            </a>
                        </div>
                        <div class="vendor-featured-controls" aria-label="Kontrol vendor unggulan">
                            <div class="vendor-featured-arrows">
                                <button
                                    class="vendor-featured-arrow"
                                    type="button"
                                    aria-label="Vendor sebelumnya"
                                    :disabled="featuredIndex === 0"
                                    @click="scrollFeatured(-1)"
                                >←</button>
                                <button
                                    class="vendor-featured-arrow"
                                    type="button"
                                    aria-label="Vendor berikutnya"
                                    :disabled="featuredIndex >= featuredVendors.length - 1"
                                    @click="scrollFeatured(1)"
                                >→</button>
                            </div>
                            <div class="vendor-featured-progress" aria-hidden="true">
                                <span :style="{
                                    width: `${100 / featuredVendors.length}%`,
                                    transform: `translateX(${featuredIndex * 100}%)`,
                                }"></span>
                            </div>
                            <span class="vendor-featured-count" aria-live="polite">{{ featuredIndex + 1 }}/{{ featuredVendors.length }}</span>
                        </div>
                    </div>
                </section>

                <section class="vendor-results" aria-labelledby="vendor-results-title" data-tour="vendors-results">
                    <div class="vendor-section-heading vendor-results-heading">
                        <div>
                            <span class="vendor-section-eyebrow">REKOMENDASI MASTER VENDOR</span>
                            <h2 id="vendor-results-title">Vendor untuk {{ recommendationCity.name }}</h2>
                            <p>Bandingkan layanan dan hubungi vendor yang paling sesuai.</p>
                        </div>
                        <span class="vendor-results-count">{{ recommendedVendorCount }} <small>vendor</small></span>
                    </div>

                    <div v-if="recommendedVendorCount === 0" class="card empty-state vendor-empty-state">
                        <template v-if="filters.category">
                            <strong>Tidak ada rekomendasi untuk kategori ini</strong>
                            <p>Coba kategori lain atau lihat semua vendor di {{ recommendationCity.name }}.</p>
                            <Link
                                class="button button-quiet"
                                :href="`/vendors${queryString({ tab: 'recommendations', city_id: recommendationCity.id })}`"
                                preserve-scroll
                            >Lihat semua kategori</Link>
                        </template>
                        <template v-else>
                            <strong>Belum ada rekomendasi di kota ini</strong>
                            <p>Vendor pilihan akan muncul di sini setelah tersedia untuk {{ recommendationCity.name }}.</p>
                        </template>
                    </div>

                    <div v-else>
                        <InfiniteScroll data="recommendedVendors" as="div" :buffer="200">
                            <div class="vendor-results-list">
                                <article
                                    v-for="vendor in recommendedVendors.data"
                                    :id="`vendor-${vendor.id}`"
                                    :key="vendor.id"
                                    class="card vendor-result-card"
                                    data-infinite-item
                                >
                                    <div class="vendor-result-media">
                                        <img v-if="vendor.image_url" :src="vendor.image_url" :alt="`Gambar ${vendor.name}`" loading="lazy">
                                        <div v-else class="vendor-result-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.2-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.8-7 10-7 10Z" /><path d="m9 12 2 2 4-4" /></svg>
                                            <span>{{ vendor.category }}</span>
                                        </div>
                                    </div>

                                    <div class="vendor-result-copy">
                                        <div class="vendor-result-badges">
                                            <span class="recommendation-category">{{ vendor.category }}</span>
                                            <span v-if="vendor.is_verified" class="recommendation-badge verified">Terverifikasi</span>
                                            <span v-if="vendor.is_featured" class="recommendation-badge featured">Unggulan</span>
                                        </div>
                                        <h3>{{ vendor.name }}</h3>
                                        <p class="vendor-result-location">
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2.3" /></svg>
                                            {{ vendor.city }}<template v-if="vendor.address"> · {{ vendor.address }}</template>
                                        </p>
                                        <p v-if="vendor.tagline" class="vendor-result-tagline">{{ vendor.tagline }}</p>
                                        <p v-else-if="vendor.description" class="vendor-result-description">{{ vendor.description }}</p>
                                        <details v-if="vendor.card_details.length || vendor.pic || vendor.note" class="vendor-result-detail-disclosure">
                                            <summary>Lihat detail</summary>
                                            <ul v-if="vendor.card_details.length" class="recommendation-details vendor-result-details">
                                                <li v-for="detail in vendor.card_details" :key="detail.label">
                                                    <span>{{ detail.label }}</span>
                                                    <strong>{{ detail.value }}</strong>
                                                </li>
                                            </ul>
                                            <p v-if="vendor.pic" class="vendor-result-pic">PIC: {{ vendor.pic }}</p>
                                            <p v-if="vendor.note" class="recommendation-note">{{ vendor.note }}</p>
                                        </details>
                                    </div>

                                    <aside class="vendor-result-aside">
                                        <div class="vendor-result-price">
                                            <template v-if="vendor.price_min !== null">
                                                <span class="vendor-result-price-label">{{ vendor.price_max !== null && vendor.price_max !== vendor.price_min ? 'Kisaran harga' : 'Harga mulai' }}</span>
                                                <div class="vendor-result-price-range">
                                                    <strong>
                                                        {{ formatMoney(vendor.price_min) }}
                                                        <span v-if="vendor.price_max !== null && vendor.price_max !== vendor.price_min">– {{ formatMoney(vendor.price_max) }}</span>
                                                    </strong>
                                                </div>
                                                <span v-if="vendor.price_unit" class="vendor-result-price-unit">Harga per {{ formatPriceUnit(vendor.price_unit) }}</span>
                                            </template>
                                            <template v-else>
                                                <span class="vendor-result-price-label">Informasi harga</span>
                                                <strong class="vendor-price-contact">Hubungi vendor</strong>
                                                <span class="vendor-result-price-unit">untuk penawaran</span>
                                            </template>
                                        </div>
                                        <div class="vendor-result-actions">
                                            <button class="button button-primary button-small" type="button" @click="chooseRecommendedVendor(vendor)">＋ Pilih vendor</button>
                                            <a
                                                v-if="whatsappUrl(vendor.whatsapp)"
                                                class="button button-quiet button-small vendor-result-whatsapp-link"
                                                :href="whatsappUrl(vendor.whatsapp) ?? undefined"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >WhatsApp ↗</a>
                                        </div>
                                    </aside>
                                </article>
                            </div>
                            <template #next="{ loading, hasMore }">
                                <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                                    <span class="page-skeleton-status">Memuat rekomendasi berikutnya</span>
                                    <div class="infinite-scroll-skeleton" aria-hidden="true">
                                        <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                        <span class="page-skeleton-line page-skeleton-short-line"></span>
                                        <span class="page-skeleton-line page-skeleton-long-line"></span>
                                    </div>
                                </div>
                                <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                                    Gulir ke bawah untuk memuat rekomendasi berikutnya
                                </div>
                            </template>
                        </InfiniteScroll>
                    </div>
                </section>
            </div>

            <div v-else-if="!recommendationCity" class="card empty-state vendor-empty-state">
                <strong>Pilih kota untuk melihat rekomendasi</strong>
                <p>Pilihan kota ini hanya untuk pencarian dan tidak mengubah kota venue wedding.</p>
            </div>
        </section>

        <div v-else-if="vendorTab === 'recommendations'" class="card empty-state vendor-empty-state">
            <strong>Belum ada pilihan kota</strong>
            <p>Minta admin menambahkan kota di data master terlebih dahulu.</p>
        </div>

        <template v-else>
            <div class="summary-strip">
                <div class="card summary-item summary-item-with-icon">
                    <span class="summary-item-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 10 12 4l9 6v10H3V10Z"></path>
                            <path d="M9 20v-6h6v6M3 10h18"></path>
                        </svg>
                    </span>
                    <div class="summary-item-copy"><small>Semua vendor</small><strong>{{ stats.total }}</strong></div>
                </div>
                <div class="card summary-item summary-item-with-icon">
                    <span class="summary-item-icon completed" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="m8 12 2.5 2.5L16 9"></path>
                        </svg>
                    </span>
                    <div class="summary-item-copy"><small>Fix kerja sama</small><strong>{{ stats.fix }}</strong></div>
                </div>
                <div class="card summary-item summary-item-with-icon">
                    <span class="summary-item-icon vendor-negotiation" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6.5A7.5 7.5 0 1 1 20 11.5Z"></path>
                            <path d="M8 11h8M8 14h5"></path>
                        </svg>
                    </span>
                    <div class="summary-item-copy"><small>Dalam negosiasi</small><strong>{{ stats.negotiation }}</strong></div>
                </div>
                <div class="card summary-item summary-item-with-icon">
                    <span class="summary-item-icon vendor-candidate" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"></path>
                        </svg>
                    </span>
                    <div class="summary-item-copy"><small>Kandidat</small><strong>{{ stats.candidate }}</strong></div>
                </div>
            </div>

            <label class="data-table-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.8"></circle>
                    <path d="m16 16 4.5 4.5"></path>
                </svg>
                <input v-model="searchQuery" type="search" maxlength="100" placeholder="Cari..." autocomplete="off" aria-label="Cari vendor saya">
            </label>

            <div class="card data-list" data-infinite-scroll data-tour="vendors-list">
                <div class="table-wrap">
                    <InfiniteScroll data="myVendors" as="div" :buffer="200">
                        <table id="my-vendors-table" class="responsive-table">
                            <thead>
                                <tr><th>Nama vendor</th><th>Telepon</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="vendor in filteredMyVendors" :key="vendor.id" data-infinite-item>
                                    <td data-label="Vendor">
                                        <div class="budget-row-title">
                                            <i class="budget-color"></i>
                                            <div>
                                                <strong>{{ vendor.name }}</strong>
                                                <small>{{ vendor.category }} · PIC {{ vendor.pic || 'belum ditentukan' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Telepon">
                                        <template v-if="vendor.phone">
                                            <a :href="`tel:${vendor.phone}`">{{ vendor.phone }}</a>
                                            <template v-if="vendor.website_url">
                                                <br>
                                                <a :href="vendor.website_url" target="_blank" rel="noopener noreferrer">Tautan vendor ↗</a>
                                            </template>
                                        </template>
                                        <template v-else>—</template>
                                    </td>
                                    <td data-label="Status"><span class="status-badge" :class="vendor.status">{{ vendor.status_label }}</span></td>
                                    <td data-label="Catatan">{{ vendor.note || '—' }}</td>
                                    <td data-label="Aksi" class="row-actions">
                                        <div class="row-action-buttons">
                                            <template v-if="vendor.phone">
                                                <a class="button button-quiet button-small" :href="`tel:${vendor.phone}`">Telepon</a>
                                                <a
                                                    class="button button-quiet button-small"
                                                    :href="whatsappUrl(vendor.phone) ?? undefined"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >WhatsApp</a>
                                            </template>
                                            <button class="button button-quiet button-small" type="button" @click="openEditDialog(vendor)">Ubah</button>
                                            <button class="button button-danger button-small" type="button" @click="openDeleteDialog(vendor)">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="filteredMyVendors.length === 0">
                                    <td colspan="5">
                                        <div class="empty-state table-empty-state" role="status" aria-live="polite">
                                            <span class="table-empty-state-icon" aria-hidden="true">▤</span>
                                            <strong>{{ searchQuery ? 'Vendor tidak ditemukan' : 'Belum ada vendor pilihan' }}</strong>
                                            <p>{{ searchQuery ? 'Tidak ada data yang cocok. Coba kata kunci lain.' : 'Ambil dari tab Rekomendasi atau tambahkan vendor secara manual.' }}</p>
                                            <Link v-if="!searchQuery" class="button button-quiet" :href="tabUrl('recommendations')">Lihat rekomendasi</Link>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <template #next="{ loading, hasMore }">
                            <div v-if="loading" class="infinite-scroll-sentinel infinite-scroll-loading" role="status" aria-live="polite" aria-busy="true">
                                <span class="page-skeleton-status">Memuat vendor berikutnya</span>
                                <div class="infinite-scroll-skeleton" aria-hidden="true">
                                    <span class="page-skeleton-line page-skeleton-medium-line"></span>
                                    <span class="page-skeleton-line page-skeleton-short-line"></span>
                                    <span class="page-skeleton-line page-skeleton-long-line"></span>
                                </div>
                            </div>
                            <div v-else-if="hasMore" class="infinite-scroll-sentinel" role="status" aria-live="polite">
                                Gulir ke bawah untuk memuat 10 vendor berikutnya
                            </div>
                        </template>
                    </InfiniteScroll>
                </div>
            </div>
        </template>

        <dialog ref="editDialog" class="app-dialog vendor-edit-dialog" aria-labelledby="edit-vendor-title">
            <button class="icon-button dialog-close" type="button" aria-label="Tutup form ubah vendor" @click="closeEditDialog">×</button>
            <div class="dialog-body">
                <p class="dialog-eyebrow">VENDOR PILIHAN</p>
                <h2 id="edit-vendor-title" class="dialog-title">Ubah vendor</h2>
                <form class="resource-form" @submit.prevent="submitEdit">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="edit-vendor-category">Kategori</label>
                            <input id="edit-vendor-category" v-model="editForm.category" maxlength="60" required @input="editForm.clearErrors('category')">
                            <small v-if="editForm.errors.category" class="error">{{ editForm.errors.category }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-vendor-name">Nama vendor</label>
                            <input id="edit-vendor-name" v-model="editForm.name" maxlength="255" required @input="editForm.clearErrors('name')">
                            <small v-if="editForm.errors.name" class="error">{{ editForm.errors.name }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-vendor-phone">Nomor telepon</label>
                            <input id="edit-vendor-phone" v-model="editForm.phone" type="tel" maxlength="24" @input="editForm.clearErrors('phone')">
                            <small v-if="editForm.errors.phone" class="error">{{ editForm.errors.phone }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-vendor-pic">Nama PIC</label>
                            <input id="edit-vendor-pic" v-model="editForm.pic" maxlength="255" @input="editForm.clearErrors('pic')">
                            <small v-if="editForm.errors.pic" class="error">{{ editForm.errors.pic }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-vendor-website">Tautan website / kontak</label>
                            <input id="edit-vendor-website" v-model="editForm.website_url" type="url" maxlength="2048" @input="editForm.clearErrors('website_url')">
                            <small v-if="editForm.errors.website_url" class="error">{{ editForm.errors.website_url }}</small>
                        </div>
                        <div class="form-field">
                            <label for="edit-vendor-status">Status</label>
                            <select id="edit-vendor-status" v-model="editForm.status" required @change="editForm.clearErrors('status')">
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <small v-if="editForm.errors.status" class="error">{{ editForm.errors.status }}</small>
                        </div>
                        <div class="form-field full">
                            <label for="edit-vendor-note">Catatan</label>
                            <textarea id="edit-vendor-note" v-model="editForm.note" maxlength="10000" @input="editForm.clearErrors('note')"></textarea>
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

        <dialog ref="deleteDialog" class="app-dialog delete-confirm-dialog" aria-labelledby="delete-vendor-title">
            <div class="delete-confirm-body">
                <span class="delete-confirm-icon" aria-hidden="true">!</span>
                <p class="dialog-eyebrow">KONFIRMASI HAPUS</p>
                <h2 id="delete-vendor-title" class="dialog-title">Hapus vendor ini?</h2>
                <p class="delete-confirm-message">{{ deletingVendor?.name }} akan dihapus dan tidak dapat dipulihkan.</p>
                <div class="dialog-actions delete-confirm-actions">
                    <button class="button button-quiet" type="button" @click="closeDeleteDialog">Batal</button>
                    <button class="button button-danger" type="button" :disabled="deleteForm.processing" @click="confirmDelete">
                        {{ deleteForm.processing ? 'Menghapus...' : 'Hapus vendor' }}
                    </button>
                </div>
            </div>
        </dialog>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="vendors-walkthrough-v1"
            :steps="walkthroughSteps"
        />
    </AppLayout>
</template>
