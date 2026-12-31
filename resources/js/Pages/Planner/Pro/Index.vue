<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';

type SnapCallbacks = {
    onSuccess?: (result: unknown) => void;
    onPending?: (result: unknown) => void;
    onError?: (result: unknown) => void;
    onClose?: () => void;
};

type SnapGlobal = {
    pay: (token: string, callbacks: SnapCallbacks) => void;
    hide?: () => void;
};

let snapScriptPromise: Promise<void> | null = null;

const props = defineProps<{
    activePage: 'pro';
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
    pricing: {
        price: number;
        price_label: string | null;
        payment_instructions: string;
        whatsapp_url: string;
        coming_soon: boolean;
    };
    payment: {
        available: boolean;
        mode: string;
        client_key: string;
        snap_js_url: string;
        order_url: string;
        check_url: string;
        cancel_url: string;
        pending_order: {
            order_id: string;
            amount: number;
            status: string;
        } | null;
    };
}>();

const showPricing = computed(() => !props.isPro && !props.pricing.coming_soon);
const showInstructions = computed(() => showPricing.value && props.pricing.payment_instructions.trim() !== '');
const showWhatsapp = computed(() => showPricing.value && props.pricing.whatsapp_url !== '');

// Daftar keunggulan Paket Premium — silakan ubah teks di sini.
const premiumBenefits: string[] = [
    'Laporan pernikahan PDF lengkap dan rapi',
    'Unduh laporan kapan saja tanpa batas',
    'Akses untuk pemilik dan pasangan',
    'Bisa dibagikan ke keluarga atau Wedding Organizer',
    'Aktivasi otomatis setelah pembayaran terkonfirmasi',
    'Pembayaran aman via Midtrans',
];

const isProcessing = ref(false);
const isChangingMethod = ref(false);
const isChecking = ref(false);
const isCancelling = ref(false);
const hasPendingPayment = ref(props.payment.pending_order !== null);
const paymentMessage = ref('');
const paymentError = ref('');

let snapOpen = false;
let snapSessionId = 0;

const isBusy = computed(() => isProcessing.value || isChecking.value || isCancelling.value);
const showBuyButton = computed(() => showPricing.value
    && props.payment.available
    && props.payment.client_key !== '');
const showCheckStatus = computed(() => !props.isPro && hasPendingPayment.value);
const showPaymentPanel = computed(() => showPricing.value
    || showBuyButton.value
    || showCheckStatus.value
    || paymentMessage.value !== ''
    || paymentError.value !== '');
const paymentHint = computed(() => (showBuyButton.value
    ? 'Sekali aktif, kamu dan pasangan dapat mengunduh laporan PDF kapan saja dari rencana pernikahan ini. Selesaikan pembayaran lewat Midtrans; status Premium aktif otomatis setelah pembayaran terkonfirmasi server.'
    : 'Sekali aktif, kamu dan pasangan dapat mengunduh laporan PDF kapan saja dari rencana pernikahan ini. Aktivasi dilakukan admin setelah konfirmasi pembayaran.'));

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function loadSnapScript(): Promise<void> {
    const existingSnap = (window as Window & { snap?: SnapGlobal }).snap;
    if (existingSnap?.pay) {
        return Promise.resolve();
    }

    if (snapScriptPromise) {
        return snapScriptPromise;
    }

    snapScriptPromise = new Promise<void>((resolve, reject) => {
        const script = document.createElement('script');
        script.src = props.payment.snap_js_url;
        script.async = true;
        script.setAttribute('data-client-key', props.payment.client_key);
        script.addEventListener('load', () => resolve());
        script.addEventListener('error', () => {
            script.remove();
            snapScriptPromise = null;
            reject(new Error('Gagal memuat layanan pembayaran Midtrans. Periksa koneksi lalu coba lagi.'));
        });
        document.head.appendChild(script);
    });

    return snapScriptPromise;
}

async function postJson(url: string): Promise<{ response: Response; data: Record<string, unknown> }> {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({}),
    });

    let data: Record<string, unknown> = {};
    try {
        const parsed: unknown = await response.json();
        if (parsed !== null && typeof parsed === 'object') {
            data = parsed as Record<string, unknown>;
        }
    } catch {
        data = {};
    }

    return { response, data };
}

function apiMessage(data: Record<string, unknown>, fallback: string): string {
    return typeof data.message === 'string' && data.message !== '' ? data.message : fallback;
}

function closeOpenSnap(): void {
    if (!snapOpen) {
        return;
    }

    snapOpen = false;
    snapSessionId += 1;

    const snap = (window as Window & { snap?: SnapGlobal }).snap;
    if (snap && typeof snap.hide === 'function') {
        snap.hide();
    }
}

async function requestOrderToken(): Promise<string> {
    const { response, data } = await postJson(props.payment.order_url);
    if (!response.ok) {
        throw new Error(apiMessage(data, 'Gagal membuat pembayaran. Silakan coba lagi.'));
    }

    const order = data.order as { snap_token?: unknown } | undefined;
    const token = typeof order?.snap_token === 'string' ? order.snap_token : '';
    if (token === '') {
        throw new Error('Token pembayaran tidak tersedia. Silakan coba lagi.');
    }

    return token;
}

async function openSnapToken(token: string): Promise<void> {
    await loadSnapScript();

    const snap = (window as Window & { snap?: SnapGlobal }).snap;
    if (!snap || typeof snap.pay !== 'function') {
        throw new Error('Layanan pembayaran Midtrans tidak dapat dimuat.');
    }

    const session = ++snapSessionId;
    snapOpen = true;
    let handled = false;

    snap.pay(token, {
        onSuccess: () => {
            if (session !== snapSessionId) {
                return;
            }

            snapOpen = false;
            handled = true;
            hasPendingPayment.value = true;
            isProcessing.value = false;
            void handleCheckStatus();
        },
        onPending: () => {
            if (session !== snapSessionId) {
                return;
            }

            handled = true;
            hasPendingPayment.value = true;
            isProcessing.value = false;
            paymentMessage.value = 'Pembayaran masih menunggu penyelesaian. Setelah membayar, klik "Cek status pembayaran".';
        },
        onError: () => {
            if (session !== snapSessionId) {
                return;
            }

            handled = true;
            hasPendingPayment.value = true;
            isProcessing.value = false;
            paymentError.value = 'Pembayaran gagal diproses oleh Midtrans. Silakan coba lagi atau gunakan tombol cek status.';
        },
        onClose: () => {
            if (session !== snapSessionId) {
                return;
            }

            snapOpen = false;
            isProcessing.value = false;
            if (!handled) {
                hasPendingPayment.value = true;
                paymentMessage.value = 'Popup pembayaran ditutup. Jika sudah membayar, klik "Cek status pembayaran". Untuk memilih metode lain, klik "Ganti metode pembayaran".';
            }
        },
    });
}

function applyStatusResult(data: Record<string, unknown>, fallback: string): void {
    paymentMessage.value = apiMessage(data, fallback);
    const order = data.order as { status?: unknown } | null | undefined;
    const orderStatus = typeof order?.status === 'string' ? order.status : '';
    if (orderStatus === 'pending') {
        hasPendingPayment.value = true;
    } else if (orderStatus !== '') {
        hasPendingPayment.value = false;
    }

    if (data.is_pro === true) {
        router.reload();
    }
}

async function handleBuyPro(): Promise<void> {
    if (isBusy.value || !showBuyButton.value) {
        return;
    }

    isProcessing.value = true;
    paymentMessage.value = '';
    paymentError.value = '';

    try {
        const token = await requestOrderToken();
        hasPendingPayment.value = true;
        closeOpenSnap();
        await openSnapToken(token);
    } catch (error) {
        isProcessing.value = false;
        paymentError.value = error instanceof Error
            ? error.message
            : 'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.';
    }
}

async function handleChangeMethod(): Promise<void> {
    if (isBusy.value || !showBuyButton.value) {
        return;
    }

    isChangingMethod.value = true;
    isProcessing.value = true;
    paymentMessage.value = '';
    paymentError.value = '';
    closeOpenSnap();

    try {
        const { response, data } = await postJson(props.payment.cancel_url);
        if (!response.ok) {
            throw new Error(apiMessage(data, 'Gagal mengganti metode pembayaran. Silakan coba lagi.'));
        }

        const canceledOrder = data.order as { status?: unknown } | null | undefined;
        hasPendingPayment.value = typeof canceledOrder?.status === 'string' && canceledOrder.status === 'pending';

        if (data.is_pro === true) {
            paymentMessage.value = apiMessage(data, 'Pembayaran sudah berhasil dikonfirmasi. Status Premium sudah aktif.');
            isProcessing.value = false;
            router.reload();
            return;
        }

        const token = await requestOrderToken();
        hasPendingPayment.value = true;
        await openSnapToken(token);
    } catch (error) {
        isProcessing.value = false;
        paymentError.value = error instanceof Error
            ? error.message
            : 'Terjadi kesalahan saat mengganti metode pembayaran. Silakan coba lagi.';
    } finally {
        isChangingMethod.value = false;
    }
}

async function handleCancelPayment(): Promise<void> {
    if (isBusy.value || !showCheckStatus.value) {
        return;
    }

    isCancelling.value = true;
    paymentError.value = '';
    paymentMessage.value = '';
    closeOpenSnap();

    try {
        const { response, data } = await postJson(props.payment.cancel_url);
        if (!response.ok) {
            throw new Error(apiMessage(data, 'Gagal membatalkan pembayaran. Silakan coba lagi.'));
        }

        applyStatusResult(data, 'Pembayaran dibatalkan. Silakan pilih metode pembayaran baru.');
    } catch (error) {
        paymentError.value = error instanceof Error
            ? error.message
            : 'Gagal membatalkan pembayaran. Silakan coba lagi.';
    } finally {
        isCancelling.value = false;
    }
}

async function handleCheckStatus(): Promise<void> {
    if (isBusy.value) {
        return;
    }

    isChecking.value = true;
    paymentError.value = '';
    paymentMessage.value = 'Memeriksa status pembayaran...';

    try {
        const { response, data } = await postJson(props.payment.check_url);
        if (!response.ok) {
            if (response.status === 404) {
                hasPendingPayment.value = false;
            }
            throw new Error(apiMessage(data, 'Gagal memeriksa status pembayaran. Silakan coba lagi.'));
        }

        applyStatusResult(data, 'Status pembayaran berhasil diperiksa.');
    } catch (error) {
        paymentError.value = error instanceof Error
            ? error.message
            : 'Gagal memeriksa status pembayaran. Silakan coba lagi.';
    } finally {
        isChecking.value = false;
    }
}
</script>

<template>
    <Head title="Paket Berbayar - Bismillah Nikah" />

    <AppLayout
        :active-page="activePage"
        :wedding="wedding"
        :navigation="navigation"
    >
        <div class="report-page">
            <header class="report-header">
                <div>
                    <p class="eyebrow">PAKET BERBAYAR</p>
                    <h1 class="section-title">Paket Berbayar</h1>
                    <p class="report-intro">
                        Aktifkan Paket Berbayar untuk membuka fitur Premium, termasuk Laporan Pernikahan PDF yang bisa
                        diunduh dan dibagikan ke keluarga atau Wedding Organizer.
                    </p>
                </div>
                <span class="status-badge" :class="isPro ? 'pro' : 'todo'">
                    {{ isPro ? 'Premium' : 'Non-Premium' }}
                </span>
            </header>

            <template v-if="isPro">
                <section class="card card-pad report-coming-soon">
                    <span class="status-badge pro">Premium</span>
                    <h2 class="section-title">Paket Premium sudah aktif</h2>
                    <p class="report-hint">
                        Rencana pernikahan ini sudah berstatus Premium. Kamu dan pasangan bisa langsung menyusun serta
                        mengunduh laporan PDF kapan saja.
                    </p>
                    <div class="report-actions">
                        <a class="button button-primary" href="/report">Buka Laporan Pernikahan</a>
                    </div>
                </section>
            </template>

            <template v-else>
                <section class="card card-pad pro-benefits">
                    <h2 class="pro-benefits-title">Benefit Premium</h2>
                    <ul class="pro-benefit-list">
                        <li v-for="benefit in premiumBenefits" :key="benefit" class="pro-benefit-item">
                            <svg class="pro-benefit-check" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                                <path d="M5 12.5l4.5 4.5L19 7.5"></path>
                            </svg>
                            <span>{{ benefit }}</span>
                        </li>
                    </ul>
                </section>

                <section v-if="showPaymentPanel" id="paket-pro" class="card card-pad report-pricing">
                    <div class="report-pricing-head">
                        <div class="report-pricing-copy">
                            <p class="eyebrow">LAPORAN PDF PREMIUM</p>
                            <h2 class="section-title">Aktifkan untuk rencana pernikahan ini</h2>
                            <p class="report-hint">{{ paymentHint }}</p>
                        </div>
                        <div v-if="pricing.price_label" class="report-price">
                            <small>Harga</small>
                            <strong>{{ pricing.price_label }}</strong>
                        </div>
                    </div>

                    <div v-if="showBuyButton || showCheckStatus" class="report-actions report-payment-actions">
                        <button
                            v-if="showBuyButton"
                            type="button"
                            class="button button-primary"
                            :disabled="isBusy"
                            @click="handleBuyPro"
                        >{{ isProcessing && !isChangingMethod ? 'Memproses...' : (hasPendingPayment ? 'Lanjutkan pembayaran' : 'Beli Premium') }}</button>
                        <button
                            v-if="showBuyButton && showCheckStatus"
                            type="button"
                            class="button button-quiet"
                            :disabled="isBusy"
                            @click="handleChangeMethod"
                        >{{ isChangingMethod ? 'Mengganti metode...' : 'Ganti metode pembayaran' }}</button>
                        <button
                            v-if="showCheckStatus"
                            type="button"
                            class="button button-quiet"
                            :disabled="isBusy"
                            @click="handleCheckStatus"
                        >{{ isChecking ? 'Memeriksa...' : 'Cek status pembayaran' }}</button>
                        <button
                            v-if="showBuyButton && showCheckStatus"
                            type="button"
                            class="button button-quiet"
                            :disabled="isBusy"
                            @click="handleCancelPayment"
                        >{{ isCancelling ? 'Membatalkan...' : 'Batalkan pembayaran' }}</button>
                    </div>
                    <p v-if="paymentMessage" class="report-note" role="status" aria-live="polite">{{ paymentMessage }}</p>
                    <p v-if="paymentError" class="report-warning" role="alert">{{ paymentError }}</p>

                    <div v-if="showInstructions" class="report-instructions">
                        <h3>Instruksi pembayaran</h3>
                        <p>{{ pricing.payment_instructions }}</p>
                    </div>

                    <div v-if="showWhatsapp" class="report-actions">
                        <a
                            class="button button-primary report-wa-button"
                            :href="pricing.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                        >Konfirmasi via WhatsApp</a>
                    </div>
                </section>

                <section v-else class="card card-pad report-coming-soon">
                    <span class="status-badge todo">Segera hadir</span>
                    <h2 class="section-title">Paket Berbayar segera hadir</h2>
                    <p class="report-hint">
                        Fitur Premium sedang disiapkan. Harga dan cara aktivasi akan tampil di halaman ini setelah
                        tersedia.
                    </p>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
