<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import AdminLayout from '../../../../Layouts/AdminLayout.vue';

type AdminSection = {
    key: string;
    label: string;
    url: string;
};

type City = {
    id: string;
    name: string;
};

type VisibilityRule = {
    key: string;
    equals?: string | number | boolean;
    contains?: string;
};

type VendorCategoryField = {
    key: string;
    label: string;
    type: string;
    group?: string | null;
    required?: boolean;
    unit?: string | null;
    options?: string[];
    visible_if?: VisibilityRule | null;
};

type VendorCategory = {
    id: string;
    name: string;
    field_schema: VendorCategoryField[] | null;
};

type Vendor = {
    id: string;
    city_id: string;
    city_name: string;
    vendor_category_id: string;
    category_name: string;
    name: string;
    tagline: string | null;
    description: string | null;
    address: string | null;
    price_min: number | null;
    price_max: number | null;
    price_unit: string | null;
    phone: string | null;
    whatsapp: string | null;
    email: string | null;
    pic: string | null;
    instagram: string | null;
    image_url: string | null;
    website_url: string | null;
    video_url: string | null;
    note: string | null;
    status: 'draft' | 'published' | 'archived';
    is_verified: boolean;
    is_featured: boolean;
    attributes: Record<string, unknown>;
};

type RangeValue = {
    min: string;
    max: string;
};

type AttributeValue = string | number | boolean | string[] | RangeValue;

type VendorFormData = {
    city_id: string;
    vendor_category_id: string;
    name: string;
    tagline: string;
    description: string;
    address: string;
    price_min: string;
    price_max: string;
    price_unit: string;
    phone: string;
    whatsapp: string;
    email: string;
    pic: string;
    instagram: string;
    image: File | null;
    website_url: string;
    video_url: string;
    note: string;
    status: 'draft' | 'published' | 'archived';
    is_verified: boolean;
    is_featured: boolean;
    attributes: Record<string, AttributeValue>;
    attributes_list: Record<string, string>;
};

type VendorForm = ReturnType<typeof useForm<VendorFormData>>;
type FieldGroup = {
    name: string;
    fields: VendorCategoryField[];
};

const props = defineProps<{
    sections: AdminSection[];
    cities: City[];
    categories: VendorCategory[];
    vendors: Vendor[];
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

const emptyForm = (): VendorFormData => ({
    city_id: '',
    vendor_category_id: '',
    name: '',
    tagline: '',
    description: '',
    address: '',
    price_min: '',
    price_max: '',
    price_unit: '',
    phone: '',
    whatsapp: '',
    email: '',
    pic: '',
    instagram: '',
    image: null,
    website_url: '',
    video_url: '',
    note: '',
    status: 'draft',
    is_verified: false,
    is_featured: false,
    attributes: {},
    attributes_list: {},
});

const createForm = useForm<VendorFormData>(emptyForm());
const editForm = useForm<VendorFormData>(emptyForm());
const searchQuery = ref('');
const createCityQuery = ref('');
const editCityQuery = ref('');
const createCityOptionsOpen = ref(false);
const editCityOptionsOpen = ref(false);
const createCityPicker = ref<HTMLElement | null>(null);
const editCityPicker = ref<HTMLElement | null>(null);
const createImageInput = ref<HTMLInputElement | null>(null);
const editImageInput = ref<HTMLInputElement | null>(null);
const createImagePreview = ref('');
const editImagePreview = ref('');
const editDialog = ref<HTMLDialogElement | null>(null);
const deleteDialog = ref<HTMLDialogElement | null>(null);
const editingVendor = ref<Vendor | null>(null);
const pendingDeleteVendor = ref<Vendor | null>(null);
const deleteProcessing = ref(false);

const createCategory = computed(() => props.categories.find(
    (category) => category.id === createForm.vendor_category_id,
) ?? null);
const editCategory = computed(() => props.categories.find(
    (category) => category.id === editForm.vendor_category_id,
) ?? null);
const createFieldGroups = computed(() => groupFields(createCategory.value?.field_schema ?? []));
const editFieldGroups = computed(() => groupFields(editCategory.value?.field_schema ?? []));
const filteredCreateCities = computed(() => filterCities(createCityQuery.value));
const filteredEditCities = computed(() => filterCities(editCityQuery.value));
const filteredVendors = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    if (!query) {
        return props.vendors;
    }

    return props.vendors.filter((vendor) => [
        vendor.name,
        vendor.city_name,
        vendor.category_name,
        vendor.phone,
        vendor.pic,
    ].some((value) => value?.toLocaleLowerCase('id-ID').includes(query)));
});

function filterCities(query: string): City[] {
    const term = query.trim().toLocaleLowerCase('id-ID');

    return term
        ? props.cities.filter((city) => city.name.toLocaleLowerCase('id-ID').includes(term))
        : [];
}

function groupFields(fields: VendorCategoryField[]): FieldGroup[] {
    const groups = new Map<string, VendorCategoryField[]>();

    fields.forEach((field) => {
        const groupName = field.group || 'Detail kategori';
        groups.set(groupName, [...(groups.get(groupName) ?? []), field]);
    });

    return Array.from(groups, ([name, groupedFields]) => ({ name, fields: groupedFields }));
}

function emptyCategoryValues(categoryId: string): Pick<VendorFormData, 'attributes' | 'attributes_list'> {
    const attributes: Record<string, AttributeValue> = {};
    const attributesList: Record<string, string> = {};
    const category = props.categories.find((item) => item.id === categoryId);

    category?.field_schema?.forEach((field) => {
        if (field.type === 'list') {
            attributesList[field.key] = '';
        } else if (field.type === 'boolean') {
            attributes[field.key] = false;
        } else if (field.type === 'multiselect') {
            attributes[field.key] = [];
        } else if (field.type === 'range') {
            attributes[field.key] = { min: '', max: '' };
        } else {
            attributes[field.key] = '';
        }
    });

    return { attributes, attributes_list: attributesList };
}

function categoryValues(
    categoryId: string,
    savedAttributes: Record<string, unknown> = {},
): Pick<VendorFormData, 'attributes' | 'attributes_list'> {
    const values = emptyCategoryValues(categoryId);
    const category = props.categories.find((item) => item.id === categoryId);

    category?.field_schema?.forEach((field) => {
        const savedValue = savedAttributes[field.key];

        if (field.type === 'list') {
            values.attributes_list[field.key] = Array.isArray(savedValue)
                ? savedValue.map(String).join('\n')
                : typeof savedValue === 'string' ? savedValue : '';
        } else if (field.type === 'boolean') {
            values.attributes[field.key] = Boolean(savedValue);
        } else if (field.type === 'multiselect') {
            values.attributes[field.key] = Array.isArray(savedValue) ? savedValue.map(String) : [];
        } else if (field.type === 'range') {
            const range = isObjectValue(savedValue) ? savedValue : {};
            values.attributes[field.key] = {
                min: stringValue(range.min),
                max: stringValue(range.max),
            };
        } else if (typeof savedValue === 'string' || typeof savedValue === 'number') {
            values.attributes[field.key] = String(savedValue);
        }
    });

    return values;
}

function isObjectValue(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function stringValue(value: unknown): string {
    return value === null || value === undefined ? '' : String(value);
}

function handleCategoryChange(form: VendorForm): void {
    Object.assign(form, emptyCategoryValues(form.vendor_category_id));
}

function selectCity(form: VendorForm, city: City, mode: 'create' | 'edit'): void {
    form.city_id = city.id;
    form.clearErrors('city_id');

    if (mode === 'create') {
        createCityQuery.value = city.name;
        createCityOptionsOpen.value = false;
    } else {
        editCityQuery.value = city.name;
        editCityOptionsOpen.value = false;
    }
}

function handleCityInput(form: VendorForm): void {
    form.city_id = '';
    form.clearErrors('city_id');
}

function handleCityFocusout(event: FocusEvent, mode: 'create' | 'edit'): void {
    const picker = mode === 'create' ? createCityPicker.value : editCityPicker.value;
    const nextTarget = event.relatedTarget;

    if (!(nextTarget instanceof Node) || !picker?.contains(nextTarget)) {
        if (mode === 'create') {
            createCityOptionsOpen.value = false;
        } else {
            editCityOptionsOpen.value = false;
        }
    }
}

function handleCityKeydown(
    event: KeyboardEvent,
    cities: City[],
    mode: 'create' | 'edit',
): void {
    const open = mode === 'create' ? createCityOptionsOpen : editCityOptionsOpen;

    if (event.key === 'Escape') {
        open.value = false;
    } else if (event.key === 'ArrowDown' && cities.length > 0) {
        event.preventDefault();
        document.getElementById(`${mode}-vendor-city-option-0`)?.focus();
    } else if (event.key === 'Enter' && open.value && cities.length > 0) {
        event.preventDefault();
        selectCity(mode === 'create' ? createForm : editForm, cities[0], mode);
    }
}

function handleCityOptionKeydown(
    event: KeyboardEvent,
    index: number,
    cities: City[],
    mode: 'create' | 'edit',
): void {
    if (event.key === 'Escape') {
        event.preventDefault();
        if (mode === 'create') {
            createCityOptionsOpen.value = false;
            createCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
        } else {
            editCityOptionsOpen.value = false;
            editCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
        }
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        document.getElementById(`${mode}-vendor-city-option-${Math.min(index + 1, cities.length - 1)}`)?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (index === 0) {
            if (mode === 'create') {
                createCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
            } else {
                editCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
            }
        } else {
            document.getElementById(`${mode}-vendor-city-option-${index - 1}`)?.focus();
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        selectCity(mode === 'create' ? createForm : editForm, cities[index], mode);
    }
}

function isFieldVisible(form: VendorForm, field: VendorCategoryField): boolean {
    const rule = field.visible_if;
    if (!rule) {
        return true;
    }

    const value = form.attributes[rule.key];
    if (Object.prototype.hasOwnProperty.call(rule, 'equals')) {
        return String(value) === String(rule.equals);
    }

    if (Object.prototype.hasOwnProperty.call(rule, 'contains')) {
        return Array.isArray(value) && value.includes(rule.contains ?? '');
    }

    return true;
}

function fieldIsRequired(form: VendorForm, field: VendorCategoryField): boolean {
    return Boolean(field.required && isFieldVisible(form, field));
}

function updateAttribute(form: VendorForm, key: string, value: AttributeValue): void {
    form.attributes[key] = value;
    form.clearErrors(`attributes.${key}`);
}

function updateTextAttribute(form: VendorForm, key: string, event: Event): void {
    updateAttribute(form, key, (event.target as HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement).value);
}

function updateBooleanAttribute(form: VendorForm, key: string, event: Event): void {
    updateAttribute(form, key, (event.target as HTMLInputElement).checked);
}

function updateMultiSelectAttribute(form: VendorForm, key: string, event: Event): void {
    const select = event.target as HTMLSelectElement;
    updateAttribute(form, key, Array.from(select.selectedOptions, (option) => option.value));
}

function isRangeValue(value: AttributeValue | undefined): value is RangeValue {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function rangePart(form: VendorForm, key: string, part: 'min' | 'max'): string {
    const value = form.attributes[key];
    return isRangeValue(value) ? value[part] : '';
}

function selectedOptions(form: VendorForm, key: string): string[] {
    const value = form.attributes[key];
    return Array.isArray(value) ? value : [];
}

function updateRangeAttribute(form: VendorForm, key: string, part: 'min' | 'max', event: Event): void {
    const currentValue = form.attributes[key];
    const range = isRangeValue(currentValue) ? currentValue : { min: '', max: '' };

    form.attributes[key] = {
        ...range,
        [part]: (event.target as HTMLInputElement).value,
    };
    form.clearErrors(`attributes.${key}.${part}`);
}

function fieldError(form: VendorForm, field: VendorCategoryField): string {
    const key = field.type === 'list'
        ? `attributes_list.${field.key}`
        : `attributes.${field.key}`;
    const candidates = [key, `${key}.min`, `${key}.max`];

    for (const candidate of candidates) {
        const error = Object.entries(form.errors).find(([errorKey]) => errorKey === candidate)?.[1];
        if (error) {
            return error;
        }
    }

    return '';
}

function setImage(form: VendorForm, event: Event, mode: 'create' | 'edit'): void {
    const input = event.target as HTMLInputElement;
    const image = input.files?.[0] ?? null;
    form.image = image;
    form.clearErrors('image');

    const preview = mode === 'create' ? createImagePreview : editImagePreview;
    releasePreview(preview);

    if (image) {
        preview.value = URL.createObjectURL(image);
    }
}

function releasePreview(preview: typeof createImagePreview): void {
    if (preview.value.startsWith('blob:')) {
        URL.revokeObjectURL(preview.value);
    }
    preview.value = '';
}

function resetImageInput(input: typeof createImageInput): void {
    if (input.value) {
        input.value.value = '';
    }
}

function submitCreate(): void {
    if (!createForm.city_id) {
        createForm.setError('city_id', 'Pilih kota dari hasil pencarian.');
        createCityOptionsOpen.value = true;
        createCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
        return;
    }

    createForm.post(props.urls.store, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createCityQuery.value = '';
            createCityOptionsOpen.value = false;
            releasePreview(createImagePreview);
            resetImageInput(createImageInput);
        },
    });
}

function openEditDialog(vendor: Vendor): void {
    editingVendor.value = vendor;
    const values = emptyForm();
    Object.assign(values, {
        city_id: vendor.city_id,
        vendor_category_id: vendor.vendor_category_id,
        name: vendor.name,
        tagline: vendor.tagline ?? '',
        description: vendor.description ?? '',
        address: vendor.address ?? '',
        price_min: stringValue(vendor.price_min),
        price_max: stringValue(vendor.price_max),
        price_unit: vendor.price_unit ?? '',
        phone: vendor.phone ?? '',
        whatsapp: vendor.whatsapp ?? '',
        email: vendor.email ?? '',
        pic: vendor.pic ?? '',
        instagram: vendor.instagram ?? '',
        website_url: vendor.website_url ?? '',
        video_url: vendor.video_url ?? '',
        note: vendor.note ?? '',
        status: vendor.status,
        is_verified: vendor.is_verified,
        is_featured: vendor.is_featured,
        ...categoryValues(vendor.vendor_category_id, vendor.attributes),
    });
    Object.assign(editForm, values);
    editForm.clearErrors();
    editCityQuery.value = vendor.city_name;
    editCityOptionsOpen.value = false;
    releasePreview(editImagePreview);
    resetImageInput(editImageInput);
    void nextTick(() => editDialog.value?.showModal());
}

function closeEditDialog(): void {
    editDialog.value?.close();
}

function resetEditDialog(): void {
    editingVendor.value = null;
    editCityOptionsOpen.value = false;
    editForm.clearErrors();
    releasePreview(editImagePreview);
    resetImageInput(editImageInput);
}

function submitEdit(): void {
    if (!editingVendor.value) {
        return;
    }

    if (!editForm.city_id) {
        editForm.setError('city_id', 'Pilih kota dari hasil pencarian.');
        editCityOptionsOpen.value = true;
        editCityPicker.value?.querySelector<HTMLInputElement>('[data-city-search]')?.focus();
        return;
    }

    editForm.transform((data) => ({ ...data, _method: 'PUT' }));
    editForm.post(`${props.urls.updateBase}${editingVendor.value.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: closeEditDialog,
    });
}

function openDeleteDialog(vendor: Vendor): void {
    pendingDeleteVendor.value = vendor;
    void nextTick(() => deleteDialog.value?.showModal());
}

function closeDeleteDialog(): void {
    deleteDialog.value?.close();
    pendingDeleteVendor.value = null;
}

function confirmDelete(): void {
    if (!pendingDeleteVendor.value) {
        return;
    }

    deleteProcessing.value = true;
    router.delete(`${props.urls.destroyBase}${pendingDeleteVendor.value.id}`, {
        preserveScroll: true,
        onSuccess: closeDeleteDialog,
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}

function formatPrice(price: number | null): string {
    return price === null ? '—' : `Rp${new Intl.NumberFormat('id-ID').format(price)}`;
}

function handleOutsideCityClick(event: MouseEvent): void {
    const target = event.target;
    if (!(target instanceof Node)) {
        return;
    }

    if (!createCityPicker.value?.contains(target)) {
        createCityOptionsOpen.value = false;
    }
    if (!editCityPicker.value?.contains(target)) {
        editCityOptionsOpen.value = false;
    }
}

onMounted(() => document.addEventListener('click', handleOutsideCityClick));
onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideCityClick);
    releasePreview(createImagePreview);
    releasePreview(editImagePreview);
});
</script>

<template>
    <Head title="Katalog vendor — Admin Bismillah Nikah" />
    <AdminLayout
        :sections="props.sections"
        :user-name="props.userName"
        :urls="props.urls"
        active-page="vendors"
        page-title="Katalog vendor"
    >
        <div class="admin-tabs">
            <template v-for="section in props.sections" :key="section.key">
                <Link
                    v-if="section.key === 'cities' || section.key === 'vendors'"
                    :class="{ active: section.key === 'vendors' }"
                    :href="section.url"
                    :aria-current="section.key === 'vendors' ? 'page' : undefined"
                >{{ section.label }}</Link>
                <a
                    v-else
                    :class="{ active: section.key === 'vendors' }"
                    :href="section.url"
                    :aria-current="section.key === 'vendors' ? 'page' : undefined"
                >{{ section.label }}</a>
            </template>
        </div>

        <header class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Katalog vendor</h1>
                <p class="page-subtitle">Data di sini dipakai bersama oleh seluruh customer.</p>
            </div>
        </header>

        <section class="card card-pad admin-form-card">
            <h2 class="section-title">Tambah vendor rekomendasi</h2>
            <p class="page-subtitle">Vendor ini akan direkomendasikan kepada customer yang memilih kota dan kategori yang sama.</p>
            <form class="admin-vendor-editor-form" enctype="multipart/form-data" @submit.prevent="submitCreate">
                <div class="admin-grid-form admin-vendor-form">
                    <div class="admin-vendor-section-heading admin-full-width">
                        <strong>Informasi umum</strong>
                        <small>Data ini ditampilkan pada rekomendasi vendor.</small>
                    </div>

                    <div ref="createCityPicker" class="admin-vendor-city-field" @focusout="handleCityFocusout($event, 'create')">
                        <label for="create-vendor-city-search">Kota <span aria-hidden="true">*</span></label>
                        <div class="city-combobox">
                            <input
                                id="create-vendor-city-search"
                                v-model="createCityQuery"
                                type="search"
                                placeholder="Cari nama kota..."
                                autocomplete="off"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-haspopup="listbox"
                                :aria-expanded="createCityOptionsOpen"
                                aria-controls="create-vendor-city-options"
                                :aria-invalid="Boolean(createForm.errors.city_id)"
                                required
                                @focus="createCityOptionsOpen = true"
                                @input="handleCityInput(createForm)"
                                @keydown="handleCityKeydown($event, filteredCreateCities, 'create')"
                            >
                            <div
                                v-show="createCityOptionsOpen"
                                id="create-vendor-city-options"
                                class="city-combobox-options"
                                role="listbox"
                                aria-label="Hasil pencarian kota"
                            >
                                <p v-if="!createCityQuery.trim()" class="city-combobox-message">Ketik nama kota untuk mencari.</p>
                                <template v-else-if="filteredCreateCities.length">
                                    <button
                                        v-for="(city, index) in filteredCreateCities"
                                        :id="`create-vendor-city-option-${index}`"
                                        :key="city.id"
                                        class="city-combobox-option"
                                        type="button"
                                        role="option"
                                        :aria-selected="createForm.city_id === city.id"
                                        @mousedown.prevent
                                        @click="selectCity(createForm, city, 'create')"
                                        @keydown="handleCityOptionKeydown($event, index, filteredCreateCities, 'create')"
                                    >{{ city.name }}</button>
                                </template>
                                <p v-else class="city-combobox-message">Tidak ada kota yang cocok.</p>
                            </div>
                        </div>
                        <small v-if="createForm.errors.city_id" class="form-field-error">{{ createForm.errors.city_id }}</small>
                        <input type="hidden" name="city_id" :value="createForm.city_id">
                    </div>

                    <label>Kategori
                        <select v-model="createForm.vendor_category_id" required @change="handleCategoryChange(createForm)">
                            <option value="">Pilih kategori</option>
                            <option v-for="category in props.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                        <small v-if="createForm.errors.vendor_category_id" class="form-field-error">{{ createForm.errors.vendor_category_id }}</small>
                    </label>

                    <label>Nama vendor
                        <input v-model="createForm.name" maxlength="255" required>
                        <small v-if="createForm.errors.name" class="form-field-error">{{ createForm.errors.name }}</small>
                    </label>
                    <label>Tagline
                        <input v-model="createForm.tagline" maxlength="120" placeholder="Ringkasan singkat vendor">
                        <small v-if="createForm.errors.tagline" class="form-field-error">{{ createForm.errors.tagline }}</small>
                    </label>
                    <label class="admin-full-width">Deskripsi
                        <textarea v-model="createForm.description" rows="3" maxlength="10000"></textarea>
                        <small v-if="createForm.errors.description" class="form-field-error">{{ createForm.errors.description }}</small>
                    </label>
                    <label>Harga mulai
                        <span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input v-model="createForm.price_min" type="number" min="0" step="1"></span>
                        <small v-if="createForm.errors.price_min" class="form-field-error">{{ createForm.errors.price_min }}</small>
                    </label>
                    <label>Harga maksimum
                        <span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input v-model="createForm.price_max" type="number" min="0" step="1"></span>
                        <small v-if="createForm.errors.price_max" class="form-field-error">{{ createForm.errors.price_max }}</small>
                    </label>
                    <label>Satuan harga
                        <select v-model="createForm.price_unit">
                            <option value="">Pilih satuan</option>
                            <option value="paket">per paket</option>
                            <option value="pax">per pax</option>
                            <option value="jam">per jam</option>
                            <option value="hari">per hari</option>
                            <option value="item">per item</option>
                        </select>
                    </label>
                    <label>Alamat
                        <input v-model="createForm.address" maxlength="255">
                        <small v-if="createForm.errors.address" class="form-field-error">{{ createForm.errors.address }}</small>
                    </label>

                    <fieldset v-if="createCategory && createFieldGroups.length" class="admin-vendor-category-fields admin-full-width">
                        <legend>Detail {{ createCategory.name }}</legend>
                        <div v-for="group in createFieldGroups" :key="group.name" class="admin-vendor-field-group">
                            <h3>{{ group.name }}</h3>
                            <div class="admin-vendor-field-grid">
                                <div
                                    v-for="field in group.fields"
                                    v-show="isFieldVisible(createForm, field)"
                                    :key="field.key"
                                    class="admin-vendor-field"
                                >
                                    <template v-if="field.type === 'boolean'">
                                        <label class="admin-checkbox">
                                            <input
                                                type="checkbox"
                                                :checked="Boolean(createForm.attributes[field.key])"
                                                @change="updateBooleanAttribute(createForm, field.key, $event)"
                                            >
                                            {{ field.label }}
                                        </label>
                                    </template>
                                    <template v-else>
                                        <label :for="`create-vendor-attribute-${field.key}`">
                                            {{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span>
                                            <small v-if="field.unit">Satuan: {{ field.unit }}</small>
                                        </label>
                                        <textarea
                                            v-if="field.type === 'textarea'"
                                            :id="`create-vendor-attribute-${field.key}`"
                                            :value="String(createForm.attributes[field.key] ?? '')"
                                            :required="fieldIsRequired(createForm, field)"
                                            rows="3"
                                            @input="updateTextAttribute(createForm, field.key, $event)"
                                        ></textarea>
                                        <div v-else-if="field.type === 'range'" class="admin-vendor-range">
                                            <input :aria-label="`${field.label} minimum`" type="number" min="0" step="any" placeholder="Minimum" :value="rangePart(createForm, field.key, 'min')" @input="updateRangeAttribute(createForm, field.key, 'min', $event)">
                                            <span>sampai</span>
                                            <input :aria-label="`${field.label} maksimum`" type="number" min="0" step="any" placeholder="Maksimum" :value="rangePart(createForm, field.key, 'max')" @input="updateRangeAttribute(createForm, field.key, 'max', $event)">
                                        </div>
                                        <select
                                            v-else-if="field.type === 'select'"
                                            :id="`create-vendor-attribute-${field.key}`"
                                            :value="String(createForm.attributes[field.key] ?? '')"
                                            :required="fieldIsRequired(createForm, field)"
                                            @change="updateTextAttribute(createForm, field.key, $event)"
                                        >
                                            <option value="">Pilih {{ field.label.toLocaleLowerCase('id-ID') }}</option>
                                            <option v-for="option in field.options ?? []" :key="option" :value="option">{{ option }}</option>
                                        </select>
                                        <select
                                            v-else-if="field.type === 'multiselect'"
                                            :id="`create-vendor-attribute-${field.key}`"
                                            multiple
                                            :required="fieldIsRequired(createForm, field)"
                                            @change="updateMultiSelectAttribute(createForm, field.key, $event)"
                                        >
                                            <option v-for="option in field.options ?? []" :key="option" :value="option" :selected="selectedOptions(createForm, field.key).includes(option)">{{ option }}</option>
                                        </select>
                                        <small v-if="field.type === 'multiselect' && field.options?.length">Pilih satu atau beberapa pilihan.</small>
                                        <textarea
                                            v-else-if="field.type === 'list'"
                                            :id="`create-vendor-attribute-${field.key}`"
                                            v-model="createForm.attributes_list[field.key]"
                                            :required="fieldIsRequired(createForm, field)"
                                            rows="3"
                                            placeholder="Satu nilai per baris"
                                        ></textarea>
                                        <input
                                            v-else
                                            :id="`create-vendor-attribute-${field.key}`"
                                            :type="field.type === 'number' || field.type === 'currency' ? 'number' : field.type === 'url' ? 'url' : 'text'"
                                            :min="field.type === 'number' || field.type === 'currency' ? 0 : undefined"
                                            :step="field.type === 'number' ? 'any' : field.type === 'currency' ? 1 : undefined"
                                            :value="String(createForm.attributes[field.key] ?? '')"
                                            :required="fieldIsRequired(createForm, field)"
                                            @input="updateTextAttribute(createForm, field.key, $event)"
                                        >
                                        <small v-if="fieldError(createForm, field)" class="form-field-error">{{ fieldError(createForm, field) }}</small>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <div class="admin-vendor-section-heading admin-full-width">
                        <strong>Kontak &amp; media</strong>
                        <small>Tambahkan cara customer menghubungi dan melihat portofolio vendor.</small>
                    </div>
                    <label>Nomor telepon
                        <input v-model="createForm.phone" type="tel" placeholder="08xx">
                        <small v-if="createForm.errors.phone" class="form-field-error">{{ createForm.errors.phone }}</small>
                    </label>
                    <label>WhatsApp
                        <input v-model="createForm.whatsapp" type="tel" placeholder="628xxxxxxxxxx">
                        <small>Gunakan kode negara 62.</small>
                        <small v-if="createForm.errors.whatsapp" class="form-field-error">{{ createForm.errors.whatsapp }}</small>
                    </label>
                    <label>Nama PIC
                        <input v-model="createForm.pic" maxlength="255">
                        <small v-if="createForm.errors.pic" class="form-field-error">{{ createForm.errors.pic }}</small>
                    </label>
                    <label>Email
                        <input v-model="createForm.email" type="email" maxlength="255">
                        <small v-if="createForm.errors.email" class="form-field-error">{{ createForm.errors.email }}</small>
                    </label>
                    <label>Website / kontak
                        <input v-model="createForm.website_url" type="url" maxlength="2048">
                        <small v-if="createForm.errors.website_url" class="form-field-error">{{ createForm.errors.website_url }}</small>
                    </label>
                    <label>Instagram
                        <input v-model="createForm.instagram" maxlength="255" placeholder="username atau tautan">
                        <small v-if="createForm.errors.instagram" class="form-field-error">{{ createForm.errors.instagram }}</small>
                    </label>
                    <label class="admin-full-width">Video portofolio
                        <input v-model="createForm.video_url" type="url" maxlength="2048" placeholder="Tautan YouTube atau Instagram">
                        <small v-if="createForm.errors.video_url" class="form-field-error">{{ createForm.errors.video_url }}</small>
                    </label>
                    <div class="admin-vendor-image-field admin-full-width">
                        <label for="create-vendor-image">Foto utama vendor</label>
                        <input ref="createImageInput" id="create-vendor-image" type="file" accept="image/jpeg,image/png,image/webp" @change="setImage(createForm, $event, 'create')">
                        <small>JPG, PNG, atau WebP. Maksimal 5 MB.</small>
                        <small v-if="createForm.errors.image" class="form-field-error">{{ createForm.errors.image }}</small>
                        <div class="admin-vendor-image-preview">
                            <img v-if="createImagePreview" :src="createImagePreview" alt="Pratinjau gambar vendor">
                            <span v-else>Pilih gambar untuk melihat pratinjau.</span>
                        </div>
                    </div>
                    <label class="admin-full-width">Catatan tambahan
                        <textarea v-model="createForm.note" rows="3" maxlength="10000"></textarea>
                        <small v-if="createForm.errors.note" class="form-field-error">{{ createForm.errors.note }}</small>
                    </label>

                    <div class="admin-vendor-section-heading admin-full-width">
                        <strong>Publikasi &amp; kurasi</strong>
                        <small>Vendor hanya muncul sebagai rekomendasi jika statusnya dipublikasikan.</small>
                    </div>
                    <label>Status rekomendasi
                        <select v-model="createForm.status" required>
                            <option value="draft">Draft</option>
                            <option value="published">Dipublikasikan</option>
                            <option value="archived">Diarsipkan</option>
                        </select>
                    </label>
                    <label class="admin-checkbox"><input v-model="createForm.is_verified" type="checkbox"> Terverifikasi</label>
                    <label class="admin-checkbox"><input v-model="createForm.is_featured" type="checkbox"> Tampilkan sebagai unggulan</label>
                </div>
                <button class="button button-primary admin-vendor-submit" type="submit" :disabled="createForm.processing">
                    {{ createForm.processing ? 'Menyimpan...' : 'Tambah vendor' }}
                </button>
            </form>
        </section>

        <div class="admin-vendor-list-toolbar">
            <label class="admin-vendor-search">
                <span class="sr-only">Cari vendor katalog</span>
                <input v-model="searchQuery" type="search" placeholder="Cari nama, kota, kategori, atau kontak...">
            </label>
            <span>{{ filteredVendors.length }} vendor</span>
        </div>

        <div class="card data-list">
            <div class="table-wrap">
                <table class="responsive-table">
                    <thead>
                        <tr><th>Vendor</th><th>Kota / kategori</th><th>Harga mulai</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="vendor in filteredVendors" :key="vendor.id">
                            <td data-label="Vendor">
                                <img v-if="vendor.image_url" class="admin-vendor-thumbnail" :src="vendor.image_url" :alt="`Gambar ${vendor.name}`">
                                <strong>{{ vendor.name }}</strong>
                                <small v-if="vendor.tagline" class="admin-subline">{{ vendor.tagline }}</small>
                                <small class="admin-subline">{{ vendor.phone || 'Tanpa telepon' }} · {{ vendor.pic || 'Tanpa PIC' }}</small>
                            </td>
                            <td data-label="Kota / kategori">{{ vendor.city_name }}<small class="admin-subline">{{ vendor.category_name }}</small></td>
                            <td data-label="Harga mulai">{{ formatPrice(vendor.price_min) }}<template v-if="vendor.price_unit"> / {{ vendor.price_unit }}</template></td>
                            <td data-label="Status">
                                <span class="admin-vendor-status" :class="vendor.status">
                                    {{ vendor.status === 'published' ? 'Dipublikasikan' : vendor.status === 'archived' ? 'Diarsipkan' : 'Draft' }}
                                </span>
                                <small v-if="vendor.is_verified" class="admin-subline">Terverifikasi</small>
                                <small v-if="vendor.is_featured" class="admin-subline">Unggulan</small>
                            </td>
                            <td data-label="Aksi">
                                <div class="table-actions">
                                    <button class="button button-quiet button-small" type="button" @click="openEditDialog(vendor)">Ubah</button>
                                    <button class="button button-danger button-small" type="button" @click="openDeleteDialog(vendor)">Hapus</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="filteredVendors.length === 0">
                            <td colspan="5" class="table-empty-cell">
                                <div class="empty-state">
                                    <strong>{{ props.vendors.length ? 'Vendor tidak ditemukan' : 'Belum ada vendor rekomendasi' }}</strong>
                                    <p>{{ props.vendors.length ? 'Coba kata kunci pencarian lain.' : 'Tambahkan vendor agar dapat direkomendasikan kepada customer.' }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <dialog ref="editDialog" class="app-dialog admin-vendor-dialog" aria-labelledby="vendor-edit-title" @close="resetEditDialog">
            <form method="dialog" class="dialog-close-form"><button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah vendor">×</button></form>
            <div class="dialog-body">
                <p class="dialog-eyebrow">KATALOG VENDOR</p>
                <h2 id="vendor-edit-title" class="dialog-title">Ubah vendor</h2>
                <form v-if="editingVendor" class="admin-vendor-editor-form" enctype="multipart/form-data" @submit.prevent="submitEdit">
                    <div class="admin-grid-form admin-vendor-form">
                        <div class="admin-vendor-section-heading admin-full-width"><strong>Informasi umum</strong><small>Data ini ditampilkan pada rekomendasi vendor.</small></div>
                        <div ref="editCityPicker" class="admin-vendor-city-field" @focusout="handleCityFocusout($event, 'edit')">
                            <label for="edit-vendor-city-search">Kota <span aria-hidden="true">*</span></label>
                            <div class="city-combobox">
                                <input
                                    id="edit-vendor-city-search"
                                    v-model="editCityQuery"
                                    type="search"
                                    placeholder="Cari nama kota..."
                                    autocomplete="off"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-haspopup="listbox"
                                    :aria-expanded="editCityOptionsOpen"
                                    aria-controls="edit-vendor-city-options"
                                    :aria-invalid="Boolean(editForm.errors.city_id)"
                                    required
                                    @focus="editCityOptionsOpen = true"
                                    @input="handleCityInput(editForm)"
                                    @keydown="handleCityKeydown($event, filteredEditCities, 'edit')"
                                >
                                <div v-show="editCityOptionsOpen" id="edit-vendor-city-options" class="city-combobox-options" role="listbox" aria-label="Hasil pencarian kota">
                                    <p v-if="!editCityQuery.trim()" class="city-combobox-message">Ketik nama kota untuk mencari.</p>
                                    <template v-else-if="filteredEditCities.length">
                                        <button
                                            v-for="(city, index) in filteredEditCities"
                                            :id="`edit-vendor-city-option-${index}`"
                                            :key="city.id"
                                            class="city-combobox-option"
                                            type="button"
                                            role="option"
                                            :aria-selected="editForm.city_id === city.id"
                                            @mousedown.prevent
                                            @click="selectCity(editForm, city, 'edit')"
                                            @keydown="handleCityOptionKeydown($event, index, filteredEditCities, 'edit')"
                                        >{{ city.name }}</button>
                                    </template>
                                    <p v-else class="city-combobox-message">Tidak ada kota yang cocok.</p>
                                </div>
                            </div>
                            <small v-if="editForm.errors.city_id" class="form-field-error">{{ editForm.errors.city_id }}</small>
                            <input type="hidden" name="city_id" :value="editForm.city_id">
                        </div>
                        <label>Kategori
                            <select v-model="editForm.vendor_category_id" required @change="handleCategoryChange(editForm)">
                                <option value="">Pilih kategori</option>
                                <option v-for="category in props.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                            </select>
                            <small v-if="editForm.errors.vendor_category_id" class="form-field-error">{{ editForm.errors.vendor_category_id }}</small>
                        </label>
                        <label>Nama vendor<input v-model="editForm.name" maxlength="255" required><small v-if="editForm.errors.name" class="form-field-error">{{ editForm.errors.name }}</small></label>
                        <label>Tagline<input v-model="editForm.tagline" maxlength="120" placeholder="Ringkasan singkat vendor"><small v-if="editForm.errors.tagline" class="form-field-error">{{ editForm.errors.tagline }}</small></label>
                        <label class="admin-full-width">Deskripsi<textarea v-model="editForm.description" rows="3" maxlength="10000"></textarea><small v-if="editForm.errors.description" class="form-field-error">{{ editForm.errors.description }}</small></label>
                        <label>Harga mulai<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input v-model="editForm.price_min" type="number" min="0" step="1"></span><small v-if="editForm.errors.price_min" class="form-field-error">{{ editForm.errors.price_min }}</small></label>
                        <label>Harga maksimum<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input v-model="editForm.price_max" type="number" min="0" step="1"></span><small v-if="editForm.errors.price_max" class="form-field-error">{{ editForm.errors.price_max }}</small></label>
                        <label>Satuan harga<select v-model="editForm.price_unit"><option value="">Pilih satuan</option><option value="paket">per paket</option><option value="pax">per pax</option><option value="jam">per jam</option><option value="hari">per hari</option><option value="item">per item</option></select></label>
                        <label>Alamat<input v-model="editForm.address" maxlength="255"><small v-if="editForm.errors.address" class="form-field-error">{{ editForm.errors.address }}</small></label>

                        <fieldset v-if="editCategory && editFieldGroups.length" class="admin-vendor-category-fields admin-full-width">
                            <legend>Detail {{ editCategory.name }}</legend>
                            <div v-for="group in editFieldGroups" :key="group.name" class="admin-vendor-field-group">
                                <h3>{{ group.name }}</h3>
                                <div class="admin-vendor-field-grid">
                                    <div v-for="field in group.fields" v-show="isFieldVisible(editForm, field)" :key="field.key" class="admin-vendor-field">
                                        <template v-if="field.type === 'boolean'">
                                            <label class="admin-checkbox"><input type="checkbox" :checked="Boolean(editForm.attributes[field.key])" @change="updateBooleanAttribute(editForm, field.key, $event)"> {{ field.label }}</label>
                                        </template>
                                        <template v-else>
                                            <label :for="`edit-vendor-attribute-${field.key}`">{{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span><small v-if="field.unit">Satuan: {{ field.unit }}</small></label>
                                            <textarea v-if="field.type === 'textarea'" :id="`edit-vendor-attribute-${field.key}`" :value="String(editForm.attributes[field.key] ?? '')" :required="fieldIsRequired(editForm, field)" rows="3" @input="updateTextAttribute(editForm, field.key, $event)"></textarea>
                                            <div v-else-if="field.type === 'range'" class="admin-vendor-range">
                                                <input :aria-label="`${field.label} minimum`" type="number" min="0" step="any" placeholder="Minimum" :value="rangePart(editForm, field.key, 'min')" @input="updateRangeAttribute(editForm, field.key, 'min', $event)">
                                                <span>sampai</span>
                                                <input :aria-label="`${field.label} maksimum`" type="number" min="0" step="any" placeholder="Maksimum" :value="rangePart(editForm, field.key, 'max')" @input="updateRangeAttribute(editForm, field.key, 'max', $event)">
                                            </div>
                                            <select v-else-if="field.type === 'select'" :id="`edit-vendor-attribute-${field.key}`" :value="String(editForm.attributes[field.key] ?? '')" :required="fieldIsRequired(editForm, field)" @change="updateTextAttribute(editForm, field.key, $event)">
                                                <option value="">Pilih {{ field.label.toLocaleLowerCase('id-ID') }}</option>
                                                <option v-for="option in field.options ?? []" :key="option" :value="option">{{ option }}</option>
                                            </select>
                                            <select v-else-if="field.type === 'multiselect'" :id="`edit-vendor-attribute-${field.key}`" multiple :required="fieldIsRequired(editForm, field)" @change="updateMultiSelectAttribute(editForm, field.key, $event)">
                                                <option v-for="option in field.options ?? []" :key="option" :value="option" :selected="selectedOptions(editForm, field.key).includes(option)">{{ option }}</option>
                                            </select>
                                            <small v-if="field.type === 'multiselect' && field.options?.length">Pilih satu atau beberapa pilihan.</small>
                                            <textarea v-else-if="field.type === 'list'" :id="`edit-vendor-attribute-${field.key}`" v-model="editForm.attributes_list[field.key]" :required="fieldIsRequired(editForm, field)" rows="3" placeholder="Satu nilai per baris"></textarea>
                                            <input v-else :id="`edit-vendor-attribute-${field.key}`" :type="field.type === 'number' || field.type === 'currency' ? 'number' : field.type === 'url' ? 'url' : 'text'" :min="field.type === 'number' || field.type === 'currency' ? 0 : undefined" :step="field.type === 'number' ? 'any' : field.type === 'currency' ? 1 : undefined" :value="String(editForm.attributes[field.key] ?? '')" :required="fieldIsRequired(editForm, field)" @input="updateTextAttribute(editForm, field.key, $event)">
                                            <small v-if="fieldError(editForm, field)" class="form-field-error">{{ fieldError(editForm, field) }}</small>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        <div class="admin-vendor-section-heading admin-full-width"><strong>Kontak &amp; media</strong><small>Tambahkan cara customer menghubungi dan melihat portofolio vendor.</small></div>
                        <label>Nomor telepon<input v-model="editForm.phone" type="tel" placeholder="08xx"><small v-if="editForm.errors.phone" class="form-field-error">{{ editForm.errors.phone }}</small></label>
                        <label>WhatsApp<input v-model="editForm.whatsapp" type="tel" placeholder="628xxxxxxxxxx"><small>Gunakan kode negara 62.</small><small v-if="editForm.errors.whatsapp" class="form-field-error">{{ editForm.errors.whatsapp }}</small></label>
                        <label>Nama PIC<input v-model="editForm.pic" maxlength="255"><small v-if="editForm.errors.pic" class="form-field-error">{{ editForm.errors.pic }}</small></label>
                        <label>Email<input v-model="editForm.email" type="email" maxlength="255"><small v-if="editForm.errors.email" class="form-field-error">{{ editForm.errors.email }}</small></label>
                        <label>Website / kontak<input v-model="editForm.website_url" type="url" maxlength="2048"><small v-if="editForm.errors.website_url" class="form-field-error">{{ editForm.errors.website_url }}</small></label>
                        <label>Instagram<input v-model="editForm.instagram" maxlength="255" placeholder="username atau tautan"><small v-if="editForm.errors.instagram" class="form-field-error">{{ editForm.errors.instagram }}</small></label>
                        <label class="admin-full-width">Video portofolio<input v-model="editForm.video_url" type="url" maxlength="2048" placeholder="Tautan YouTube atau Instagram"><small v-if="editForm.errors.video_url" class="form-field-error">{{ editForm.errors.video_url }}</small></label>
                        <div class="admin-vendor-image-field admin-full-width">
                            <label for="edit-vendor-image">Foto utama vendor</label>
                            <input ref="editImageInput" id="edit-vendor-image" type="file" accept="image/jpeg,image/png,image/webp" @change="setImage(editForm, $event, 'edit')">
                            <small>JPG, PNG, atau WebP. Maksimal 5 MB.</small>
                            <small v-if="editForm.errors.image" class="form-field-error">{{ editForm.errors.image }}</small>
                            <div class="admin-vendor-image-preview">
                                <img v-if="editImagePreview || editingVendor.image_url" :src="editImagePreview || editingVendor.image_url || ''" alt="Pratinjau gambar vendor">
                                <span v-else>Pilih gambar untuk melihat pratinjau.</span>
                            </div>
                        </div>
                        <label class="admin-full-width">Catatan tambahan<textarea v-model="editForm.note" rows="3" maxlength="10000"></textarea><small v-if="editForm.errors.note" class="form-field-error">{{ editForm.errors.note }}</small></label>
                        <div class="admin-vendor-section-heading admin-full-width"><strong>Publikasi &amp; kurasi</strong><small>Vendor hanya muncul sebagai rekomendasi jika statusnya dipublikasikan.</small></div>
                        <label>Status rekomendasi<select v-model="editForm.status" required><option value="draft">Draft</option><option value="published">Dipublikasikan</option><option value="archived">Diarsipkan</option></select></label>
                        <label class="admin-checkbox"><input v-model="editForm.is_verified" type="checkbox"> Terverifikasi</label>
                        <label class="admin-checkbox"><input v-model="editForm.is_featured" type="checkbox"> Tampilkan sebagai unggulan</label>
                    </div>
                    <div class="dialog-actions">
                        <button class="button button-quiet" type="button" @click="closeEditDialog">Tutup</button>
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
                <p class="delete-confirm-message">{{ pendingDeleteVendor?.name }} akan dihapus dari katalog.</p>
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
