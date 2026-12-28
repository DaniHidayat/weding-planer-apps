<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import type { InertiaForm } from '@inertiajs/vue3';
import type { BannerFormData } from '../../banner';

type CityOption = {
    id: string;
    name: string;
};

const props = defineProps<{
    form: InertiaForm<BannerFormData>;
    cities: CityOption[];
    idPrefix: string;
    currentImageUrl?: string | null;
    cityName?: string;
}>();

const form = computed(() => props.form);

const fileInput = ref<HTMLInputElement | null>(null);
const previewUrl = ref('');
const fileName = ref('');
const cityQuery = ref(props.cityName ?? '');
const cityOpen = ref(false);
const cityPicker = ref<HTMLElement | null>(null);

const previewSrc = computed(() => previewUrl.value || props.currentImageUrl || '');
const hasExistingImage = computed(() => Boolean(props.currentImageUrl));

const filteredCities = computed<CityOption[]>(() => {
    const query = cityQuery.value.trim().toLocaleLowerCase('id-ID');
    const selectedName = props.cities
        .find((city) => city.id === form.value.target_city_id)
        ?.name.toLocaleLowerCase('id-ID') ?? '';

    if (!query || query === selectedName) {
        return props.cities.slice(0, 50);
    }

    return props.cities
        .filter((city) => city.name.toLocaleLowerCase('id-ID').includes(query))
        .slice(0, 50);
});

watch(
    () => props.cityName,
    (name) => {
        cityQuery.value = name ?? '';
        cityOpen.value = false;
    },
);

function chooseFile(): void {
    fileInput.value?.click();
}

function releasePreview(): void {
    if (previewUrl.value.startsWith('blob:')) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = '';
}

function onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    releasePreview();
    fileName.value = file?.name ?? '';
    form.value.image = file;
    form.value.clearErrors('image');

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
}

function resetFile(): void {
    releasePreview();
    fileName.value = '';
    form.value.image = null;
    form.value.clearErrors('image');

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function handleCityInput(): void {
    form.value.target_city_id = '';
    form.value.clearErrors('target_city_id');
    cityOpen.value = true;
}

function selectCity(city: CityOption): void {
    form.value.target_city_id = city.id;
    form.value.clearErrors('target_city_id');
    cityQuery.value = city.name;
    cityOpen.value = false;
}

function clearCity(): void {
    form.value.target_city_id = '';
    form.value.clearErrors('target_city_id');
    cityQuery.value = '';
    cityOpen.value = true;
}

function handleCityFocusout(event: FocusEvent): void {
    const nextTarget = event.relatedTarget;

    if (!(nextTarget instanceof Node) || !cityPicker.value?.contains(nextTarget)) {
        cityOpen.value = false;
    }
}

function handleCityKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        cityOpen.value = false;
    } else if (event.key === 'ArrowDown' && cityOpen.value && filteredCities.value.length > 0) {
        event.preventDefault();
        document.getElementById(`${props.idPrefix}-banner-city-option-0`)?.focus();
    } else if (event.key === 'Enter' && cityOpen.value && filteredCities.value.length > 0) {
        event.preventDefault();
        selectCity(filteredCities.value[0]);
    }
}

function handleOptionKeydown(event: KeyboardEvent, index: number): void {
    if (event.key === 'Escape') {
        event.preventDefault();
        cityOpen.value = false;
        cityPicker.value?.querySelector<HTMLInputElement>('[data-banner-city-search]')?.focus();
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        const nextIndex = Math.min(index + 1, filteredCities.value.length - 1);
        document.getElementById(`${props.idPrefix}-banner-city-option-${nextIndex}`)?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();

        if (index === 0) {
            cityPicker.value?.querySelector<HTMLInputElement>('[data-banner-city-search]')?.focus();
        } else {
            document.getElementById(`${props.idPrefix}-banner-city-option-${index - 1}`)?.focus();
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        const city = filteredCities.value[index];
        if (city) {
            selectCity(city);
        }
    }
}

onBeforeUnmount(releasePreview);
</script>

<template>
    <div class="admin-grid-form banner-form-grid">
        <label>Judul <span class="banner-required" aria-hidden="true">*</span>
            <input v-model="form.title" :id="`${props.idPrefix}-banner-title`" name="title" maxlength="150" required placeholder="Contoh: Promo Dekorasi Pernikahan">
            <small v-if="form.errors.title" class="form-field-error">{{ form.errors.title }}</small>
        </label>

        <label>Nama Sponsor/Pengiklan
            <input v-model="form.advertiser_name" :id="`${props.idPrefix}-banner-advertiser`" name="advertiser_name" maxlength="150" placeholder="Opsional, contoh: Studio Melati">
            <small v-if="form.errors.advertiser_name" class="form-field-error">{{ form.errors.advertiser_name }}</small>
        </label>

        <label class="admin-full-width">Deskripsi <span class="banner-required" aria-hidden="true">*</span>
            <textarea v-model="form.description" :id="`${props.idPrefix}-banner-description`" name="description" rows="3" maxlength="1000" required placeholder="Tuliskan informasi singkat tentang banner ini."></textarea>
            <small v-if="form.errors.description" class="form-field-error">{{ form.errors.description }}</small>
        </label>

        <div class="banner-upload-field admin-full-width">
            <span class="banner-field-label">Gambar Banner <span class="banner-required" aria-hidden="true">*</span></span>
            <div class="banner-upload-preview" :class="{ 'has-image': previewSrc }">
                <img v-if="previewSrc" :src="previewSrc" :alt="`Pratinjau ${form.title || 'banner'}`">
                <div v-else class="banner-upload-empty">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3" /><circle cx="9" cy="10" r="1.6" /><path d="m4 17 5-4 4 3 3-2 4 3" /></svg>
                    <strong>Belum ada gambar dipilih</strong>
                    <small>Pilih gambar banner untuk melihat pratinjau di sini.</small>
                </div>
            </div>
            <div class="banner-upload-actions">
                <button class="button button-primary button-small" type="button" @click="chooseFile">
                    {{ previewSrc ? 'Ganti gambar' : 'Upload' }}
                </button>
                <button v-if="previewUrl && hasExistingImage" class="button button-quiet button-small" type="button" @click="resetFile">
                    Batalkan
                </button>
                <span class="banner-upload-filename">{{ fileName || (hasExistingImage ? 'Gambar saat ini' : 'Belum ada file dipilih') }}</span>
            </div>
            <input
                :id="`${props.idPrefix}-banner-image`"
                ref="fileInput"
                class="banner-file-input"
                type="file"
                name="image"
                accept="image/jpeg,image/png,image/webp"
                @change="onFileChange"
            >
            <small class="banner-upload-hint">Ukuran ideal 2.4:1 (contoh 1200x500 piksel) agar tampil jelas di slider banner aplikasi mobile.</small>
            <small v-if="form.errors.image" class="form-field-error">{{ form.errors.image }}</small>
        </div>

        <label class="admin-full-width">URL Tujuan (opsional)
            <input v-model="form.target_url" :id="`${props.idPrefix}-banner-target-url`" name="target_url" type="url" maxlength="2048" placeholder="https://...">
            <small>Jika diisi, banner dapat diklik dan membuka tautan ini di tab baru.</small>
            <small v-if="form.errors.target_url" class="form-field-error">{{ form.errors.target_url }}</small>
        </label>

        <label>Urutan Tampil <span class="banner-required" aria-hidden="true">*</span>
            <input v-model.number="form.sort_order" :id="`${props.idPrefix}-banner-sort-order`" name="sort_order" type="number" min="1" max="9999" step="1" required>
            <small>Angka kecil tampil lebih dulu di slider.</small>
            <small v-if="form.errors.sort_order" class="form-field-error">{{ form.errors.sort_order }}</small>
        </label>

        <label>Tanggal Mulai (opsional)
            <input v-model="form.starts_at" :id="`${props.idPrefix}-banner-starts-at`" name="starts_at" type="date">
            <small v-if="form.errors.starts_at" class="form-field-error">{{ form.errors.starts_at }}</small>
        </label>

        <label>Tanggal Selesai (opsional)
            <input v-model="form.ends_at" :id="`${props.idPrefix}-banner-ends-at`" name="ends_at" type="date">
            <small v-if="form.errors.ends_at" class="form-field-error">{{ form.errors.ends_at }}</small>
        </label>

        <div ref="cityPicker" class="banner-choice-field" @focusout="handleCityFocusout">
            <label :for="`${props.idPrefix}-banner-city-search`" class="banner-field-label">Target Kota (kosongkan = tampil di semua kota)</label>
            <div class="city-combobox">
                <input
                    :id="`${props.idPrefix}-banner-city-search`"
                    v-model="cityQuery"
                    type="search"
                    placeholder="Cari kota..."
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-haspopup="listbox"
                    :aria-expanded="cityOpen"
                    :aria-controls="`${props.idPrefix}-banner-city-options`"
                    :aria-invalid="Boolean(form.errors.target_city_id)"
                    data-banner-city-search
                    @focus="cityOpen = true"
                    @input="handleCityInput"
                    @keydown="handleCityKeydown"
                >
                <div
                    v-show="cityOpen"
                    :id="`${props.idPrefix}-banner-city-options`"
                    class="city-combobox-options"
                    role="listbox"
                    aria-label="Hasil pencarian kota"
                >
                    <button
                        class="city-combobox-option banner-city-reset"
                        type="button"
                        role="option"
                        :aria-selected="!form.target_city_id"
                        @mousedown.prevent
                        @click="clearCity"
                    >Semua kota (tanpa target)</button>
                    <template v-if="filteredCities.length">
                        <button
                            v-for="(city, cityIndex) in filteredCities"
                            :id="`${props.idPrefix}-banner-city-option-${cityIndex}`"
                            :key="city.id"
                            class="city-combobox-option"
                            type="button"
                            role="option"
                            :aria-selected="form.target_city_id === city.id"
                            @mousedown.prevent
                            @click="selectCity(city)"
                            @keydown="handleOptionKeydown($event, cityIndex)"
                        >{{ city.name }}</button>
                    </template>
                    <p v-else class="city-combobox-message">Tidak ada kota yang cocok.</p>
                </div>
            </div>
            <small v-if="form.errors.target_city_id" class="form-field-error">{{ form.errors.target_city_id }}</small>
        </div>

        <div class="banner-choice-field">
            <span class="banner-field-label">Aktif</span>
            <div class="banner-choice-group" role="radiogroup" aria-label="Aktif">
                <label :class="{ active: form.is_active }">
                    <input type="radio" :name="`${props.idPrefix}-banner-is-active`" :checked="form.is_active" @change="form.is_active = true"> Ya
                </label>
                <label :class="{ active: !form.is_active }">
                    <input type="radio" :name="`${props.idPrefix}-banner-is-active`" :checked="!form.is_active" @change="form.is_active = false"> Tidak
                </label>
            </div>
            <small v-if="form.errors.is_active" class="form-field-error">{{ form.errors.is_active }}</small>
        </div>

        <div class="banner-choice-field">
            <span class="banner-field-label">Ini Iklan (dipantau di laporan)?</span>
            <div class="banner-choice-group" role="radiogroup" aria-label="Ini Iklan (dipantau di laporan)?">
                <label :class="{ active: form.is_ad }">
                    <input type="radio" :name="`${props.idPrefix}-banner-is-ad`" :checked="form.is_ad" @change="form.is_ad = true"> Ya
                </label>
                <label :class="{ active: !form.is_ad }">
                    <input type="radio" :name="`${props.idPrefix}-banner-is-ad`" :checked="!form.is_ad" @change="form.is_ad = false"> Tidak
                </label>
            </div>
            <small>Tayangan dan klik banner iklan dicatat di laporan iklan.</small>
            <small v-if="form.errors.is_ad" class="form-field-error">{{ form.errors.is_ad }}</small>
        </div>
    </div>
</template>
