<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface GoogleRecaptchaOptions {
    sitekey: string;
    callback: (token: string) => void;
    'expired-callback': () => void;
    'error-callback': () => void;
}

interface GoogleRecaptchaApi {
    ready(callback: () => void): void;
    render(container: HTMLElement, options: GoogleRecaptchaOptions): number;
    reset(widgetId?: number): void;
}

declare global {
    interface Window {
        grecaptcha?: GoogleRecaptchaApi;
    }
}

const props = defineProps<{
    urls: {
        home: string;
        login: string;
        register: string;
        trackEvent: string;
        organizerInquiry: string;
    };
    minWeddingDate: string;
    promotionEndsAt: string | null;
    promotionTimezone: string;
    organizerContact: {
        ready: boolean;
        email: string;
        whatsappUrl: string;
    };
    recaptcha: {
        enabled: boolean;
        siteKey: string | null;
    };
    adSense: {
        enabled: boolean;
        publisherId: string;
        landingSlotId: string;
    };
    socialProof?: {
        launching?: boolean;
        couples: number;
        vendors: number;
        cities: number;
        citiesAvailable?: number;
        vendorCategoryCount?: number;
        vendorCategories?: string[];
        featuredVendors: Array<{ name: string; category: string | null; city: string | null }>;
    };
}>();

// Bukti sosial hanya dari data asli; blok kosong tidak ditampilkan sama sekali.
const socialProof = computed(() => props.socialProof ?? { couples: 0, vendors: 0, cities: 0, featuredVendors: [] });
const hasSocialProof = computed(() => socialProof.value.couples > 0 || socialProof.value.vendors > 0 || (socialProof.value.citiesAvailable ?? 0) > 0);
const socialProofStats = computed(() => [
    { value: socialProof.value.couples, label: 'Pasangan terdaftar', hint: 'Sedang merencanakan hari bahagianya' },
    { value: socialProof.value.vendors, label: 'Vendor di katalog', hint: 'Katering, MUA, dekorasi, dokumentasi & lainnya' },
    { value: socialProof.value.cities, label: 'Kota jangkauan', hint: 'Tempat vendor dan venue tersedia' },
].filter((stat) => stat.value > 0));

// Fase launching: pengguna/vendor masih sedikit, jadi yang ditonjolkan metrik
// yang sudah besar sejak hari pertama (kota pilihan & kategori vendor) —
// tetap angka asli, tanpa menampilkan jumlah pengguna awal yang kecil.
// Ide tema kotak seserahan khas Indonesia (foto hantaran asli).
const seserahanItems = [
    { name: 'Perangkat Salat', category: 'Ibadah', contents: 'Mukena, Al-Qur\'an, sajadah, tasbih', image: 'perangkat-salat' },
    { name: 'Tas & Sepatu', category: 'Busana', contents: 'Tas, sepatu, dompet', image: 'tas-sepatu' },
    { name: 'Handuk & Mandi', category: 'Perawatan', contents: 'Handuk, sabun, parfum', image: 'handuk-mandi' },
    { name: 'Skincare & Kosmetik', category: 'Perawatan', contents: 'Skincare, bedak, lipstik', image: 'skincare' },
    { name: 'Kain & Batik', category: 'Busana', contents: 'Batik, sarung, selendang', image: 'kain-batik' },
    { name: 'Perhiasan', category: 'Aksesoris', contents: 'Cincin, gelang, liontin', image: 'perhiasan' },
    { name: 'Kue & Manisan', category: 'Hantaran', contents: 'Kue basah, cokelat, permen', image: 'kue-manisan' },
    { name: 'Buah & Hantaran', category: 'Hantaran', contents: 'Buah segar, kue keranjang', image: 'buah-hantaran' },
    { name: 'Parcel Makanan', category: 'Hantaran', contents: 'Kopi, teh, makanan kering', image: 'parcel-makanan' },
    { name: 'Box & Dekorasi', category: 'Kemasan', contents: 'Box, pita, bunga', image: 'box-dekorasi' },
];
const seserahanLoop = computed(() => [...seserahanItems, ...seserahanItems]);

const isLaunching = computed(() => socialProof.value.launching ?? (socialProof.value.couples < 10 && socialProof.value.vendors < 10));
const launchStats = computed(() => [
    { value: `${(socialProof.value.citiesAvailable ?? 0).toLocaleString('id-ID')}`, label: 'Kota pilihan venue', hint: 'Tersedia sejak hari pertama' },
    ...((socialProof.value.vendorCategoryCount ?? socialProof.value.vendorCategories?.length ?? 0) > 0 ? [{ value: `${socialProof.value.vendorCategoryCount ?? socialProof.value.vendorCategories!.length}`, label: 'Kategori vendor', hint: 'Dari katering sampai dokumentasi' }] : []),
].filter((stat) => stat.value !== '0'));

const mobileMenuOpen = ref(false);
const openFaq = ref<number | null>(null);
const captchaContainer = ref<HTMLDivElement | null>(null);
const captchaLoadError = ref('');
const organizerInquiryForm = useForm({
    name: '',
    brand_name: '',
    email: '',
    whatsapp: '',
    clients_per_month: '',
    consent: false,
    captcha_token: '',
});
const currentTimestamp = ref(Date.now());
const promotionEndTimestamp = props.promotionEndsAt ? Date.parse(props.promotionEndsAt) : null;
const promotionActive = computed(() => promotionEndTimestamp === null || currentTimestamp.value < promotionEndTimestamp);
const promotionCountdown = computed(() => {
    if (promotionEndTimestamp === null || !promotionActive.value) {
        return null;
    }

    const totalSeconds = Math.max(0, Math.floor((promotionEndTimestamp - currentTimestamp.value) / 1000));

    return {
        days: Math.floor(totalSeconds / 86_400),
        hours: Math.floor((totalSeconds % 86_400) / 3_600),
        minutes: Math.floor((totalSeconds % 3_600) / 60),
        seconds: totalSeconds % 60,
    };
});
const promotionEndsAtLabel = computed(() => {
    if (promotionEndTimestamp === null) {
        return '';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
        timeZone: props.promotionTimezone,
    }).format(new Date(promotionEndTimestamp));
});
const accountCtaLabel = computed(() => promotionActive.value ? 'Mulai gratis' : 'Buat akun');
const showLandingAd = computed(() => props.adSense.enabled
    && props.adSense.publisherId !== ''
    && props.adSense.landingSlotId !== '');

const budgetCalculatorDefaults = { budget: 70_000_000, guests: 460 };
const budgetCalculatorMin = 0;
const budgetCalculatorMax = 2_000_000_000;
const budgetCalculatorStep = 500_000;
const guestCalculatorMin = 0;
const guestCalculatorMax = 2000;
const guestCalculatorStep = 10;
const calculatorBudget = ref(budgetCalculatorDefaults.budget);
const calculatorGuests = ref(budgetCalculatorDefaults.guests);
const calculatorAllocations = [
    { key: 'catering', label: 'Katering', percent: 42, color: '#4e7c34' },
    { key: 'venue', label: 'Gedung', percent: 15, color: '#7da657' },
    { key: 'decor', label: 'Dekorasi', percent: 10, color: '#b8cfa1' },
    { key: 'documentation', label: 'Dokumentasi', percent: 5, color: '#cfa31c' },
    { key: 'planner', label: 'Jasa WO', percent: 4, color: '#e8c76c' },
    { key: 'misc', label: 'Rias, hiburan, cadangan', percent: 24, color: '#e9bda7' },
];
const formatRupiah = (value: number): string => `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.max(0, Math.round(value)))}`;
const calculatorBudgetLabel = computed(() => formatRupiah(calculatorBudget.value));
const calculatorGuestsLabel = computed(() => `${new Intl.NumberFormat('id-ID').format(calculatorGuests.value)} orang`);
const calculatorBudgetProgress = computed(() => ((calculatorBudget.value - budgetCalculatorMin) / (budgetCalculatorMax - budgetCalculatorMin)) * 100);
const calculatorGuestProgress = computed(() => ((calculatorGuests.value - guestCalculatorMin) / (guestCalculatorMax - guestCalculatorMin)) * 100);
const calculatorPerGuest = computed(() => {
    if (calculatorGuests.value <= 0) {
        return 0;
    }

    return Math.round((calculatorBudget.value / calculatorGuests.value) / 1000) * 1000;
});
const calculatorTier = computed(() => {
    if (calculatorPerGuest.value <= 200_000) {
        return 'Ekonomis';
    }

    if (calculatorPerGuest.value <= 500_000) {
        return 'Menengah';
    }

    return 'Premium';
});
const calculatorSummary = computed(() => `${calculatorTier.value}, sekitar ${formatRupiah(calculatorPerGuest.value)} per tamu`);
const calculatorRows = computed(() => calculatorAllocations.map((item) => {
    const amount = Math.round((calculatorBudget.value * item.percent) / 100);

    return { ...item, amount, amountLabel: formatRupiah(amount) };
}));

function clampCalculatorValue(value: number, min: number, max: number, step: number): number {
    const stepped = Math.round(value / step) * step;

    return Math.min(max, Math.max(min, stepped));
}

function setCalculatorBudget(value: number): void {
    calculatorBudget.value = clampCalculatorValue(value, budgetCalculatorMin, budgetCalculatorMax, budgetCalculatorStep);
}

function adjustCalculatorBudget(delta: number): void {
    setCalculatorBudget(calculatorBudget.value + delta);
}

function setCalculatorGuests(value: number): void {
    calculatorGuests.value = clampCalculatorValue(value, guestCalculatorMin, guestCalculatorMax, guestCalculatorStep);
}

function adjustCalculatorGuests(delta: number): void {
    setCalculatorGuests(calculatorGuests.value + delta);
}

function resetBudgetCalculator(): void {
    calculatorBudget.value = budgetCalculatorDefaults.budget;
    calculatorGuests.value = budgetCalculatorDefaults.guests;
}

function rangeTrackStyle(progress: number): Record<string, string> {
    const clamped = Math.min(100, Math.max(0, progress));

    return {
        background: `linear-gradient(to right, #4e7c34 0%, #4e7c34 ${clamped}%, #e5eadb ${clamped}%, #e5eadb 100%)`,
    };
}

interface DemoFeatureRow {
    title: string;
    meta: string;
    value: string;
    progress?: number;
    tone?: 'sage' | 'gold' | 'rose';
    state?: 'done' | 'active' | 'todo';
}

interface DemoFeature {
    key: string;
    label: string;
    icon: string;
    group: string;
    eyebrow: string;
    headline: string;
    description: string;
    highlights: string[];
    stats: { label: string; value: string; hint: string }[];
    panelTitle: string;
    panelSubtitle: string;
    panelChip: string;
    rows: DemoFeatureRow[];
}

const demoFeatures: DemoFeature[] = [
    {
        key: 'dashboard',
        label: 'Dashboard',
        icon: '⌂',
        group: 'WORKSPACE',
        eyebrow: 'RINGKASAN',
        headline: 'Semua yang penting, dalam satu layar.',
        description: 'Lihat progress persiapan, sisa anggaran, dan tugas berikutnya tanpa harus membuka banyak catatan.',
        highlights: ['Progress otomatis', 'Tugas berikutnya', 'Sisa anggaran'],
        stats: [
            { label: 'Progress persiapan', value: '68%', hint: '12 dari 18 langkah' },
            { label: 'Anggaran terpakai', value: 'Rp18,4 jt', hint: 'dari Rp50 jt' },
            { label: 'Menuju hari-H', value: '264 hari', hint: '12 Sep 2027' },
        ],
        panelTitle: 'Ringkasan persiapan',
        panelSubtitle: 'Nina & Ponar · 12 September 2027',
        panelChip: '68% selesai',
        rows: [
            { title: 'Gedung & pelaminan', meta: 'Dikonfirmasi', value: 'Rp7,2 jt', progress: 48, tone: 'sage', state: 'done' },
            { title: 'Katering', meta: 'DP sudah dibayar', value: 'Rp6 jt', progress: 30, tone: 'gold', state: 'active' },
            { title: 'Dokumentasi', meta: 'Menunggu jadwal', value: 'Rp3,8 jt', progress: 38, tone: 'rose', state: 'todo' },
            { title: 'Lain-lain', meta: 'Anggaran cadangan', value: 'Rp1,4 jt', progress: 28, tone: 'sage', state: 'todo' },
        ],
    },
    {
        key: 'timeline',
        label: 'Timeline',
        icon: '◷',
        group: 'WORKSPACE',
        eyebrow: 'CHECKLIST',
        headline: 'Tahu langkah berikutnya, satu per satu.',
        description: 'Checklist persiapan tersusun berdasarkan waktu. Centang tugas selesai dan lihat apa yang perlu dikerjakan minggu ini.',
        highlights: ['Urut waktu', 'Filter status', 'Mode mingguan'],
        stats: [
            { label: 'Selesai minggu ini', value: '8/12', hint: 'Tugas persiapan' },
            { label: 'Tugas berikutnya', value: '3 hari', hint: 'Konfirmasi dekorasi' },
            { label: 'Terlambat', value: '0', hint: 'Semua sesuai jadwal' },
        ],
        panelTitle: 'Timeline persiapan',
        panelSubtitle: 'Minggu ini · Menuju 12 September 2027',
        panelChip: 'Minggu ini',
        rows: [
            { title: 'Tentukan tanggal acara', meta: '12 Sep 2027', value: 'Selesai', state: 'done' },
            { title: 'Pilih kota venue', meta: 'Bandung', value: 'Selesai', state: 'done' },
            { title: 'Bandingkan vendor katering', meta: 'Minggu ini', value: 'Berlangsung', state: 'active' },
            { title: 'Booking venue & dekorasi', meta: 'Bulan ini', value: 'Berikutnya', state: 'todo' },
            { title: 'Susun daftar tamu', meta: '2 bulan lagi', value: 'Belum mulai', state: 'todo' },
        ],
    },
    {
        key: 'budget',
        label: 'Anggaran',
        icon: '▤',
        group: 'KEUANGAN',
        eyebrow: 'BUDGET',
        headline: 'Setiap rupiah punya tempatnya.',
        description: 'Bandingkan skenario anggaran, catat pembayaran, dan pantau sisa dana agar rencana tetap realistis.',
        highlights: ['Skenario budget', 'Catat pembayaran', 'Sisa terpantau'],
        stats: [
            { label: 'Total anggaran', value: 'Rp50 jt', hint: 'Skenario terpilih' },
            { label: 'Sudah terpakai', value: 'Rp18,4 jt', hint: '37% dari total' },
            { label: 'Sisa anggaran', value: 'Rp31,6 jt', hint: 'Masih aman' },
        ],
        panelTitle: 'Alokasi anggaran',
        panelSubtitle: 'Skenario Rp50 juta · Pembayaran terpantau',
        panelChip: '37% terpakai',
        rows: [
            { title: 'Gedung & pelaminan', meta: 'Rp7,2 jt dari Rp15 jt', value: '48%', progress: 48, tone: 'sage' },
            { title: 'Katering', meta: 'Rp6 jt dari Rp20 jt', value: '30%', progress: 30, tone: 'gold' },
            { title: 'Dokumentasi', meta: 'Rp3,8 jt dari Rp10 jt', value: '38%', progress: 38, tone: 'rose' },
            { title: 'Lain-lain', meta: 'Rp1,4 jt dari Rp5 jt', value: '28%', progress: 28, tone: 'sage' },
        ],
    },
    {
        key: 'vendors',
        label: 'Vendor',
        icon: '✳',
        group: 'PERSIAPAN',
        eyebrow: 'VENDOR LOKAL',
        headline: 'Temukan vendor di sekitar venue.',
        description: 'Jelajahi rekomendasi berdasarkan kota, simpan kandidat, dan tandai vendor yang sudah dihubungi.',
        highlights: ['Rekomendasi kota', 'Simpan kandidat', 'Status follow-up'],
        stats: [
            { label: 'Vendor disimpan', value: '6', hint: '2 kategori utama' },
            { label: 'Kota venue', value: 'Bandung', hint: 'Rekomendasi lokal' },
            { label: 'Sudah dihubungi', value: '3', hint: 'Menunggu konfirmasi' },
        ],
        panelTitle: 'Vendor pilihan kalian',
        panelSubtitle: 'Rekomendasi untuk venue di Bandung',
        panelChip: '6 tersimpan',
        rows: [
            { title: 'Rasa & Rasa Katering', meta: 'Katering · Bandung', value: 'Tersimpan', state: 'done' },
            { title: 'Aksara Decor', meta: 'Dekorasi · Bandung', value: 'Dihubungi', state: 'active' },
            { title: 'Lensa Senja', meta: 'Dokumentasi · Cimahi', value: 'Tersimpan', state: 'done' },
            { title: 'Ayana Hall', meta: 'Venue · Lembang', value: 'Menunggu', state: 'todo' },
        ],
    },
    {
        key: 'guests',
        label: 'Daftar tamu',
        icon: '♙',
        group: 'HARI-H',
        eyebrow: 'TAMU',
        headline: 'Satu daftar, status yang jelas.',
        description: 'Kelompokkan tamu, kirim undangan digital, dan pantau konfirmasi kehadiran tanpa catatan terpisah.',
        highlights: ['Kelompok tamu', 'Undangan digital', 'Status RSVP'],
        stats: [
            { label: 'Total tamu', value: '180', hint: 'Dari 2 keluarga' },
            { label: 'RSVP hadir', value: '96', hint: '53% konfirmasi' },
            { label: 'Belum konfirmasi', value: '54', hint: 'Perlu diingatkan' },
        ],
        panelTitle: 'Daftar tamu & RSVP',
        panelSubtitle: 'Undangan digital · Konfirmasi kehadiran',
        panelChip: '96 hadir',
        rows: [
            { title: 'Keluarga besar', meta: '80 tamu · Undangan digital', value: '62 hadir', progress: 78, tone: 'sage' },
            { title: 'Teman kantor', meta: '40 tamu · Undangan digital', value: '24 hadir', progress: 60, tone: 'gold' },
            { title: 'Tetangga & komunitas', meta: '60 tamu · Undangan cetak', value: '10 hadir', progress: 17, tone: 'rose' },
        ],
    },
    {
        key: 'rundown',
        label: 'Rundown acara',
        icon: '☷',
        group: 'HARI-H',
        eyebrow: 'HARI-H',
        headline: 'Susunan acara yang bisa dibagikan.',
        description: 'Atur rangkaian acara per jam, tentukan penanggung jawab, lalu ekspor rundown ke PDF untuk tim dan keluarga.',
        highlights: ['Susunan per jam', 'PIC acara', 'Ekspor PDF'],
        stats: [
            { label: 'Durasi acara', value: '6 jam', hint: 'Akad + resepsi' },
            { label: 'Rangkaian acara', value: '9', hint: 'Sudah tersusun' },
            { label: 'Petugas', value: '12', hint: 'Tim & keluarga' },
        ],
        panelTitle: 'Rundown hari-H',
        panelSubtitle: 'Sabtu, 12 September 2027 · Bandung',
        panelChip: '9 rangkaian',
        rows: [
            { title: '07.00 · Persiapan venue', meta: 'Tim dekorasi', value: 'Selesai', state: 'done' },
            { title: '08.30 · Akad nikah', meta: 'Penghulu & keluarga', value: 'Selesai', state: 'done' },
            { title: '10.00 · Resepsi', meta: 'MC & tim acara', value: 'Berlangsung', state: 'active' },
            { title: '12.30 · Makan siang', meta: 'Katering', value: 'Berikutnya', state: 'todo' },
            { title: '14.00 · Foto keluarga', meta: 'Fotografer', value: 'Berikutnya', state: 'todo' },
        ],
    },
];

const activeDemo = ref('dashboard');
const activeFeature = computed<DemoFeature>(() => demoFeatures.find((feature) => feature.key === activeDemo.value) ?? demoFeatures[0]!);
const demoGroups = computed(() => {
    const groups: { name: string; items: DemoFeature[] }[] = [];

    for (const feature of demoFeatures) {
        const lastGroup = groups[groups.length - 1];
        if (lastGroup && lastGroup.name === feature.group) {
            lastGroup.items.push(feature);
        } else {
            groups.push({ name: feature.group, items: [feature] });
        }
    }

    return groups;
});

function demoBarClass(tone?: DemoFeatureRow['tone']): string {
    if (tone === 'gold') {
        return 'bg-[#c4b38b]';
    }
    if (tone === 'rose') {
        return 'bg-[#c99c91]';
    }

    return 'bg-sage';
}

function demoStateClass(state?: DemoFeatureRow['state']): string {
    if (state === 'done') {
        return 'bg-sage/10 text-sage';
    }
    if (state === 'active') {
        return 'bg-[#f3eedf] text-[#a38b50]';
    }

    return 'border border-charcoal/10 text-charcoal/25';
}

function demoValueClass(state?: DemoFeatureRow['state']): string {
    if (state === 'done') {
        return 'text-sage';
    }
    if (state === 'active') {
        return 'text-[#a38b50]';
    }

    return 'text-charcoal/40';
}

const demoTimelineRows = demoFeatures.find((feature) => feature.key === 'timeline')!.rows;
const demoChecked = ref<Record<string, boolean>>({});
const demoTimelineCheckedCount = computed(() => demoTimelineRows.filter((row) => isDemoRowChecked(row)).length);

const demoStatIcons = ['◷', '▤', '✦'];
const demoMoreFeatures = computed(() => demoFeatures.filter((feature) => !['dashboard', 'timeline', 'budget'].includes(feature.key)));
const demoMoreActive = computed(() => demoMoreFeatures.value.some((feature) => feature.key === activeDemo.value));

function demoStatIcon(index: number): string {
    return demoStatIcons[index % demoStatIcons.length] ?? '✦';
}

function selectDemo(key: string, event?: Event): void {
    activeDemo.value = key;
    const details = (event?.target as HTMLElement | null)?.closest('details');
    if (details) {
        details.open = false;
    }
}

function isDemoRowCheckable(row: DemoFeatureRow): boolean {
    return activeFeature.value.key === 'timeline' && Boolean(row.state);
}

function isDemoRowChecked(row: DemoFeatureRow): boolean {
    return demoChecked.value[row.title] ?? row.state === 'done';
}

function toggleDemoRow(row: DemoFeatureRow): void {
    if (!isDemoRowCheckable(row)) {
        return;
    }

    demoChecked.value = {
        ...demoChecked.value,
        [row.title]: !isDemoRowChecked(row),
    };
}

function demoRowState(row: DemoFeatureRow): DemoFeatureRow['state'] | undefined {
    if (!row.state) {
        return undefined;
    }

    if (isDemoRowCheckable(row)) {
        return isDemoRowChecked(row) ? 'done' : 'todo';
    }

    return row.state;
}

function demoRowValue(row: DemoFeatureRow): string {
    if (!isDemoRowCheckable(row)) {
        return row.value;
    }

    return isDemoRowChecked(row) ? 'Selesai' : 'Belum selesai';
}

let promotionTimer: number | undefined;
let recaptchaWidgetId: number | undefined;

const faqItems = computed(() => [
    {
        question: 'Apakah data rencana saya aman?',
        answer: 'Rencana tersimpan di akun kalian. Gunakan kata sandi yang kuat dan jangan membagikannya untuk membantu menjaga akses tetap aman.',
    },
    {
        question: 'Apakah ada biaya selama special launching?',
        answer: promotionActive.value
            ? 'Selama special launching semua paket gratis. Harga normalnya Rp49.000/bln untuk Bismillah Premium dan Rp299.000/bln untuk Wedding Organizer — setelah promo berakhir, harga itulah yang berlaku. Paket dasar tetap gratis.'
            : 'Paket dasar tetap gratis. Harga normal Bismillah Premium Rp49.000/bln dan Wedding Organizer Rp299.000/bln.',
    },
    {
        question: 'Bisa berbagi akses langsung dengan pasangan?',
        answer: 'Untuk saat ini, rencana terhubung ke akun pemilik. Rundown bisa diekspor ke PDF untuk dibagikan; akses kolaboratif dalam satu rencana belum tersedia.',
    },
]);

function toggleFaq(index: number): void {
    openFaq.value = openFaq.value === index ? null : index;
}

function submitOrganizerInquiry(): void {
    organizerInquiryForm.post(props.urls.organizerInquiry, {
        preserveScroll: true,
        onFinish: () => {
            organizerInquiryForm.captcha_token = '';
            if (recaptchaWidgetId !== undefined) {
                window.grecaptcha?.reset(recaptchaWidgetId);
            }
        },
    });
}

function renderRecaptcha(): void {
    const api = window.grecaptcha;
    if (!api || !captchaContainer.value || recaptchaWidgetId !== undefined || !props.recaptcha.siteKey) {
        return;
    }

    api.ready(() => {
        if (!captchaContainer.value || recaptchaWidgetId !== undefined || !props.recaptcha.siteKey) {
            return;
        }

        recaptchaWidgetId = api.render(captchaContainer.value, {
            sitekey: props.recaptcha.siteKey,
            callback: (token) => {
                organizerInquiryForm.captcha_token = token;
                captchaLoadError.value = '';
            },
            'expired-callback': () => {
                organizerInquiryForm.captcha_token = '';
            },
            'error-callback': () => {
                organizerInquiryForm.captcha_token = '';
                captchaLoadError.value = 'Google reCAPTCHA gagal dimuat. Silakan coba lagi atau hubungi kami melalui email.';
            },
        });
    });
}

function loadRecaptcha(): void {
    if (!props.recaptcha.enabled || !captchaContainer.value) {
        return;
    }

    if (window.grecaptcha) {
        renderRecaptcha();
        return;
    }

    let script = document.querySelector<HTMLScriptElement>('script[data-google-recaptcha]');
    if (!script) {
        script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?render=explicit';
        script.async = true;
        script.defer = true;
        script.dataset.googleRecaptcha = 'true';
        document.head.appendChild(script);
    }

    script.addEventListener('load', renderRecaptcha, { once: true });
    script.addEventListener('error', () => {
        captchaLoadError.value = 'Google reCAPTCHA tidak dapat dihubungi. Silakan coba lagi atau hubungi kami melalui email.';
    }, { once: true });
}

const registerEventPositionLabels: Record<string, string> = {
    daftar: 'Form pendaftaran',
    paket: 'Paket harga',
    faq: 'FAQ',
    'demo-app': 'Demo aplikasi',
    'cara-kerja': 'Cara kerja',
    kalkulator: 'Kalkulator budget',
    fitur: 'Fitur',
};

function resolveEventPosition(element: Element | null): string {
    let node: Element | null = element;

    while (node) {
        if (node instanceof HTMLElement) {
            if (node.dataset.trackPosition) {
                return node.dataset.trackPosition;
            }
            if (node.tagName === 'HEADER') {
                return 'Header';
            }
            if (node.tagName === 'FOOTER') {
                return 'Footer';
            }
            if (node.tagName === 'SECTION' && node.id) {
                return registerEventPositionLabels[node.id] ?? 'Halaman';
            }
        }

        node = node.parentElement;
    }

    return 'Halaman';
}

function sendLandingEvent(name: string, label: string): void {
    if (typeof window === 'undefined' || !props.urls.trackEvent) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    void fetch(props.urls.trackEvent, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: JSON.stringify({ name, label }),
        credentials: 'same-origin',
        keepalive: true,
    }).catch(() => {});
}

function isRegisterHref(href: string): boolean {
    try {
        return new URL(href, window.location.origin).pathname
            === new URL(props.urls.register, window.location.origin).pathname;
    } catch {
        return false;
    }
}

function handleLandingClick(event: MouseEvent): void {
    const target = event.target;
    if (!(target instanceof Element)) {
        return;
    }

    const anchor = target.closest('a[href]');
    if (!(anchor instanceof HTMLAnchorElement)) {
        return;
    }

    if (!isRegisterHref(anchor.getAttribute('href') ?? '')) {
        return;
    }

    sendLandingEvent('register_click', resolveEventPosition(anchor));
}

function handleRegisterFormSubmit(): void {
    sendLandingEvent('register_click', 'Form pendaftaran');
}

onMounted(() => {
    loadRecaptcha();
    document.addEventListener('click', handleLandingClick, true);

    if (promotionEndTimestamp !== null) {
        promotionTimer = window.setInterval(() => {
            currentTimestamp.value = Date.now();
            if (currentTimestamp.value >= promotionEndTimestamp) {
                window.clearInterval(promotionTimer);
                promotionTimer = undefined;
            }
        }, 1000);
    }
});

onUnmounted(() => {
    document.removeEventListener('click', handleLandingClick, true);

    if (recaptchaWidgetId !== undefined) {
        window.grecaptcha?.reset(recaptchaWidgetId);
    }
    if (promotionTimer !== undefined) {
        window.clearInterval(promotionTimer);
    }
});
</script>

<template>
    <Head title="Wedding Planner Gratis untuk Pernikahan | Bismillah" />

    <div class="min-h-screen">
        <header class="sticky top-0 z-40 bg-cream/80 backdrop-blur-xl">
            <div class="mx-auto max-w-7xl px-4 pb-2 pt-3 sm:px-5 lg:px-8">
                <nav class="flex items-center justify-between gap-3 rounded-full border border-charcoal/10 bg-white/90 py-2 pl-3 pr-2 shadow-[0_18px_45px_-28px_rgba(45,45,45,.45)] backdrop-blur sm:pl-4" aria-label="Navigasi utama">
                    <a :href="urls.home" class="flex shrink-0 items-center gap-2.5" aria-label="Bismillah Wedding Planner, beranda">
                        <span class="grid h-9 w-9 place-items-center rounded-xl rounded-bl-md bg-sage text-base font-display text-white">bn</span>
                        <span class="leading-tight"><strong class="block font-display text-base text-charcoal sm:text-lg">Bismillah</strong><small class="text-[8px] font-semibold tracking-[.2em] text-sage sm:text-[9px]">WEDDING PLANNER</small></span>
                    </a>
                    <div class="hidden items-center gap-0.5 text-sm text-charcoal/70 lg:flex">
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#fitur">Fitur</a>
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#demo-app">Demo</a>
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#cara-kerja">Cara kerja</a>
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#kalkulator">Kalkulator</a>
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#paket">Paket</a>
                        <a class="rounded-full px-3.5 py-2.5 transition hover:bg-sage/10 hover:text-sage" href="#faq">FAQ</a>
                    </div>
                    <div class="hidden items-center gap-1 md:flex">
                        <a :href="urls.login" class="rounded-full px-3.5 py-2.5 text-sm font-semibold text-charcoal transition hover:bg-sage/10 hover:text-sage sm:px-4">Masuk</a>
                        <a :href="urls.register" class="group relative inline-flex items-center gap-2.5 overflow-hidden rounded-full bg-sage py-1.5 pl-5 pr-1.5 text-sm font-semibold text-white shadow-lg shadow-sage/20 transition hover:bg-[#74834a]">
                            <span class="btn-shine" aria-hidden="true"></span>
                            <span>{{ accountCtaLabel }}</span>
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-white text-sage transition group-hover:rotate-45">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
                            </span>
                        </a>
                    </div>
                    <button
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-charcoal/10 text-xl md:hidden"
                        type="button"
                        aria-controls="mobile-menu"
                        :aria-expanded="mobileMenuOpen"
                        :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >☰</button>
                </nav>
                <div id="mobile-menu" class="mt-2 rounded-3xl border border-charcoal/10 bg-white/95 p-3 shadow-[0_20px_45px_-28px_rgba(45,45,45,.45)] backdrop-blur md:hidden" :hidden="!mobileMenuOpen">
                    <div class="grid gap-1">
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#fitur" @click="mobileMenuOpen = false">Fitur</a>
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#demo-app" @click="mobileMenuOpen = false">Demo aplikasi</a>
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#cara-kerja" @click="mobileMenuOpen = false">Cara kerja</a>
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#kalkulator" @click="mobileMenuOpen = false">Kalkulator</a>
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#paket" @click="mobileMenuOpen = false">Paket</a>
                        <a class="rounded-2xl px-4 py-3 text-sm hover:bg-sage/10" href="#faq" @click="mobileMenuOpen = false">FAQ</a>
                        <div class="mt-1 border-t border-charcoal/5 pt-2">
                            <a :href="urls.login" class="block rounded-2xl px-4 py-3 text-sm font-semibold text-sage hover:bg-sage/10" @click="mobileMenuOpen = false">Masuk</a>
                            <a :href="urls.register" class="relative mt-1 flex items-center justify-between overflow-hidden rounded-full bg-sage py-2 pl-5 pr-2 text-sm font-semibold text-white">
                                <span class="btn-shine" aria-hidden="true"></span>
                                <span>{{ accountCtaLabel }}</span>
                                <span class="grid h-8 w-8 place-items-center rounded-full bg-white text-sage">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main>
            <section class="relative isolate overflow-hidden bg-[#f8f5ef]">
                <div class="absolute inset-x-0 top-0 z-10 h-px bg-gradient-to-r from-transparent via-[#c9a86a]/60 to-transparent" aria-hidden="true"></div>
                <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                    <div class="hero-glow-cool absolute -right-32 -top-40 h-[34rem] w-[34rem] rounded-full bg-[radial-gradient(circle,rgba(154,169,124,0.20),transparent_68%)]"></div>
                    <div class="hero-glow-warm absolute -bottom-48 -left-32 h-[30rem] w-[30rem] rounded-full bg-[radial-gradient(circle,rgba(201,168,106,0.16),transparent_68%)]"></div>
                    <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-b from-transparent to-cream"></div>
                </div>
                <div class="mx-auto grid max-w-7xl items-start gap-10 px-5 pb-14 pt-8 md:pb-20 md:pt-12 lg:grid-cols-[1fr_1.05fr] lg:gap-12 lg:px-8 lg:pb-24 lg:pt-16">
                    <div class="relative z-10">
                        <div class="mb-5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 rounded-full border border-sage/20 bg-white px-4 py-2 text-[10px] font-bold tracking-[.16em] text-sage shadow-sm shadow-sage/5">
                                <span class="h-1.5 w-1.5 rounded-full bg-sage"></span> BISMILLAH, KITA MULAI
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#c9a86a]/30 bg-[#f6efe1] px-3 py-2 text-[10px] font-semibold tracking-[.08em] text-[#9a7b45]">
                                <span aria-hidden="true">✿</span> Dari lamaran sampai resepsi
                            </span>
                        </div>
                        <h1 class="max-w-2xl font-display text-4xl leading-[1.12] tracking-tight text-charcoal sm:text-5xl lg:text-[3.6rem]">
                            Wedding planner gratis untuk atur budget, checklist, dan vendor dalam <span class="text-sage">satu aplikasi</span>.
                        </h1>
                        <p class="mt-6 max-w-xl text-base leading-7 text-charcoal/65 sm:text-lg">
                            Dari perencanaan pernikahan hingga hari resepsi: anggaran, checklist, dan vendor tersusun rapi supaya persiapan terasa lebih tenang.
                        </p>
                        <p class="mt-3 text-sm italic text-sage">Satu langkah kecil hari ini, untuk ikhtiar yang lebih tenang bersama.</p>
                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a :href="urls.register" class="cta-bounce inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-7 text-sm font-semibold text-white shadow-xl shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">
                                {{ promotionActive ? 'Mulai Rencanakan Gratis' : 'Mulai Rencanakan' }} <span class="ml-2">→</span>
                            </a>
                            <a href="#demo-app" class="inline-flex min-h-12 items-center justify-center rounded-full border border-charcoal/15 bg-white px-7 text-sm font-semibold text-charcoal transition hover:border-sage/50 hover:bg-white">
                                Lihat Demo Aplikasi
                            </a>
                        </div>
                        <p class="mt-4 text-sm text-charcoal/60">
                            Sudah punya akun?
                            <a :href="urls.login" class="font-bold text-sage underline-offset-4 hover:underline">Masuk</a>
                        </p>
                        <div class="mt-7 flex flex-wrap gap-2" aria-label="Rangkaian acara pernikahan Indonesia">
                            <span class="rounded-full border border-[#c9a86a]/35 bg-white px-3 py-1.5 text-[10px] font-semibold text-[#8a6d3b]">✿ Akad nikah</span>
                            <span class="rounded-full border border-[#c9a86a]/35 bg-white px-3 py-1.5 text-[10px] font-semibold text-[#8a6d3b]">✿ Seserahan &amp; hantaran</span>
                            <span class="rounded-full border border-[#c9a86a]/35 bg-white px-3 py-1.5 text-[10px] font-semibold text-[#8a6d3b]">✿ Katering &amp; buku tamu</span>
                            <span class="rounded-full border border-[#c9a86a]/35 bg-white px-3 py-1.5 text-[10px] font-semibold text-[#8a6d3b]">✿ MUA, pelaminan &amp; MC</span>
                        </div>
                    </div>

                    <div id="demo" class="relative">
                        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-[#e7d8c8]/40 blur-3xl"></div>
                        <div class="dashboard-frame hero-reveal hero-reveal-1 device-desktop-layer relative rounded-[1.6rem] p-3 sm:p-5">
                            <div class="demo-device-screen overflow-hidden rounded-[1.1rem] border border-charcoal/5 bg-white">
                                <div class="flex items-center justify-between border-b border-charcoal/5 px-4 py-3 sm:px-6">
                                    <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#dba69b]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#e7c77f]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#a7ba9b]"></span></div>
                                    <span class="text-[9px] font-semibold tracking-[.16em] text-charcoal/35">BISMILLAH WEDDING PLANNER</span>
                                    <span class="h-7 w-7 rounded-full bg-[#eee6dc]"></span>
                                </div>
                                <div class="grid gap-4 p-4 sm:grid-cols-[1.25fr_.75fr] sm:p-6">
                                    <div class="space-y-4">
                                        <div><p class="text-[9px] font-bold tracking-[.16em] text-sage">RENCANA PERNIKAHAN</p><h2 class="mt-1 font-display text-xl text-charcoal sm:text-2xl">Nina &amp; Ponar</h2><p class="mt-1 text-[10px] text-charcoal/45">12 September 2027 · Detail tersimpan</p></div>
                                        <div class="rounded-2xl bg-cream p-4">
                                            <div class="flex items-start justify-between"><div><p class="text-[9px] text-charcoal/50">Skenario anggaran</p><strong class="mt-1 block font-display text-xl text-charcoal">Rp50.000.000</strong></div><span class="rounded-full bg-sage/10 px-2.5 py-1 text-[8px] font-bold text-sage">DIPILIH</span></div>
                                            <div class="mt-4 space-y-3">
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Gedung &amp; pelaminan</span><strong>Rp7,2 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[48%] rounded-full bg-sage"></div></div></div>
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Katering</span><strong>Rp6 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[30%] rounded-full bg-[#c4b38b]"></div></div></div>
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Dokumentasi</span><strong>Rp3,8 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[38%] rounded-full bg-[#c99c91]"></div></div></div>
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Lain-lain</span><strong>Rp1,4 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[28%] rounded-full bg-sage/60"></div></div></div>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between rounded-xl border border-charcoal/5 px-3 py-2.5"><span class="text-[9px] text-charcoal/55">Checklist minggu ini</span><span class="text-[9px] font-bold text-sage">8 dari 12 selesai</span></div>
                                    </div>
                                    <div class="hidden space-y-3 sm:block">
                                        <div class="rounded-2xl border border-charcoal/5 p-4"><div class="flex items-center justify-between"><p class="text-[9px] text-charcoal/50">Progress persiapan</p><span class="text-[9px] font-bold text-sage">68%</span></div><div class="mt-3 h-2 rounded-full bg-cream"><div class="h-full w-[68%] rounded-full bg-sage"></div></div><p class="mt-2 text-[8px] text-charcoal/40">Kalian sudah selangkah lebih dekat.</p></div>
                                        <div class="rounded-2xl bg-[#f7f4ed] p-4"><p class="text-[9px] font-bold tracking-wider text-charcoal/45">TUGAS BERIKUTNYA</p><div class="mt-3 flex gap-2.5"><span class="grid h-8 w-8 place-items-center rounded-xl bg-white text-sage">♡</span><div><strong class="block text-[9px]">Konfirmasi vendor dekorasi</strong><span class="mt-1 block text-[8px] text-charcoal/45">Minggu ini · Lamaran</span></div></div></div>
                                        <div class="rounded-2xl border border-charcoal/5 p-4"><p class="text-[9px] font-bold tracking-wider text-charcoal/45">PENGELUARAN</p><div class="mt-2 flex items-end justify-between"><strong class="font-display text-lg">Rp18,4 jt</strong><span class="text-[8px] text-charcoal/45">dari Rp50 jt</span></div><div class="mt-2 flex h-2 gap-1"><span class="w-[37%] rounded-full bg-sage"></span><span class="flex-1 rounded-full bg-cream"></span></div></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="hero-reveal hero-reveal-2 device-mobile-layer absolute -bottom-6 right-0 z-20 hidden w-[204px] rotate-[2deg] drop-shadow-2xl lg:block xl:-right-3 xl:w-[218px]" aria-hidden="true">
                            <div class="demo-device-screen overflow-hidden rounded-[2.3rem] border-[6px] border-[#2d2d2d] bg-[#2d2d2d]">
                                <div class="bg-[#fbfaf7] px-3 pb-0 pt-2">
                                    <div class="mx-auto mb-1.5 h-1 w-9 rounded-full bg-charcoal/15"></div>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-1.5"><span class="font-display text-[12px] font-semibold tracking-tight text-sage">bn</span><span class="text-[7px] font-semibold text-charcoal/75">Dashboard</span></div>
                                        <div class="flex items-center gap-1"><span class="grid h-5 w-5 place-items-center rounded-md border border-charcoal/10 bg-white text-[6px] text-[#c99c91]">◔</span><span class="grid h-5 w-5 place-items-center rounded-full bg-[#eee6dc] text-[6px] font-bold text-charcoal/60">D</span></div>
                                    </div>
                                    <div class="mt-2 border-t border-charcoal/5 pt-2">
                                        <p class="text-[4.5px] font-bold tracking-[.2em] text-charcoal/45">BISMILLAH NIKAH</p>
                                        <h3 class="mt-0.5 font-display text-[18px] leading-[1.08] text-charcoal">Ruang<br>persiapanmu</h3>
                                        <p class="mt-1 text-[6px] leading-[1.5] text-charcoal/50">Sedikit demi sedikit, menuju hari yang paling berarti.</p>
                                        <div class="mt-1.5 flex gap-1">
                                            <span class="rounded-full border border-charcoal/10 bg-white px-1.5 py-1 text-[5px] font-semibold">✦ Panduan</span>
                                            <span class="rounded-full border border-charcoal/10 bg-white px-1.5 py-1 text-[5px] font-semibold">✎ Edit Data Pasangan</span>
                                        </div>
                                        <div class="relative mt-2 overflow-hidden rounded-xl bg-[#eef1e3] p-2">
                                            <span class="absolute -right-4 -top-5 h-16 w-16 rounded-full border border-white/60"></span>
                                            <span class="absolute -right-1 top-2 h-24 w-24 rounded-full border border-white/45"></span>
                                            <p class="relative text-[4.5px] font-bold tracking-[.12em] text-charcoal/55">PERJALANAN MENUJU HARI BAHAGIA</p>
                                            <div class="relative mt-0.5 flex items-start justify-between gap-1.5">
                                                <div class="min-w-0">
                                                    <p class="font-display text-[13px] leading-tight text-charcoal">Leli <span class="text-[#b18b5b]">&amp;</span> Bagus</p>
                                                    <p class="mt-0.5 text-[5px] leading-[1.45] text-charcoal/55">Satu perjalanan, banyak momen indah yang sedang disiapkan.</p>
                                                    <span class="mt-1 inline-flex items-center gap-0.5 rounded border border-charcoal/10 bg-white/60 px-1 py-0.5 text-[4.5px] font-semibold text-charcoal/70">▦ 3 April 2027</span>
                                                </div>
                                                <div class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-white/70 bg-white/50 text-center">
                                                    <div><strong class="block font-display text-[12px] leading-none text-[#4b6654]">112</strong><span class="mt-0.5 block text-[3.5px] font-bold tracking-wide text-[#6c825f]">HARI LAGI</span><span class="mt-0.5 block text-[3.5px] leading-tight text-charcoal/45">menuju hari<br>bahagia</span></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-1.5 grid grid-cols-2 gap-1">
                                            <div class="rounded-lg border border-charcoal/5 bg-white p-1.5">
                                                <div class="flex items-start justify-between"><p class="text-[4.5px] leading-tight text-charcoal/45">Anggaran terpakai</p><span class="grid h-3 w-3 shrink-0 place-items-center rounded bg-[#eef1e3] text-[4.5px] text-sage">▤</span></div>
                                                <strong class="mt-0.5 block font-display text-[7.5px] leading-tight text-charcoal">Rp1.000.000</strong>
                                                <div class="mt-0.5 flex justify-between text-[4px] text-charcoal/40"><span>Rp29 jt tersisa</span><span>3%</span></div>
                                                <div class="mt-1 h-0.5 rounded-full bg-cream"><div class="h-full w-[3%] rounded-full bg-sage"></div></div>
                                            </div>
                                            <div class="rounded-lg border border-charcoal/5 bg-white p-1.5">
                                                <div class="flex items-start justify-between"><p class="text-[4.5px] leading-tight text-charcoal/45">Tabungan terkumpul</p><span class="grid h-3 w-3 shrink-0 place-items-center rounded bg-[#f3eedf] text-[4.5px] text-[#a38b50]">◉</span></div>
                                                <strong class="mt-0.5 block font-display text-[7.5px] leading-tight text-charcoal">Rp3.069.999</strong>
                                                <div class="mt-0.5 flex justify-between text-[4px] text-charcoal/40"><span>Target Rp10 jt</span><span>31%</span></div>
                                                <div class="mt-1 h-0.5 rounded-full bg-cream"><div class="h-full w-[31%] rounded-full bg-[#c4a15b]"></div></div>
                                            </div>
                                            <div class="rounded-lg border border-charcoal/5 bg-white p-1.5">
                                                <div class="flex items-start justify-between"><p class="text-[4.5px] leading-tight text-charcoal/45">Persiapan selesai</p><span class="grid h-3 w-3 shrink-0 place-items-center rounded bg-[#e7eef2] text-[4.5px] text-[#5f7f90]">◷</span></div>
                                                <strong class="mt-0.5 block font-display text-[7.5px] leading-tight text-charcoal">10 / 44</strong>
                                                <div class="mt-0.5 flex justify-between text-[4px] text-charcoal/40"><span>34 tugas tersisa</span><span>23%</span></div>
                                                <div class="mt-1 h-0.5 rounded-full bg-cream"><div class="h-full w-[23%] rounded-full bg-[#8fa9b5]"></div></div>
                                            </div>
                                            <div class="rounded-lg border border-charcoal/5 bg-white p-1.5">
                                                <div class="flex items-start justify-between"><p class="text-[4.5px] leading-tight text-charcoal/45">Dokumen siap</p><span class="grid h-3 w-3 shrink-0 place-items-center rounded bg-[#f3e3df] text-[4.5px] text-[#a66e64]">▧</span></div>
                                                <strong class="mt-0.5 block font-display text-[7.5px] leading-tight text-charcoal">3 / 15</strong>
                                                <div class="mt-0.5 flex justify-between text-[4px] text-charcoal/40"><span>12 dokumen tersisa</span><span>20%</span></div>
                                                <div class="mt-1 h-0.5 rounded-full bg-cream"><div class="h-full w-[20%] rounded-full bg-[#c99c91]"></div></div>
                                            </div>
                                        </div>
                                        <div class="-mx-3 mt-1.5 flex items-center justify-around border-t border-charcoal/5 bg-white px-2 pb-1.5 pt-1 text-center">
                                            <span class="text-[#8A9A5B]"><span class="block text-[8px]">⌂</span><span class="text-[4.5px] font-semibold">Beranda</span></span>
                                            <span class="text-charcoal/45"><span class="block text-[8px]">●</span><span class="text-[4.5px]">Timeline</span></span>
                                            <span class="text-charcoal/45"><span class="block text-[8px]">▤</span><span class="text-[4.5px]">Anggaran</span></span>
                                            <span class="text-charcoal/45"><span class="block text-[8px]">•••</span><span class="text-[4.5px]">Lainnya</span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="hero-reveal hero-reveal-3 absolute -bottom-5 -left-4 hidden items-center gap-3 rounded-2xl border border-charcoal/5 bg-white px-4 py-3 shadow-xl sm:flex">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-sage/10 text-sage">✓</span><span><strong class="block text-[10px]">Lebih tertata</strong><small class="text-[9px] text-charcoal/45">Satu langkah setiap hari</small></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-b border-charcoal/5 bg-white/75">
                <div class="mx-auto grid max-w-7xl gap-5 px-5 py-6 text-center sm:grid-cols-3 lg:px-8">
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">✦</span> Ikhtiar menuju keluarga sakinah</div>
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">▤</span> Rundown siap diekspor ke PDF</div>
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">⌑</span> Privasi akun jadi prioritas</div>
                </div>
            </section>

            <section id="cara-kerja" class="mx-auto max-w-7xl px-5 py-14 sm:py-20 lg:px-8 lg:py-28">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-[10px] font-bold tracking-[.2em] text-sage">LEBIH RINGAN BERSAMA</p>
                    <h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Banyak yang perlu dipikirkan.<br class="hidden sm:block"> Jangan hadapi semuanya sekaligus.</h2>
                    <p class="mt-4 text-sm leading-6 text-charcoal/60">Bismillah bantu mengurai persiapan besar menjadi langkah-langkah kecil yang bisa kalian sepakati bersama.</p>
                </div>
                <div class="mt-8 grid gap-4 sm:mt-12 sm:gap-5 md:grid-cols-3">
                    <article class="soft-card rounded-3xl p-6 sm:p-7">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#f5e8e4] text-lg text-[#a66e64]">↗</span>
                        <p class="mt-6 text-[10px] font-bold tracking-[.15em] text-charcoal/40">YANG SERING TERJADI</p>
                        <h3 class="mt-2 font-display text-xl">Budget terasa bocor</h3>
                        <p class="mt-3 text-sm leading-6 text-charcoal/60">Pengeluaran kecil menumpuk, lalu totalnya jauh dari rencana awal.</p>
                        <div class="mt-5 border-t border-charcoal/5 pt-4"><p class="text-[10px] font-bold tracking-wider text-sage">JADI LEBIH TERKENDALI</p><p class="mt-2 text-sm leading-6 text-charcoal/65">Catat tagihan, pembayaran, dan sisa anggaran di satu tracker.</p></div>
                    </article>
                    <article class="soft-card rounded-3xl p-6 sm:p-7">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#f3eedf] text-lg text-[#a38b50]">◷</span>
                        <p class="mt-6 text-[10px] font-bold tracking-[.15em] text-charcoal/40">YANG SERING TERJADI</p>
                        <h3 class="mt-2 font-display text-xl">Timeline mulai kacau</h3>
                        <p class="mt-3 text-sm leading-6 text-charcoal/60">Banyak hal penting terselip di chat dan baru diingat saat sudah mepet.</p>
                        <div class="mt-5 border-t border-charcoal/5 pt-4"><p class="text-[10px] font-bold tracking-wider text-sage">JADI LEBIH TERARAH</p><p class="mt-2 text-sm leading-6 text-charcoal/65">Lihat checklist berdasarkan waktu, lalu fokus pada langkah berikutnya.</p></div>
                    </article>
                    <article class="soft-card rounded-3xl p-6 sm:p-7">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#edf0e7] text-lg text-sage">♡</span>
                        <p class="mt-6 text-[10px] font-bold tracking-[.15em] text-charcoal/40">YANG SERING TERJADI</p>
                        <h3 class="mt-2 font-display text-xl">Beda prioritas, jadi debat</h3>
                        <p class="mt-3 text-sm leading-6 text-charcoal/60">Satu ingin menambah ini, yang lain sedang menjaga batas anggaran.</p>
                        <div class="mt-5 border-t border-charcoal/5 pt-4"><p class="text-[10px] font-bold tracking-wider text-sage">JADI LEBIH TERBUKA</p><p class="mt-2 text-sm leading-6 text-charcoal/65">Bandingkan skenario dan lihat konsekuensi pilihan dengan lebih jelas.</p></div>
                    </article>
                </div>
            </section>

            <section id="kalkulator" class="relative overflow-hidden bg-[#f8f5ef] py-14 sm:py-20 lg:py-24" aria-labelledby="kalkulator-title">
                <div class="pointer-events-none absolute -left-28 top-10 h-72 w-72 rounded-full bg-[radial-gradient(circle,rgba(154,169,124,0.16),transparent_68%)]" aria-hidden="true"></div>
                <div class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-[.92fr_1.08fr] lg:items-center lg:gap-14 lg:px-8">
                    <div class="relative">
                        <h2 id="kalkulator-title" class="max-w-lg font-display text-3xl leading-tight tracking-tight text-charcoal sm:text-4xl lg:text-[2.65rem]">Hitung budget nikah dari awal</h2>
                        <p class="mt-3 max-w-md text-sm leading-6 text-charcoal/60 sm:text-base">Geser budget dan jumlah tamunya, langsung kelihatan pembagiannya.</p>

                        <div class="mt-8 space-y-7">
                            <div>
                                <div class="flex items-end justify-between gap-4">
                                    <label for="landing-budget" class="text-sm font-medium text-charcoal/65">Budget</label>
                                    <output for="landing-budget" class="font-display text-xl font-semibold leading-none text-charcoal sm:text-2xl">{{ calculatorBudgetLabel }}</output>
                                </div>
                                <div class="mt-4 flex items-center gap-3">
                                    <button type="button" class="budget-stepper" :disabled="calculatorBudget <= budgetCalculatorMin" aria-label="Kurangi budget" @click="adjustCalculatorBudget(-budgetCalculatorStep)">−</button>
                                    <input
                                        id="landing-budget"
                                        v-model.number="calculatorBudget"
                                        class="budget-range"
                                        type="range"
                                        :min="budgetCalculatorMin"
                                        :max="budgetCalculatorMax"
                                        :step="budgetCalculatorStep"
                                        :style="rangeTrackStyle(calculatorBudgetProgress)"
                                    >
                                    <button type="button" class="budget-stepper" :disabled="calculatorBudget >= budgetCalculatorMax" aria-label="Tambah budget" @click="adjustCalculatorBudget(budgetCalculatorStep)">+</button>
                                </div>
                                <div class="mt-2 flex items-center justify-between px-[3.25rem] text-[11px] text-charcoal/45">
                                    <span>Rp0</span>
                                    <span>Rp2 miliar</span>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-end justify-between gap-4">
                                    <label for="landing-guests" class="text-sm font-medium text-charcoal/65">Jumlah tamu</label>
                                    <output for="landing-guests" class="font-display text-xl font-semibold leading-none text-charcoal sm:text-2xl">{{ calculatorGuestsLabel }}</output>
                                </div>
                                <div class="mt-4 flex items-center gap-3">
                                    <button type="button" class="budget-stepper" :disabled="calculatorGuests <= guestCalculatorMin" aria-label="Kurangi jumlah tamu" @click="adjustCalculatorGuests(-guestCalculatorStep)">−</button>
                                    <input
                                        id="landing-guests"
                                        v-model.number="calculatorGuests"
                                        class="budget-range"
                                        type="range"
                                        :min="guestCalculatorMin"
                                        :max="guestCalculatorMax"
                                        :step="guestCalculatorStep"
                                        :style="rangeTrackStyle(calculatorGuestProgress)"
                                    >
                                    <button type="button" class="budget-stepper" :disabled="calculatorGuests >= guestCalculatorMax" aria-label="Tambah jumlah tamu" @click="adjustCalculatorGuests(guestCalculatorStep)">+</button>
                                </div>
                                <div class="mt-2 flex items-center justify-between px-[3.25rem] text-[11px] text-charcoal/45">
                                    <span>0</span>
                                    <span>2.000</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 border-t border-charcoal/10 pt-7">
                            <h3 class="text-lg font-semibold text-charcoal">Mau yang lebih pas?</h3>
                            <p class="mt-2 max-w-md text-sm leading-6 text-charcoal/60">Estimasi di aplikasi ikut menghitung rincian acara dan acuan harga. Cek dulu hasilnya, baru pakai kalau cocok.</p>
                            <!-- <p class="mt-3 text-sm font-semibold text-charcoal">Ada di paket Pro dan Ultra.</p> -->
                            <a :href="urls.register" class="mt-5 inline-flex min-h-12 items-center justify-center rounded-2xl bg-[#446f33] px-7 text-sm font-bold text-white transition hover:bg-[#375b29]">Buat akun</a>
                        </div>
                    </div>

                    <div class="relative rounded-[2rem] border border-white/80 bg-white p-6 shadow-[0_32px_80px_-38px_rgba(45,45,45,.35)] sm:p-8 lg:p-10">
                        <p class="text-sm text-charcoal/60">Kira-kira dibagi begini</p>
                        <p class="mt-2 font-display text-4xl font-bold leading-none tracking-tight text-charcoal sm:text-5xl">{{ calculatorBudgetLabel }}</p>
                        <p class="mt-3 text-sm font-medium text-charcoal/75">{{ calculatorSummary }}</p>

                        <div class="mt-6 flex h-10 gap-1.5 overflow-hidden rounded-xl" aria-hidden="true">
                            <span
                                v-for="item in calculatorRows"
                                :key="item.key"
                                class="min-w-[6px] rounded-[9px]"
                                :style="{ flexGrow: item.percent, flexBasis: 0, backgroundColor: item.color }"
                            ></span>
                        </div>

                        <ul class="mt-7 divide-y divide-charcoal/10">
                            <li v-for="item in calculatorRows" :key="item.key" class="grid grid-cols-[auto_1fr_auto_2.5rem] items-center gap-3 py-3.5 text-sm">
                                <span class="h-2.5 w-4 rounded-[50%/60%_60%_40%_40%]" :style="{ backgroundColor: item.color }" aria-hidden="true"></span>
                                <span class="min-w-0 text-charcoal/70">{{ item.label }}</span>
                                <strong class="whitespace-nowrap text-right font-semibold tabular-nums text-charcoal">{{ item.amountLabel }}</strong>
                                <span class="text-right tabular-nums text-charcoal/55">{{ item.percent }}%</span>
                            </li>
                        </ul>

                        <p class="mt-6 text-xs leading-5 text-charcoal/55">
                            Ini perkiraan, bukan harga dari vendor.
                            <button type="button" class="ml-2 font-medium text-charcoal underline underline-offset-4 transition hover:text-sage" @click="resetBudgetCalculator">Balik ke contoh</button>
                        </p>
                    </div>
                </div>
            </section>

            <section v-if="showLandingAd" class="mx-auto max-w-5xl px-5 lg:px-8" aria-label="Iklan">
                <aside class="adsense-placement" data-adsense-container>
                    <p class="mb-1 text-center text-[9px] font-semibold uppercase tracking-[.24em] text-charcoal/30">Iklan</p>
                    <ins
                        class="adsbygoogle"
                        style="display:block;min-height:250px"
                        :data-ad-client="props.adSense.publisherId"
                        :data-ad-slot="props.adSense.landingSlotId"
                        data-ad-format="auto"
                        data-full-width-responsive="true"
                        data-adsense-slot
                    ></ins>
                </aside>
            </section>

            <section id="demo-app" class="mx-auto max-w-7xl px-5 py-14 sm:py-20 lg:px-8 lg:py-24">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-[10px] font-bold tracking-[.2em] text-sage">DEMO APLIKASI</p>
                        <h2 class="mt-4 max-w-xl font-display text-3xl leading-tight sm:text-4xl">Coba menu yang akan kalian pakai setiap hari.</h2>
                    </div>
                    <p class="max-w-sm text-sm leading-6 text-charcoal/60">
                        Pilih menu untuk melihat contoh tampilan tiap fitur. Ini pratinjau, bukan data asli.
                    </p>
                </div>

                <div class="mt-8 overflow-hidden rounded-[1.8rem] border border-charcoal/10 bg-white shadow-[0_26px_70px_rgba(49,58,39,.12)] sm:mt-10">
                    <div class="hidden items-center gap-3 border-b border-charcoal/5 bg-cream/70 px-4 py-3 sm:flex sm:px-6">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#dba69b]"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#e7c77f]"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#a7ba9b]"></span>
                        </div>
                        <span class="mx-auto hidden text-[9px] font-semibold tracking-[.16em] text-charcoal/35 sm:block">BISMILLAH WEDDING PLANNER</span>
                        <span class="ml-auto rounded-full bg-white px-3 py-1 text-[9px] font-semibold text-charcoal/45 sm:ml-0">DEMO</span>
                    </div>

                    <div class="flex items-center justify-between border-b border-charcoal/5 px-4 py-3 sm:hidden">
                        <div class="flex items-center gap-2">
                            <span class="font-display text-base font-semibold tracking-tight text-sage">bn</span>
                            <span class="text-[11px] font-semibold text-charcoal/70">{{ activeFeature.label }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="grid h-7 w-7 place-items-center rounded-lg border border-charcoal/10 bg-white text-[11px] text-[#c99c91]" aria-hidden="true">◔</span>
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-[#eee6dc] text-[10px] font-bold text-charcoal/60" aria-hidden="true">D</span>
                        </div>
                    </div>

                    <div class="grid lg:grid-cols-[250px_1fr]">
                        <aside class="hidden border-b border-charcoal/5 bg-[#fbfaf7] p-3 lg:block lg:border-b-0 lg:border-r lg:p-4">
                            <div class="mb-3 hidden items-center gap-3 rounded-2xl bg-white px-3 py-3 shadow-sm lg:flex">
                                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sage/10 text-[10px] font-bold text-sage">N&amp;P</span>
                                <span class="min-w-0 leading-tight">
                                    <strong class="block truncate text-[11px] text-charcoal">Nina &amp; Ponar</strong>
                                    <small class="text-[9px] text-charcoal/45">12 Sep 2027</small>
                                </span>
                            </div>
                            <div role="tablist" aria-label="Menu demo fitur aplikasi" class="flex gap-1.5 overflow-x-auto pb-1 lg:grid lg:gap-1 lg:overflow-visible lg:pb-0">
                                <template v-for="group in demoGroups" :key="group.name">
                                    <p class="hidden px-3 pb-1 pt-3 text-[8px] font-bold tracking-[.16em] text-charcoal/35 lg:block">{{ group.name }}</p>
                                    <button
                                        v-for="feature in group.items"
                                        :id="`demo-tab-${feature.key}`"
                                        :key="feature.key"
                                        class="flex min-w-[7.5rem] items-center gap-2 rounded-xl px-3 py-2.5 text-left text-[11px] font-semibold transition lg:min-w-0"
                                        :class="activeDemo === feature.key ? 'bg-sage text-white shadow-lg shadow-sage/20' : 'text-charcoal/60 hover:bg-white hover:text-sage'"
                                        type="button"
                                        role="tab"
                                        :aria-selected="activeDemo === feature.key"
                                        :aria-controls="`demo-panel-${feature.key}`"
                                        @click="activeDemo = feature.key"
                                    >
                                        <span class="text-sm" aria-hidden="true">{{ feature.icon }}</span>
                                        <span class="whitespace-nowrap lg:whitespace-normal">{{ feature.label }}</span>
                                    </button>
                                </template>
                            </div>
                        </aside>

                        <div class="p-4 sm:p-6 lg:p-8">
                            <div
                                :id="`demo-panel-${activeFeature.key}`"
                                :key="activeFeature.key"
                                class="demo-panel"
                                role="tabpanel"
                                :aria-labelledby="`demo-tab-${activeFeature.key}`"
                                tabindex="0"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[9px] font-bold tracking-[.2em] text-sage">{{ activeFeature.eyebrow }}</p>
                                        <h3 class="mt-2 font-display text-[26px] leading-tight text-charcoal sm:text-2xl">{{ activeFeature.headline }}</h3>
                                    </div>
                                    <span class="hidden rounded-full bg-sage/10 px-3 py-1.5 text-[9px] font-bold text-sage sm:inline-block">{{ activeFeature.key === 'timeline' ? `${demoTimelineCheckedCount} dari ${demoTimelineRows.length} selesai` : activeFeature.panelChip }}</span>
                                </div>
                                <p class="mt-3 max-w-xl text-xs leading-5 text-charcoal/60 sm:text-sm sm:leading-6">{{ activeFeature.description }}</p>
                                <div class="mt-3 hidden flex-wrap gap-2 sm:flex">
                                    <span v-for="highlight in activeFeature.highlights" :key="highlight" class="rounded-full bg-cream px-3 py-1.5 text-[10px] font-semibold text-charcoal/60">
                                        <span class="mr-1 text-sage">✓</span>{{ highlight }}
                                    </span>
                                </div>
                                <p v-if="activeFeature.key === 'timeline'" class="mt-3 inline-flex items-center gap-2 rounded-full border border-sage/20 bg-sage/5 px-3 py-1.5 text-[10px] font-semibold text-sage" role="status">
                                    <span aria-hidden="true">☑</span> Klik baris tugas untuk mencentang atau membatalkan.
                                </p>

                                <div class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                    <div v-for="(stat, statIndex) in activeFeature.stats" :key="stat.label" class="rounded-2xl border border-charcoal/5 bg-white px-3.5 py-3 shadow-sm sm:border-0 sm:bg-cream sm:shadow-none">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-[9px] font-semibold leading-tight text-charcoal/50 sm:text-[8px] sm:font-bold sm:uppercase sm:tracking-[.14em] sm:text-charcoal/40">{{ stat.label }}</p>
                                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-lg bg-sage/10 text-[10px] text-sage sm:hidden" aria-hidden="true">{{ demoStatIcon(statIndex) }}</span>
                                        </div>
                                        <strong class="mt-2 block font-display text-lg leading-tight text-charcoal sm:mt-1.5">{{ stat.value }}</strong>
                                        <span class="mt-0.5 block text-[9px] text-charcoal/45">{{ stat.hint }}</span>
                                    </div>
                                </div>

                                <div class="mt-5 rounded-2xl border border-charcoal/5 p-3 sm:p-4">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-1 pb-2">
                                        <div>
                                            <p class="text-[11px] font-bold text-charcoal">{{ activeFeature.panelTitle }}</p>
                                            <p class="mt-0.5 text-[9px] text-charcoal/45">{{ activeFeature.panelSubtitle }}</p>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <button
                                            v-for="row in activeFeature.rows"
                                            :key="row.title"
                                            class="flex w-full items-start rounded-xl bg-[#fdfcfa] px-3 py-2.5 text-left transition"
                                            :class="isDemoRowCheckable(row) ? 'cursor-pointer hover:bg-white hover:shadow-sm' : 'cursor-default'"
                                            type="button"
                                            :aria-pressed="isDemoRowCheckable(row) ? isDemoRowChecked(row) : undefined"
                                            :title="isDemoRowCheckable(row) ? 'Klik untuk mencentang atau membatalkan' : undefined"
                                            @click="toggleDemoRow(row)"
                                        >
                                            <div class="flex w-full items-center gap-2.5">
                                                <span
                                                    v-if="demoRowState(row)"
                                                    class="grid h-5 w-5 shrink-0 place-items-center rounded-full text-[9px] transition"
                                                    :class="demoStateClass(demoRowState(row))"
                                                    aria-hidden="true"
                                                >{{ demoRowState(row) === 'done' ? '✓' : demoRowState(row) === 'active' ? '•' : '' }}</span>
                                                <span v-else class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-charcoal/5 text-[9px] text-charcoal/30" aria-hidden="true">•</span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                                        <strong class="text-[11px] font-semibold text-charcoal" :class="{ 'text-charcoal/45 line-through': demoRowState(row) === 'done' }">{{ row.title }}</strong>
                                                        <span class="text-[9px] font-semibold" :class="demoRowState(row) ? demoValueClass(demoRowState(row)) : 'text-charcoal/55'">{{ demoRowValue(row) }}</span>
                                                    </div>
                                                    <p class="mt-0.5 text-[9px] text-charcoal/45">{{ row.meta }}</p>
                                                    <div v-if="row.progress !== undefined" class="mt-2 h-1.5 overflow-hidden rounded-full bg-charcoal/5">
                                                        <div class="h-full rounded-full" :class="demoBarClass(row.tone)" :style="{ width: `${row.progress}%` }"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-[10px] leading-5 text-charcoal/45">Tampilan contoh. Data asli tersimpan aman di akun kalian.</p>
                                    <a :href="urls.register" class="inline-flex min-h-10 items-center justify-center rounded-full bg-sage px-4 text-[11px] font-semibold text-white transition hover:bg-[#74834a]">
                                        Coba di akun kalian <span class="ml-1.5" aria-hidden="true">→</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <nav class="flex items-stretch justify-around border-t border-charcoal/5 bg-white px-1.5 pb-[max(6px,env(safe-area-inset-bottom))] pt-1.5 sm:hidden" aria-label="Navigasi demo aplikasi">
                        <button type="button" class="flex flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1 text-[9px] font-semibold transition" :class="activeDemo === 'dashboard' ? 'text-[#a77d3f]' : 'text-charcoal/50'" @click="selectDemo('dashboard')">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-6h6v6"></path></svg>
                            Beranda
                        </button>
                        <button type="button" class="flex flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1 text-[9px] font-semibold transition" :class="activeDemo === 'timeline' ? 'text-[#a77d3f]' : 'text-charcoal/50'" @click="selectDemo('timeline')">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                            Timeline
                        </button>
                        <button type="button" class="flex flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1 text-[9px] font-semibold transition" :class="activeDemo === 'budget' ? 'text-[#a77d3f]' : 'text-charcoal/50'" @click="selectDemo('budget')">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"></rect><path d="M8 9h8M8 13h8M8 17h8"></path></svg>
                            Anggaran
                        </button>
                        <details class="relative flex flex-1 flex-col items-center">
                            <summary class="flex w-full cursor-pointer list-none flex-col items-center gap-1 rounded-xl px-1 py-1 text-[9px] font-semibold [&::-webkit-details-marker]:hidden" :class="demoMoreActive ? 'text-[#a77d3f]' : 'text-charcoal/50'">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="5" cy="12" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="19" cy="12" r="1.5"></circle></svg>
                                Lainnya
                            </summary>
                            <div class="absolute bottom-full right-0 mb-2 w-48 overflow-hidden rounded-2xl border border-charcoal/10 bg-white p-1 shadow-xl">
                                <button v-for="feature in demoMoreFeatures" :key="feature.key" type="button" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-[11px] font-semibold transition" :class="activeDemo === feature.key ? 'bg-sage text-white' : 'text-charcoal/65 hover:bg-cream'" @click="selectDemo(feature.key, $event)">
                                    <span aria-hidden="true">{{ feature.icon }}</span>{{ feature.label }}
                                </button>
                            </div>
                        </details>
                    </nav>
                </div>
            </section>

            <section class="mx-auto max-w-7xl px-5 py-14 sm:py-20 lg:px-8 lg:py-24">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-[10px] font-bold tracking-[.2em] text-sage">INSPIRASI &amp; SUASANA</p>
                        <h2 class="mt-4 max-w-xl font-display text-3xl leading-tight sm:text-4xl">Bayangkan hari itu, lalu susun langkahnya.</h2>
                    </div>
                    <p class="max-w-sm text-sm leading-6 text-charcoal/60">Dari pengajian keluarga, akad yang tenang, sampai resepsi yang hangat — setiap detail punya tempatnya di rencana kalian.</p>
                </div>
                <div class="mt-8 grid gap-4 sm:mt-10 md:grid-cols-2 lg:grid-cols-3 lg:grid-rows-[220px_220px]">
                    <figure class="group relative h-[360px] overflow-hidden rounded-[1.7rem] sm:h-[520px] lg:h-auto lg:row-span-2">
                        <img
                            :src="'/images/landing/gallery-akad.jpg'"
                            alt="Pengantin pria berbaju adat dan pengantin wanita berkebaya serta hijab di hari akad nikah"
                            class="absolute inset-0 h-full w-full object-cover object-[center_28%] transition duration-700 group-hover:scale-105"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#1f2c24]/85 via-[#1f2c24]/30 to-transparent p-6 pt-20 text-white">
                            <p class="text-[9px] font-bold tracking-[.2em] text-white/70">AKAD NIKAH</p>
                            <p class="mt-2 font-display text-xl leading-snug">Kebaya, baju adat, dan ijab kabul yang khidmat.</p>
                        </figcaption>
                    </figure>
                    <figure class="group relative h-60 overflow-hidden rounded-[1.7rem] md:col-span-2 sm:h-64 lg:h-auto lg:col-span-2">
                        <img
                            :src="'/images/landing/gallery-seserahan.jpg'"
                            alt="Prosesi seserahan di pelaminan adat dengan dekorasi bunga"
                            class="absolute inset-0 h-full w-full object-cover object-[center_62%] transition duration-700 group-hover:scale-105"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#1f2c24]/80 via-[#1f2c24]/20 to-transparent p-5 pt-16 text-white">
                            <p class="text-[9px] font-bold tracking-[.2em] text-white/70">SESERAHAN &amp; PELAMINAN</p>
                            <p class="mt-1.5 font-display text-lg leading-snug">Batik, bunga, dan hantaran penuh makna.</p>
                        </figcaption>
                    </figure>
                    <figure class="group relative h-60 overflow-hidden rounded-[1.7rem] md:col-span-2 sm:h-64 lg:h-auto lg:col-span-2">
                        <img
                            :src="'/images/landing/gallery-momen.jpg'"
                            alt="Pasangan pengantin Indonesia tersenyum bahagia di hari resepsi"
                            class="absolute inset-0 h-full w-full object-cover object-[center_35%] transition duration-700 group-hover:scale-105"
                            loading="lazy"
                            decoding="async"
                        >
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#1f2c24]/80 via-[#1f2c24]/20 to-transparent p-5 pt-16 text-white">
                            <p class="text-[9px] font-bold tracking-[.2em] text-white/70">MOMEN &amp; DOKUMENTASI</p>
                            <p class="mt-1.5 font-display text-lg leading-snug">Senyum lebar, tawa keluarga, kenangan yang tersimpan rapi.</p>
                        </figcaption>
                    </figure>
                </div>
            </section>

            <section class="relative overflow-hidden bg-[#f7f4ed] py-16 lg:py-20" aria-labelledby="seserahan-title">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-[10px] font-bold tracking-[.2em] text-sage">IDE SESERAHAN</p>
                            <h2 id="seserahan-title" class="mt-4 max-w-xl font-display text-3xl leading-tight sm:text-4xl">Sepuluh kotak, penuh doa dan perhatian.</h2>
                        </div>
                        <p class="max-w-sm text-sm leading-6 text-charcoal/60">Sepuluh tema kotak seserahan khas Indonesia—tinggal pilih, sesuaikan isinya, lalu susun anggarannya.</p>
                    </div>
                </div>

                <div class="seserahan-marquee mt-8 sm:mt-10" role="region" aria-label="Daftar ide isi kotak seserahan">
                    <div class="seserahan-track">
                        <article
                            v-for="(item, index) in seserahanLoop"
                            :key="`${item.image}-${index}`"
                            class="w-44 shrink-0 rounded-[1.4rem] border border-charcoal/5 bg-white p-4 shadow-sm sm:w-52"
                            :aria-hidden="index >= seserahanItems.length ? 'true' : undefined"
                        >
                            <div class="aspect-square w-full overflow-hidden rounded-2xl bg-[#f7f4ed]">
                                <img
                                    :src="`/images/seserahan/${item.image}.jpg`"
                                    :alt="`Kotak seserahan tema ${item.name}`"
                                    class="h-full w-full object-cover"
                                    width="240"
                                    height="240"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </div>
                            <div class="mt-3">
                                <p class="text-[9px] font-bold uppercase tracking-[.14em] text-sage">{{ item.category }}</p>
                                <h3 class="mt-1 text-sm font-semibold leading-tight text-charcoal">{{ item.name }}</h3>
                                <p class="mt-1 line-clamp-2 min-h-[2.5rem] text-xs leading-5 text-charcoal/55">{{ item.contents }}</p>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="mx-auto mt-8 flex max-w-7xl flex-col gap-2 px-5 text-xs text-charcoal/50 sm:flex-row sm:items-center sm:justify-between lg:px-8">
                    <p>Geser atau tahan kursor untuk membaca. Setiap tema bisa disesuaikan dengan adat dan kemampuan kalian.</p>
                    <a :href="urls.register" class="font-semibold text-sage underline-offset-4 hover:underline">Susun seserahan kalian →</a>
                </div>
            </section>

            <section v-if="hasSocialProof" class="mx-auto max-w-7xl px-5 py-14 sm:py-20 lg:px-8 lg:py-24" aria-label="Bukti sosial">
                <div class="rounded-[2rem] border border-charcoal/5 bg-white/70 px-5 py-8 sm:px-10 sm:py-10">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div>
                            <p v-if="isLaunching" class="text-[10px] font-bold tracking-[.2em] text-sage">BARU SAJA DILUNCURKAN</p>
                            <p v-else class="text-[10px] font-bold tracking-[.2em] text-sage">SUDAH DIPERGUNAKAN</p>
                            <h2 v-if="isLaunching" class="mt-4 max-w-xl font-display text-[1.7rem] leading-tight sm:text-4xl">Baru diluncurkan untuk pasangan Indonesia — jadilah yang pertama merencanakan dengan tenang.</h2>
                            <h2 v-else class="mt-4 max-w-xl font-display text-[1.7rem] leading-tight sm:text-4xl">Dipercaya pasangan yang sedang mempersiapkan hari bahagianya.</h2>
                        </div>
                        <p v-if="isLaunching" class="max-w-sm text-sm leading-6 text-charcoal/60">Baru saja diluncurkan: ratusan kota pilihan venue dan kategori vendor sudah tersedia sejak hari pertama.</p>
                        <p v-else class="max-w-sm text-sm leading-6 text-charcoal/60">Angka di bawah diambil langsung dari aplikasi — pasangan terdaftar dan vendor yang sudah masuk katalog.</p>
                    </div>
                    <div v-if="isLaunching" class="mt-7 grid grid-cols-2 gap-3 sm:gap-4">
                        <div v-for="stat in launchStats" :key="stat.label" class="rounded-3xl bg-cream px-4 py-5 text-center sm:px-6 sm:py-6">
                            <strong class="font-display text-3xl text-charcoal sm:text-4xl">{{ stat.value }}</strong>
                            <p class="mt-2 text-[13px] font-semibold text-charcoal sm:text-sm">{{ stat.label }}</p>
                            <p class="mt-1 text-xs leading-5 text-charcoal/55">{{ stat.hint }}</p>
                        </div>
                    </div>
                    <div v-else class="mt-8 grid gap-4 sm:grid-cols-3">
                        <div v-for="stat in socialProofStats" :key="stat.label" class="rounded-3xl bg-cream px-6 py-6 text-center">
                            <strong class="font-display text-4xl text-charcoal">{{ stat.value.toLocaleString('id-ID') }}</strong>
                            <p class="mt-2 text-sm font-semibold text-charcoal">{{ stat.label }}</p>
                            <p class="mt-1 text-xs leading-5 text-charcoal/55">{{ stat.hint }}</p>
                        </div>
                    </div>
                    <div v-if="isLaunching && !socialProof.featuredVendors.length && socialProof.vendorCategories?.length" class="mt-8">
                        <p class="text-[10px] font-bold tracking-[.2em] text-charcoal/45">KATEGORI VENDOR YANG BISA DICARI</p>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            <span v-for="category in socialProof.vendorCategories" :key="category" class="inline-flex items-center gap-2 rounded-full border border-charcoal/10 bg-white px-4 py-2 text-xs font-semibold text-charcoal">
                                <span class="text-sage">✿</span>{{ category }}
                            </span>
                        </div>
                    </div>
                    <div v-if="socialProof.featuredVendors.length" class="mt-8">
                        <p class="text-[10px] font-bold tracking-[.2em] text-charcoal/45">SEBAGIAN VENDOR DI KATALOG KAMI</p>
                        <div class="mt-4 flex flex-wrap gap-2.5">
                            <span v-for="vendor in socialProof.featuredVendors" :key="vendor.name" class="inline-flex items-center gap-2 rounded-full border border-charcoal/10 bg-white px-4 py-2 text-xs font-semibold text-charcoal">
                                <span class="text-sage">✿</span>{{ vendor.name }}
                                <span v-if="vendor.category || vendor.city" class="font-normal text-charcoal/50">{{ [vendor.category, vendor.city].filter(Boolean).join(' · ') }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <section id="fitur" class="bg-[#f0f1e9] py-14 sm:py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div><p class="text-[10px] font-bold tracking-[.2em] text-sage">SATU TEMPAT, LEBIH BANYAK KETENANGAN</p><h2 class="mt-4 max-w-xl font-display text-3xl leading-tight sm:text-4xl">Semua detail penting, tersusun dengan rapi.</h2></div>
                        <p class="max-w-sm text-sm leading-6 text-charcoal/60">Mulai dari gambaran besar sampai detail kecil di hari-H—kalian tetap tahu apa yang perlu dilakukan.</p>
                    </div>
                    <div class="mt-8 grid gap-4 sm:mt-10 lg:grid-cols-3 lg:grid-rows-[250px_230px]">
                        <article class="relative overflow-hidden rounded-[1.7rem] bg-white p-6 sm:p-8 lg:col-span-2">
                            <div class="relative z-10 max-w-sm"><span class="rounded-full bg-sage/10 px-3 py-1.5 text-[9px] font-bold tracking-wider text-sage">01 · ANGGARAN</span><h3 class="mt-5 font-display text-2xl">Pilih skenario yang terasa realistis.</h3><p class="mt-3 text-sm leading-6 text-charcoal/60">Bandingkan alokasi dari Rp10 juta, Rp20 juta, hingga rencana yang lebih besar—lalu sesuaikan dengan prioritas kalian.</p></div>
                            <div class="absolute bottom-5 right-5 hidden w-[43%] rounded-2xl border border-charcoal/5 bg-cream p-4 sm:block">
                                <div class="flex items-center justify-between"><span class="text-[9px] text-charcoal/45">Skenario terpilih</span><span class="text-[8px] font-bold text-sage">● AKTIF</span></div>
                                <strong class="mt-1 block font-display text-xl">Rp30.000.000</strong>
                                <div class="mt-4 space-y-2.5">
                                    <div class="flex items-center justify-between text-[8px]"><span>Katering</span><b>Rp7,5 jt</b></div><div class="h-1 rounded-full bg-white"><div class="h-full w-3/4 rounded-full bg-sage"></div></div>
                                    <div class="flex items-center justify-between text-[8px]"><span>Gedung &amp; pelaminan</span><b>Rp6,3 jt</b></div><div class="h-1 rounded-full bg-white"><div class="h-full w-1/2 rounded-full bg-[#c5b88e]"></div></div>
                                </div>
                            </div>
                        </article>
                        <article class="rounded-[1.7rem] bg-[#2f4035] p-6 text-white sm:p-8">
                            <span class="rounded-full bg-white/10 px-3 py-1.5 text-[9px] font-bold tracking-wider text-[#d9e3cb]">02 · TIMELINE</span>
                            <h3 class="mt-5 font-display text-2xl">Tahu langkah berikutnya.</h3>
                            <p class="mt-2 text-sm leading-6 text-white/65">Dari siraman dan seserahan sampai hari-H — checklist membantumu bergerak satu per satu.</p>
                            <div class="mt-5 space-y-2 rounded-2xl bg-white/10 p-3 text-[10px]">
                                <div class="flex gap-2.5"><span class="text-[#c6d6aa]">✓</span><span class="text-white/55 line-through">Tentukan tanggal acara</span></div>
                                <div class="flex gap-2.5"><span class="text-[#c6d6aa]">✓</span><span class="text-white/55 line-through">Pilih kota venue</span></div>
                                <div class="flex gap-2.5"><span class="text-[#e7c77f]">○</span><strong>Bandingkan vendor katering</strong></div>
                            </div>
                        </article>
                        <article class="rounded-[1.7rem] bg-[#e8dfd1] p-6 sm:p-8">
                            <span class="rounded-full bg-white/60 px-3 py-1.5 text-[9px] font-bold tracking-wider text-[#8a7156]">03 · VENDOR LOKAL</span>
                            <h3 class="mt-5 font-display text-2xl">Mulai dari kota venue kalian.</h3>
                            <p class="mt-3 text-sm leading-6 text-charcoal/60">MUA, dekorasi pelaminan, katering, fotografer, MC, sampai sound system — jelajahi berdasarkan kota venue, lalu simpan yang paling cocok.</p>
                            <div class="mt-5 flex flex-wrap gap-2"><span class="rounded-full bg-white/75 px-3 py-2 text-[10px] font-semibold">📍 Kota venue</span><span class="rounded-full bg-white/75 px-3 py-2 text-[10px] font-semibold">✿ Dekorasi pelaminan</span><span class="rounded-full bg-white/75 px-3 py-2 text-[10px] font-semibold">Pilihan tetap fleksibel</span></div>
                        </article>
                        <article class="relative flex min-h-56 items-end overflow-hidden rounded-[1.7rem] bg-[#d8d8c9] p-6 sm:p-8 lg:col-span-2">
                            <img
                                :src="'/images/landing/gallery-table.jpg'"
                                alt="Meja resepsi pernikahan dengan dekorasi bunga dan pencahayaan hangat"
                                class="absolute inset-0 h-full w-full object-cover"
                                loading="lazy"
                                decoding="async"
                            >
                            <div class="absolute inset-0 bg-gradient-to-r from-[#26372d]/80 via-[#26372d]/35 to-transparent"></div>
                            <div class="relative max-w-md text-white"><p class="text-[9px] font-bold tracking-[.2em] text-white/70">BUKAN SEKADAR CHECKLIST</p><h3 class="mt-3 font-display text-2xl sm:text-3xl">Ini tentang perjalanan kalian.</h3><p class="mt-2 text-sm leading-6 text-white/80">Ruang untuk membuat keputusan dengan lebih tenang, dan menikmati prosesnya bersama.</p></div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="paket" class="mx-auto max-w-7xl px-5 py-14 sm:py-20 lg:px-8 lg:py-28">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-[10px] font-bold tracking-[.2em] text-sage">{{ promotionActive ? 'SPECIAL LAUNCHING' : 'INFORMASI PAKET' }}</p>
                    <h2 class="mt-4 font-display text-3xl sm:text-4xl">
                        {{ promotionActive ? 'Semua paket gratis untuk sekarang.' : 'Periode gratis telah berakhir.' }}
                    </h2>
                    <p class="mt-4 text-sm leading-6 text-charcoal/60">
                        {{ promotionActive
                            ? 'Rayakan special launching bersama kami—nikmati semua paket tanpa biaya dan mulai rencanakan hari istimewa kalian.'
                            : 'Program gratis special launching telah berakhir. Berikut harga normal setiap paket.' }}
                    </p>
                    <div v-if="promotionCountdown" class="mx-auto mt-7 max-w-md rounded-2xl border border-sage/15 bg-white p-5 shadow-sm" role="timer" aria-live="off">
                        <p class="text-xs font-semibold text-charcoal/60">Promo berakhir {{ promotionEndsAtLabel }} ({{ promotionTimezone }})</p>
                        <div class="mt-4 grid grid-cols-4 gap-3">
                            <div v-for="unit in [
                                { label: 'Hari', value: promotionCountdown.days },
                                { label: 'Jam', value: promotionCountdown.hours },
                                { label: 'Menit', value: promotionCountdown.minutes },
                                { label: 'Detik', value: promotionCountdown.seconds },
                            ]" :key="unit.label" class="rounded-xl bg-cream px-2 py-3">
                                <strong class="block font-display text-2xl text-sage">{{ String(unit.value).padStart(2, '0') }}</strong>
                                <span class="mt-1 block text-[10px] text-charcoal/55">{{ unit.label }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-12 grid items-stretch gap-5 lg:grid-cols-3">
                    <article class="soft-card flex flex-col rounded-3xl p-7">
                        <p class="text-xs font-bold tracking-widest text-sage">MULAI DULU</p><h3 class="mt-3 font-display text-2xl">{{ promotionActive ? 'Gratis' : 'Paket awal' }}</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Untuk pasangan dengan rencana di bawah Rp50 juta yang ingin mulai lebih terarah.</p>
                        <div class="my-6 border-y border-charcoal/5 py-5">
                            <strong class="font-display text-3xl">Rp0</strong><span class="text-sm text-charcoal/50"> / selamanya</span>
                            <span v-if="promotionActive" class="mt-1 block text-xs text-charcoal/50">Paket dasar gratis, termasuk selama special launching.</span>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Timeline dasar</li><li>✓ Satu skenario anggaran</li><li>✓ Catat vendor dan checklist</li></ul>
                        <a :href="urls.register" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">{{ accountCtaLabel }}</a>
                    </article>
                    <article class="relative flex flex-col rounded-3xl border-2 border-sage bg-white p-7 shadow-2xl shadow-sage/10">
                        <span class="absolute -top-3 left-7 rounded-full bg-sage px-4 py-1.5 text-[9px] font-bold tracking-wider text-white">PALING POPULER</span>
                        <p class="mt-3 text-xs font-bold tracking-widest text-sage">UNTUK RENCANA LEBIH BESAR</p><h3 class="mt-3 font-display text-2xl">Bismillah Premium</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Untuk kebutuhan kompleks dan anggaran di atas Rp50 juta.</p>
                        <div class="my-6 border-y border-charcoal/5 py-5">
                            <template v-if="promotionActive">
                                <span class="text-sm font-medium text-charcoal/40 line-through">Rp49.000/bln</span>
                                <div class="mt-1"><strong class="font-display text-4xl text-sage">Rp0</strong><span class="text-sm text-charcoal/50"> /bulan</span></div>
                                <span class="mt-2 inline-block rounded-full bg-sage/10 px-3 py-1 text-[10px] font-bold tracking-wider text-sage">HEMAT Rp49.000/BLN SELAMA LAUNCHING</span>
                            </template>
                            <template v-else><strong class="font-display text-3xl">Rp49.000</strong><span class="text-sm text-charcoal/50"> /bulan</span></template>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Skenario anggaran tanpa batas</li><li>✓ Ekspor PDF siap dibagikan</li><li>✓ Prioritas rekomendasi vendor lokal</li></ul>
                        <a :href="urls.register" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-5 text-sm font-semibold text-white transition hover:bg-[#74834a]">{{ accountCtaLabel }}</a>
                    </article>
                    <article class="soft-card flex flex-col rounded-3xl p-7">
                        <p class="text-xs font-bold tracking-widest text-sage">UNTUK PROFESIONAL</p><h3 class="mt-3 font-display text-2xl">Wedding Organizer</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Lisensi B2B untuk WO yang ingin mengelola rencana klien dengan lebih terstruktur.</p>
                        <div class="my-6 border-y border-charcoal/5 py-5">
                            <template v-if="promotionActive">
                                <span class="text-sm font-medium text-charcoal/40 line-through">Rp299.000/bln</span>
                                <div class="mt-1"><strong class="font-display text-4xl text-sage">Rp0</strong><span class="text-sm text-charcoal/50"> /bulan</span></div>
                                <span class="mt-2 inline-block rounded-full bg-sage/10 px-3 py-1 text-[10px] font-bold tracking-wider text-sage">HEMAT Rp299.000/BLN SELAMA LAUNCHING</span>
                            </template>
                            <template v-else><strong class="font-display text-3xl">Rp299.000</strong><span class="text-sm text-charcoal/50"> /bulan</span></template>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Alur kerja yang rapi</li><li>✓ Rundown siap dibagikan</li><li>✓ Diskusikan kebutuhan tim</li></ul>
                        <a href="#wo-contact" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">Ajukan demo</a>
                    </article>
                </div>
            </section>

            <section id="wo-contact" class="bg-cream px-5 py-14 sm:py-20 lg:px-8 lg:py-24">
                <div class="mx-auto grid max-w-6xl gap-10 lg:grid-cols-[.8fr_1.2fr] lg:items-start">
                    <div>
                        <p class="text-[10px] font-bold tracking-[.2em] text-sage">KOLABORASI WEDDING ORGANIZER</p>
                        <h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Alur yang terasa personal.</h2>
                        <p class="mt-4 text-sm leading-6 text-charcoal/60">Ceritakan sedikit tentang WO-mu. Tim kami akan menghubungi untuk membahas kebutuhan dan demo lisensi.</p>
                        <div v-if="organizerContact.ready" class="mt-6 space-y-3 text-sm text-charcoal/65">
                            <p>
                                Atau email kami di
                                <a class="font-semibold text-sage underline-offset-4 hover:underline" :href="`mailto:${organizerContact.email}`">{{ organizerContact.email }}</a>
                            </p>
                            <a
                                v-if="organizerContact.whatsappUrl"
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-sage/30 px-5 font-semibold text-sage transition hover:bg-white"
                                :href="organizerContact.whatsappUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                            >Hubungi via WhatsApp</a>
                        </div>
                    </div>

                    <form
                        v-if="organizerContact.ready && recaptcha.enabled"
                        class="grid gap-4 rounded-3xl bg-white p-6 shadow-sm sm:grid-cols-2 sm:p-8"
                        @submit.prevent="submitOrganizerInquiry"
                    >
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70">
                            Nama lengkap
                            <input v-model="organizerInquiryForm.name" class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm outline-none focus:border-sage" autocomplete="name" maxlength="120" required>
                            <small v-if="organizerInquiryForm.errors.name" class="text-rose-700">{{ organizerInquiryForm.errors.name }}</small>
                        </label>
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70">
                            Nama WO / brand
                            <input v-model="organizerInquiryForm.brand_name" class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm outline-none focus:border-sage" autocomplete="organization" maxlength="160" required>
                            <small v-if="organizerInquiryForm.errors.brand_name" class="text-rose-700">{{ organizerInquiryForm.errors.brand_name }}</small>
                        </label>
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70">
                            Email
                            <input v-model="organizerInquiryForm.email" class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm outline-none focus:border-sage" type="email" autocomplete="email" maxlength="254" required>
                            <small v-if="organizerInquiryForm.errors.email" class="text-rose-700">{{ organizerInquiryForm.errors.email }}</small>
                        </label>
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70">
                            Nomor WhatsApp
                            <input v-model="organizerInquiryForm.whatsapp" class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm outline-none focus:border-sage" type="tel" autocomplete="tel" maxlength="32" placeholder="08xx atau +62..." required>
                            <small v-if="organizerInquiryForm.errors.whatsapp" class="text-rose-700">{{ organizerInquiryForm.errors.whatsapp }}</small>
                        </label>
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">
                            Berapa klien yang ditangani per bulan? <span class="font-normal text-charcoal/45">(opsional)</span>
                            <input v-model="organizerInquiryForm.clients_per_month" class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm outline-none focus:border-sage sm:max-w-xs" type="number" min="0" max="100000" inputmode="numeric">
                            <small v-if="organizerInquiryForm.errors.clients_per_month" class="text-rose-700">{{ organizerInquiryForm.errors.clients_per_month }}</small>
                        </label>
                        <label class="flex items-start gap-3 text-xs leading-5 text-charcoal/65 sm:col-span-2">
                            <input v-model="organizerInquiryForm.consent" class="mt-1" type="checkbox" required>
                            <span>Saya setuju data ini digunakan Bismillah Nikah untuk menindaklanjuti permintaan demo Wedding Organizer sesuai persetujuan penggunaan data (UU PDP).</span>
                        </label>
                        <small v-if="organizerInquiryForm.errors.consent" class="text-rose-700 sm:col-span-2">{{ organizerInquiryForm.errors.consent }}</small>
                        <div class="sm:col-span-2">
                            <div ref="captchaContainer"></div>
                            <small v-if="organizerInquiryForm.errors.captcha_token" class="mt-2 block text-rose-700">{{ organizerInquiryForm.errors.captcha_token }}</small>
                            <small v-if="captchaLoadError" class="mt-2 block text-rose-700" role="alert">{{ captchaLoadError }}</small>
                        </div>
                        <p class="text-[11px] leading-5 text-charcoal/50 sm:col-span-2">
                            Data hanya digunakan untuk membalas permintaan ini. Untuk pertanyaan atau permintaan penghapusan data, hubungi kami melalui
                            <a class="font-semibold text-sage underline-offset-4 hover:underline" :href="`mailto:${organizerContact.email}`">email</a>
                            <template v-if="organizerContact.whatsappUrl">atau <a class="font-semibold text-sage underline-offset-4 hover:underline" :href="organizerContact.whatsappUrl" target="_blank" rel="noopener noreferrer">WhatsApp</a></template>.
                        </p>
                        <button class="min-h-12 rounded-full bg-sage px-6 text-sm font-semibold text-white transition hover:bg-[#74834a] disabled:cursor-wait disabled:opacity-60 sm:col-span-2" type="submit" :disabled="organizerInquiryForm.processing || !organizerInquiryForm.captcha_token">
                            {{ organizerInquiryForm.processing ? 'Mengirim...' : 'Kirim permintaan demo' }}
                        </button>
                    </form>

                    <div v-else class="rounded-3xl border border-sage/15 bg-white p-6 text-sm leading-6 text-charcoal/60 shadow-sm sm:p-8">
                        <span v-if="organizerContact.ready">Formulir sedang menyiapkan verifikasi keamanan. Silakan gunakan email kontak di samping form.</span>
                        <span v-else>Formulir Wedding Organizer sedang disiapkan. Silakan kembali lagi nanti.</span>
                    </div>
                </div>
            </section>

            <section id="faq" class="bg-white py-14 sm:py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-[.75fr_1.25fr] lg:px-8">
                    <div><p class="text-[10px] font-bold tracking-[.2em] text-sage">MASIH ADA YANG INGIN DITANYAKAN?</p><h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Jawaban yang jelas, supaya lebih tenang.</h2><p class="mt-4 text-sm leading-6 text-charcoal/60">Kalau belum menemukan jawabannya, kalian bisa membuat akun dan melihat alurnya langsung.</p><a :href="urls.register" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-sage">Coba sekarang <span>→</span></a></div>
                    <div class="divide-y divide-charcoal/10">
                        <article v-for="(item, index) in faqItems" :key="item.question" class="faq-item py-5">
                            <button
                                class="faq-trigger flex w-full items-center justify-between gap-5 text-left"
                                type="button"
                                :aria-expanded="openFaq === index"
                                :aria-controls="`faq-answer-${index + 1}`"
                                @click="toggleFaq(index)"
                            >
                                <span class="font-semibold">{{ item.question }}</span>
                                <span class="faq-icon text-xl text-sage">{{ openFaq === index ? '−' : '+' }}</span>
                            </button>
                            <div :id="`faq-answer-${index + 1}`" class="faq-answer pt-3 text-sm leading-6 text-charcoal/60" :hidden="openFaq !== index">
                                {{ item.answer }}
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="daftar" class="px-5 py-14 sm:py-20 lg:px-8 lg:py-24">
                <div class="relative mx-auto max-w-5xl overflow-hidden rounded-[2rem] border border-charcoal/10 bg-white px-6 py-10 shadow-[0_24px_60px_-42px_rgba(15,23,42,.22)] sm:px-12 sm:py-14">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-transparent via-sage/60 to-transparent" aria-hidden="true"></div>
                    <div class="relative grid gap-10 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
                        <div>
                            <p class="text-[10px] font-bold tracking-[.2em] text-sage">MULAI DENGAN LANGKAH KECIL</p>
                            <h2 class="mt-4 font-display text-3xl leading-tight text-charcoal sm:text-4xl">Siap wujudkan pernikahan impianmu?</h2>
                            <p class="mt-4 text-sm leading-6 text-charcoal/65">{{ promotionActive ? 'Buat akun gratis, lalu susun rencana yang terasa paling sesuai untuk kalian.' : 'Buat akun, lalu susun rencana yang terasa paling sesuai untuk kalian.' }}</p>
                        </div>
                        <form method="GET" :action="urls.register" class="grid gap-3 rounded-2xl border border-charcoal/10 bg-white p-4 sm:grid-cols-2 sm:p-5" @submit="handleRegisterFormSubmit">
                            <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Email aktif
                                <input class="min-h-12 rounded-xl border border-charcoal/10 bg-white px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="email" name="email" autocomplete="email" placeholder="kamu@email.com" required>
                            </label>
                            <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Rencana tanggal nikah
                                <input class="min-h-12 rounded-xl border border-charcoal/10 bg-white px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="date" name="wedding_date" :min="minWeddingDate" required>
                            </label>
                            <button class="min-h-12 rounded-full bg-sage px-5 text-sm font-semibold text-white transition hover:bg-[#74834a] sm:col-span-2" type="submit">Daftar Sekarang <span aria-hidden="true">→</span></button>
                            <p class="text-center text-[10px] leading-5 text-charcoal/45 sm:col-span-2">Email dan tanggal akan membantu memulai pendaftaran. Kamu bisa meninjau detail rencana setelah membuat akun.</p>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-charcoal/5 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-8 text-xs text-charcoal/50 sm:flex-row sm:items-center sm:justify-between lg:px-8">
                <a :href="urls.home" class="font-display text-lg font-semibold text-charcoal">Bismillah Wedding Planner</a>
                <p>Semoga ikhtiar kalian dipenuhi ketenangan dan keberkahan.</p>
                <div class="flex gap-5"><a class="hover:text-sage" :href="urls.login">Masuk</a><a class="hover:text-sage" :href="urls.register">{{ promotionActive ? 'Daftar gratis' : 'Buat akun' }}</a></div>
            </div>
        </footer>
    </div>
</template>
