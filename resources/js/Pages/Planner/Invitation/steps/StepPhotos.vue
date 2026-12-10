<script setup lang="ts">
import { computed, ref } from 'vue';
import type { InvitationAsset } from '../types';

const props = defineProps<{
    assets: InvitationAsset[];
    limits: {
        max_assets: number;
        max_gallery: number;
        max_file_kb: number;
        widths: number[];
    };
    uploading: boolean;
    progress: number | null;
}>();

const emit = defineEmits<{
    upload: [payload: { file: File; kind: string }];
    update: [payload: { asset: InvitationAsset; focal_x?: number; focal_y?: number; alt_text?: string }];
    remove: [asset: InvitationAsset];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const selectedKind = ref('gallery');
const dragActive = ref(false);
const hasDuplicateAssetUrls = computed(() => {
    const urls = props.assets.flatMap((asset) => asset.url ? [asset.url] : []);

    return new Set(urls).size < urls.length;
});

const kinds = [
    { value: 'cover', label: 'Foto sampul' },
    { value: 'groom', label: 'Mempelai pria' },
    { value: 'bride', label: 'Mempelai wanita' },
    { value: 'gallery', label: 'Galeri' },
    { value: 'story', label: 'Cerita' },
];

function handleFiles(files: FileList | null): void {
    const file = files?.[0];
    if (!file) {
        return;
    }

    emit('upload', { file, kind: selectedKind.value });
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function onDrop(event: DragEvent): void {
    dragActive.value = false;
    handleFiles(event.dataTransfer?.files ?? null);
}

function setFocus(asset: InvitationAsset, event: MouseEvent): void {
    const target = event.currentTarget as HTMLElement;
    const rect = target.getBoundingClientRect();
    const focalX = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width));
    const focalY = Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height));

    emit('update', { asset, focal_x: focalX, focal_y: focalY });
}
</script>

<template>
    <section class="wizard-block">
        <div class="wizard-block-head">
            <p class="tiny-label">LANGKAH 3</p>
            <h2>Foto &amp; galeri</h2>
            <p>JPG, PNG, atau WebP maksimal {{ limits.max_file_kb / 1024 }} MB. Foto sampul untuk halaman depan; foto pria/wanita tampil di bagian Mempelai.</p>
        </div>

        <div class="wizard-upload" :class="{ 'is-dragging': dragActive }" @dragover.prevent="dragActive = true" @dragleave.prevent="dragActive = false" @drop.prevent="onDrop">
            <div class="wizard-upload-copy">
                <strong>Seret foto ke sini</strong>
                <span>atau pilih file dari perangkat. Maksimal {{ limits.max_assets }} foto per undangan.</span>
            </div>
            <div class="wizard-upload-actions">
                <select v-model="selectedKind" class="filter-select" aria-label="Jenis foto">
                    <option v-for="kind in kinds" :key="kind.value" :value="kind.value">{{ kind.label }}</option>
                </select>
                <input ref="fileInput" class="wizard-file-input" type="file" accept="image/jpeg,image/png,image/webp" @change="handleFiles(($event.target as HTMLInputElement).files)">
                <button class="button button-primary button-small" type="button" :disabled="uploading" @click="fileInput?.click()">
                    {{ uploading ? 'Mengunggah...' : 'Pilih foto' }}
                </button>
            </div>
            <div v-if="uploading && progress !== null" class="wizard-upload-progress" aria-hidden="true">
                <span :style="{ width: `${progress}%` }"></span>
            </div>
        </div>

        <p class="wizard-hint">Galeri: {{ assets.filter((asset) => asset.kind === 'gallery').length }} / {{ limits.max_gallery }} · Total: {{ assets.length }} / {{ limits.max_assets }}</p>
        <p v-if="hasDuplicateAssetUrls" class="wizard-hint" role="alert">
            Beberapa foto memakai file penyimpanan yang sama. Jika tidak disengaja, unggah ulang foto asli yang tertimpa lalu hapus kartu lama tersebut.
        </p>

        <div v-if="assets.length" class="wizard-photo-grid">
            <figure v-for="asset in assets" :key="asset.id" class="wizard-photo">
                <div class="wizard-photo-frame">
                    <img
                        v-if="asset.url"
                        :src="asset.url"
                        :alt="asset.alt_text || asset.kind_label || 'Foto undangan'"
                        :style="{ objectPosition: `${asset.focal_x * 100}% ${asset.focal_y * 100}%` }"
                        loading="lazy"
                        @click="setFocus(asset, $event)"
                    >
                    <div v-else-if="asset.processing" class="wizard-photo-processing" role="status">
                        <span class="timeline-checkbox-spinner" aria-hidden="true"></span>
                        Memproses…
                        <small>Pastikan worker antrean aktif: <code>php artisan queue:work</code>.</small>
                    </div>
                    <div v-else-if="asset.processing_status === 'failed'" class="wizard-photo-processing is-failed" role="alert">
                        Foto gagal diproses. Hapus lalu unggah kembali.
                    </div>
                    <div v-else class="wizard-photo-processing" role="status">
                        Foto belum tersedia.
                    </div>
                    <button class="wizard-photo-remove" type="button" :aria-label="`Hapus ${asset.kind_label}`" @click="emit('remove', asset)">×</button>
                    <span class="wizard-photo-kind">{{ asset.kind_label }}</span>
                </div>
                <figcaption class="wizard-photo-meta">
                    <span>Klik foto untuk mengatur titik fokus ({{ Math.round(asset.focal_x * 100) }}%, {{ Math.round(asset.focal_y * 100) }}%).</span>
                    <input
                        :value="asset.alt_text ?? ''"
                        maxlength="255"
                        placeholder="Teks alternatif (opsional)"
                        @change="emit('update', { asset, alt_text: ($event.target as HTMLInputElement).value })"
                    >
                </figcaption>
            </figure>
        </div>
        <div v-else class="wizard-empty">
            Belum ada foto. Unggah foto sampul dan galeri agar undangan lebih personal.
        </div>
    </section>
</template>
