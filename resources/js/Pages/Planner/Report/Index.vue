<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';

type ReportSection = 'budget' | 'vendors' | 'guests' | 'rundown';

const props = defineProps<{
    activePage: 'report';
    wedding: {
        bride_name: string;
        groom_name: string;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
    isPro: boolean;
    pdfUrl: string;
    proUrl: string;
}>();

const sectionOptions: Array<{ value: ReportSection; label: string; description: string }> = [
    {
        value: 'budget',
        label: 'Anggaran',
        description: 'Total tagihan, sudah dibayar, sisa, dan rincian per acara.',
    },
    {
        value: 'vendors',
        label: 'Vendor',
        description: 'Kategori, nama, telepon, PIC, dan status vendor.',
    },
    {
        value: 'guests',
        label: 'Tamu',
        description: 'Ringkasan jumlah tamu per sisi dan kategori.',
    },
    {
        value: 'rundown',
        label: 'Rundown',
        description: 'Susunan acara per acara: jam, PIC, keterangan, dan highlights.',
    },
];

const selectedSections = ref<ReportSection[]>(['budget', 'vendors', 'guests', 'rundown']);
const includeGuestList = ref(false);

watch(selectedSections, (sections) => {
    if (!sections.includes('guests')) {
        includeGuestList.value = false;
    }
});

const canDownload = computed(() => selectedSections.value.length > 0);
const guestListDisabled = computed(() => !selectedSections.value.includes('guests'));
const downloadUrl = computed(() => {
    const params = new URLSearchParams();
    const allSelected = selectedSections.value.length === sectionOptions.length;

    if (!allSelected) {
        sectionOptions.forEach((option) => {
            if (selectedSections.value.includes(option.value)) {
                params.append('sections[]', option.value);
            }
        });
    }

    if (includeGuestList.value && selectedSections.value.includes('guests')) {
        params.set('guest_list', '1');
    }

    const query = params.toString();

    return query ? `${props.pdfUrl}?${query}` : props.pdfUrl;
});
</script>

<template>
    <Head title="Laporan Pernikahan - Bismillah Nikah" />

    <AppLayout
        :active-page="activePage"
        :wedding="wedding"
        :navigation="navigation"
    >
        <div class="report-page">
            <header class="report-header">
                <div>
                    <p class="eyebrow">LAPORAN PDF</p>
                    <h1 class="section-title">Laporan Pernikahan</h1>
                    <p class="report-intro">
                        Unduh satu file PDF rapi berisi ringkasan persiapan pernikahan untuk dibagikan ke keluarga
                        atau Wedding Organizer.
                    </p>
                </div>
                <span class="status-badge" :class="isPro ? 'pro' : 'todo'">
                    {{ isPro ? 'Premium' : 'Non-Premium' }}
                </span>
            </header>

            <template v-if="isPro">
                <section class="card card-pad report-builder">
                    <h2 class="section-title">Susun laporan</h2>
                    <p class="report-hint">
                        Centang bagian yang ingin disertakan. Sampul selalu ada; bagian yang belum berisi data akan
                        ditulis "Belum ada data".
                    </p>

                    <div class="report-option-list">
                        <label
                            v-for="option in sectionOptions"
                            :key="option.value"
                            class="report-option"
                        >
                            <input v-model="selectedSections" type="checkbox" :value="option.value">
                            <span class="report-option-copy">
                                <strong>{{ option.label }}</strong>
                                <small>{{ option.description }}</small>
                            </span>
                        </label>
                    </div>

                    <label
                        class="report-option report-option-nested"
                        :class="{ 'is-disabled': guestListDisabled }"
                    >
                        <input
                            v-model="includeGuestList"
                            type="checkbox"
                            :disabled="guestListDisabled"
                        >
                        <span class="report-option-copy">
                            <strong>Sertakan daftar nama tamu</strong>
                            <small>
                                Opsional. Berisi nama, sisi, kategori, dan jumlah orang; tanpa nomor HP.
                                <template v-if="guestListDisabled"> Pilih bagian Tamu terlebih dahulu.</template>
                            </small>
                        </span>
                    </label>

                    <div class="report-actions">
                        <p v-if="!canDownload" class="report-warning">
                            Pilih minimal satu bagian untuk mengunduh laporan.
                        </p>
                        <a
                            v-if="canDownload"
                            class="button button-primary report-download"
                            :href="downloadUrl"
                        >Unduh PDF</a>
                        <span
                            v-else
                            class="button button-primary report-download is-disabled"
                            aria-disabled="true"
                        >Unduh PDF</span>
                    </div>
                    <p class="report-note">
                        File PDF dibuat langsung saat tombol diklik dan tidak disimpan di server.
                    </p>
                </section>
            </template>

            <template v-else>
                <section class="card card-pad report-coming-soon">
                    <span class="status-badge todo">Non-Premium</span>
                    <h2 class="section-title">Aktifkan Paket Berbayar untuk membuka laporan PDF</h2>
                    <p class="report-hint">
                        Laporan PDF tersedia untuk rencana pernikahan dengan Paket Berbayar. Buka halaman Paket
                        Berbayar untuk melihat harga dan menyelesaikan pembayaran.
                    </p>
                    <div class="report-actions">
                        <a class="button button-primary" :href="proUrl">Buka Paket Berbayar</a>
                    </div>
                </section>

                <section class="card card-pad report-preview">
                    <div class="report-preview-head">
                        <div>
                            <p class="eyebrow">CONTOH ISI LAPORAN</p>
                            <h2 class="section-title">Gambaran laporan yang akan kamu unduh</h2>
                        </div>
                        <span class="status-badge pro">Contoh</span>
                    </div>

                    <div class="report-sample-cover">
                        <small>LAPORAN PERSIAPAN PERNIKAHAN</small>
                        <strong>Raka Pratama &amp; Anindya Putri</strong>
                        <span>12 September 2026 - Bandung</span>
                    </div>

                    <div class="report-sample-grid">
                        <article class="report-sample-card">
                            <h3>Anggaran</h3>
                            <dl>
                                <div><dt>Total tagihan</dt><dd>Rp 85.000.000</dd></div>
                                <div><dt>Sudah dibayar</dt><dd>Rp 32.500.000</dd></div>
                                <div><dt>Sisa tagihan</dt><dd>Rp 52.500.000</dd></div>
                            </dl>
                        </article>
                        <article class="report-sample-card">
                            <h3>Vendor</h3>
                            <ul>
                                <li><strong>Katering Sehat</strong><span>Katering - Fix</span></li>
                                <li><strong>Dekorasi Ayu</strong><span>Dekorasi - Negosiasi</span></li>
                                <li><strong>Foto Kenangan</strong><span>Fotografi - Kandidat</span></li>
                            </ul>
                        </article>
                        <article class="report-sample-card">
                            <h3>Tamu</h3>
                            <dl>
                                <div><dt>Sisi Raka</dt><dd>120 orang</dd></div>
                                <div><dt>Sisi Anindya</dt><dd>145 orang</dd></div>
                                <div><dt>Total</dt><dd>265 orang</dd></div>
                            </dl>
                        </article>
                        <article class="report-sample-card">
                            <h3>Rundown</h3>
                            <ul>
                                <li><strong>09:00</strong><span>Pembukaan</span></li>
                                <li><strong>10:00</strong><span>Akad Nikah</span></li>
                                <li><strong>11:30</strong><span>Resepsi</span></li>
                            </ul>
                        </article>
                    </div>

                    <p class="report-preview-note">
                        Ini hanya contoh tampilan. Data laporan asli diambil dari rencana pernikahan kalian setelah
                        status Premium aktif.
                    </p>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
