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
}>();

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
            ? 'Semua paket gratis selama periode special launching.'
            : 'Periode gratis special launching telah berakhir. Informasi harga akan diumumkan kemudian.',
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

onMounted(() => {
    loadRecaptcha();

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
    if (recaptchaWidgetId !== undefined) {
        window.grecaptcha?.reset(recaptchaWidgetId);
    }
    if (promotionTimer !== undefined) {
        window.clearInterval(promotionTimer);
    }
});
</script>

<template>
    <Head title="Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah" />

    <div class="min-h-screen">
        <header class="sticky top-0 z-40 border-b border-charcoal/5 bg-cream/90 backdrop-blur-xl">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8" aria-label="Navigasi utama">
                <a :href="urls.home" class="flex items-center gap-3" aria-label="Bismillah Wedding Planner, beranda">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl rounded-bl-md bg-sage text-lg font-display text-white">bn</span>
                    <span class="leading-tight"><strong class="block font-display text-lg text-charcoal">Bismillah</strong><small class="text-[9px] font-semibold tracking-[.2em] text-sage">WEDDING PLANNER</small></span>
                </a>
                <div class="hidden items-center gap-8 text-sm text-charcoal/70 md:flex">
                    <a class="transition hover:text-sage" href="#fitur">Fitur</a>
                    <a class="transition hover:text-sage" href="#cara-kerja">Cara kerja</a>
                    <a class="transition hover:text-sage" href="#paket">Paket</a>
                    <a class="transition hover:text-sage" href="#faq">FAQ</a>
                </div>
                <div class="hidden items-center gap-3 md:flex">
                    <a :href="urls.login" class="rounded-full px-4 py-2 text-sm font-semibold text-charcoal/70 transition hover:bg-sage/10 hover:text-sage">Masuk</a>
                    <a :href="urls.register" class="rounded-full bg-sage px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">{{ accountCtaLabel }}</a>
                </div>
                <button
                    class="grid h-10 w-10 place-items-center rounded-full border border-charcoal/10 text-xl md:hidden"
                    type="button"
                    aria-controls="mobile-menu"
                    :aria-expanded="mobileMenuOpen"
                    :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >☰</button>
            </nav>
            <div id="mobile-menu" class="border-t border-charcoal/5 bg-cream px-5 py-4 md:hidden" :hidden="!mobileMenuOpen">
                <div class="mx-auto grid max-w-7xl gap-1">
                    <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#fitur" @click="mobileMenuOpen = false">Fitur</a>
                    <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#cara-kerja" @click="mobileMenuOpen = false">Cara kerja</a>
                    <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#paket" @click="mobileMenuOpen = false">Paket</a>
                    <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#faq" @click="mobileMenuOpen = false">FAQ</a>
                    <a :href="urls.login" class="rounded-xl px-3 py-3 text-sm font-semibold text-sage hover:bg-sage/10" @click="mobileMenuOpen = false">Masuk</a>
                    <a :href="urls.register" class="mt-2 rounded-full bg-sage px-4 py-3 text-center text-sm font-semibold text-white">{{ accountCtaLabel }}</a>
                </div>
            </div>
        </header>

        <main>
            <section class="hero-wash overflow-hidden">
                <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 py-16 md:py-24 lg:grid-cols-[.95fr_1.05fr] lg:px-8 lg:py-28">
                    <div class="relative z-10">
                        <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-sage/20 bg-white/70 px-4 py-2 text-[10px] font-bold tracking-[.16em] text-sage">
                            <span class="h-1.5 w-1.5 rounded-full bg-sage"></span> BISMILLAH, KITA MULAI
                        </span>
                        <h1 class="max-w-2xl font-display text-4xl leading-[1.13] tracking-tight text-charcoal sm:text-5xl lg:text-[3.55rem]">
                            Persiapan Nikah Harusnya Jadi Momen Bahagia, Bukan Sumber Stres.
                        </h1>
                        <p class="mt-6 max-w-xl text-base leading-7 text-charcoal/65 sm:text-lg">
                            Rencanakan hari istimewamu tanpa drama dan tanpa over-budget—timeline, anggaran, dan pilihan vendor dalam satu tempat.
                        </p>
                        <p class="mt-3 text-sm italic text-sage">Satu langkah kecil hari ini, untuk ikhtiar yang lebih tenang bersama.</p>
                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <a :href="urls.register" class="inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-7 text-sm font-semibold text-white shadow-xl shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">
                                {{ promotionActive ? 'Mulai Rencanakan Gratis' : 'Mulai Rencanakan' }} <span class="ml-2">→</span>
                            </a>
                            <a href="#demo" class="inline-flex min-h-12 items-center justify-center rounded-full border border-charcoal/15 bg-white/60 px-7 text-sm font-semibold text-charcoal transition hover:border-sage/50 hover:bg-white">
                                Lihat Demo Dashboard
                            </a>
                        </div>
                        <p class="mt-4 text-sm text-charcoal/60">
                            Sudah punya akun?
                            <a :href="urls.login" class="font-bold text-sage underline-offset-4 hover:underline">Masuk</a>
                        </p>
                        <div class="mt-6 flex items-center gap-3 text-xs text-charcoal/55">
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-sage/10 text-sage">✦</span>
                            {{ promotionActive ? 'Mulai gratis, tanpa kartu kredit.' : 'Buat akun untuk memulai rencana.' }}
                        </div>
                    </div>

                    <div id="demo" class="relative">
                        <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-[#e7d8c8]/50 blur-3xl"></div>
                        <div class="dashboard-frame relative rounded-[1.6rem] p-3 sm:rotate-[1.2deg] sm:p-5">
                            <div class="overflow-hidden rounded-[1.1rem] border border-charcoal/5 bg-white">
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
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Venue &amp; dekorasi</span><strong>Rp14 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[72%] rounded-full bg-sage"></div></div></div>
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Catering</span><strong>Rp12,5 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[62%] rounded-full bg-[#c4b38b]"></div></div></div>
                                                <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Dokumentasi</span><strong>Rp4 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[38%] rounded-full bg-[#c99c91]"></div></div></div>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between rounded-xl border border-charcoal/5 px-3 py-2.5"><span class="text-[9px] text-charcoal/55">Checklist minggu ini</span><span class="text-[9px] font-bold text-sage">8 dari 12 selesai</span></div>
                                    </div>
                                    <div class="hidden space-y-3 sm:block">
                                        <div class="rounded-2xl border border-charcoal/5 p-4"><div class="flex items-center justify-between"><p class="text-[9px] text-charcoal/50">Progress persiapan</p><span class="text-[9px] font-bold text-sage">68%</span></div><div class="mt-3 h-2 rounded-full bg-cream"><div class="h-full w-[68%] rounded-full bg-sage"></div></div><p class="mt-2 text-[8px] text-charcoal/40">Kalian sudah selangkah lebih dekat.</p></div>
                                        <div class="rounded-2xl bg-[#f7f4ed] p-4"><p class="text-[9px] font-bold tracking-wider text-charcoal/45">TUGAS BERIKUTNYA</p><div class="mt-3 flex gap-2.5"><span class="grid h-8 w-8 place-items-center rounded-xl bg-white text-sage">♡</span><div><strong class="block text-[9px]">Konfirmasi vendor dekorasi</strong><span class="mt-1 block text-[8px] text-charcoal/45">Minggu ini · Lamaran</span></div></div></div>
                                        <div class="rounded-2xl border border-charcoal/5 p-4"><p class="text-[9px] font-bold tracking-wider text-charcoal/45">PENGELUARAN</p><div class="mt-2 flex items-end justify-between"><strong class="font-display text-lg">Rp18,4 jt</strong><span class="text-[8px] text-charcoal/45">dari Rp50 jt</span></div><div class="mt-2 flex h-2 gap-1"><span class="w-[36%] rounded-full bg-sage"></span><span class="w-[25%] rounded-full bg-[#c4b38b]"></span><span class="w-[39%] rounded-full bg-cream"></span></div></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute -bottom-5 -left-4 hidden items-center gap-3 rounded-2xl border border-charcoal/5 bg-white px-4 py-3 shadow-xl sm:flex">
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-sage/10 text-sage">✓</span><span><strong class="block text-[10px]">Lebih tertata</strong><small class="text-[9px] text-charcoal/45">Satu langkah setiap hari</small></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-y border-charcoal/5 bg-white/75">
                <div class="mx-auto grid max-w-7xl gap-5 px-5 py-6 text-center sm:grid-cols-3 lg:px-8">
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">✦</span> Ikhtiar menuju keluarga sakinah</div>
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">▤</span> Rundown siap diekspor ke PDF</div>
                    <div class="flex items-center justify-center gap-3 text-sm font-semibold text-charcoal/70"><span class="text-sage">⌑</span> Privasi akun jadi prioritas</div>
                </div>
            </section>

            <section id="cara-kerja" class="mx-auto max-w-7xl px-5 py-20 lg:px-8 lg:py-28">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-[10px] font-bold tracking-[.2em] text-sage">LEBIH RINGAN BERSAMA</p>
                    <h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Banyak yang perlu dipikirkan.<br class="hidden sm:block"> Jangan hadapi semuanya sekaligus.</h2>
                    <p class="mt-4 text-sm leading-6 text-charcoal/60">Bismillah bantu mengurai persiapan besar menjadi langkah-langkah kecil yang bisa kalian sepakati bersama.</p>
                </div>
                <div class="mt-12 grid gap-5 md:grid-cols-3">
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

            <section id="fitur" class="bg-[#f0f1e9] py-20 lg:py-28">
                <div class="mx-auto max-w-7xl px-5 lg:px-8">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div><p class="text-[10px] font-bold tracking-[.2em] text-sage">SATU TEMPAT, LEBIH BANYAK KETENANGAN</p><h2 class="mt-4 max-w-xl font-display text-3xl leading-tight sm:text-4xl">Semua detail penting, tersusun dengan rapi.</h2></div>
                        <p class="max-w-sm text-sm leading-6 text-charcoal/60">Mulai dari gambaran besar sampai detail kecil di hari-H—kalian tetap tahu apa yang perlu dilakukan.</p>
                    </div>
                    <div class="mt-10 grid gap-4 lg:grid-cols-3 lg:grid-rows-[250px_230px]">
                        <article class="relative overflow-hidden rounded-[1.7rem] bg-white p-6 sm:p-8 lg:col-span-2">
                            <div class="relative z-10 max-w-sm"><span class="rounded-full bg-sage/10 px-3 py-1.5 text-[9px] font-bold tracking-wider text-sage">01 · ANGGARAN</span><h3 class="mt-5 font-display text-2xl">Pilih skenario yang terasa realistis.</h3><p class="mt-3 text-sm leading-6 text-charcoal/60">Bandingkan alokasi dari Rp10 juta, Rp20 juta, hingga rencana yang lebih besar—lalu sesuaikan dengan prioritas kalian.</p></div>
                            <div class="absolute bottom-5 right-5 hidden w-[43%] rounded-2xl border border-charcoal/5 bg-cream p-4 sm:block">
                                <div class="flex items-center justify-between"><span class="text-[9px] text-charcoal/45">Skenario terpilih</span><span class="text-[8px] font-bold text-sage">● AKTIF</span></div>
                                <strong class="mt-1 block font-display text-xl">Rp30.000.000</strong>
                                <div class="mt-4 space-y-2.5">
                                    <div class="flex items-center justify-between text-[8px]"><span>Catering</span><b>Rp7,5 jt</b></div><div class="h-1 rounded-full bg-white"><div class="h-full w-3/4 rounded-full bg-sage"></div></div>
                                    <div class="flex items-center justify-between text-[8px]"><span>Venue &amp; dekorasi</span><b>Rp6,3 jt</b></div><div class="h-1 rounded-full bg-white"><div class="h-full w-1/2 rounded-full bg-[#c5b88e]"></div></div>
                                </div>
                            </div>
                        </article>
                        <article class="rounded-[1.7rem] bg-[#2f4035] p-6 text-white sm:p-8">
                            <span class="rounded-full bg-white/10 px-3 py-1.5 text-[9px] font-bold tracking-wider text-[#d9e3cb]">02 · TIMELINE</span>
                            <h3 class="mt-5 font-display text-2xl">Tahu langkah berikutnya.</h3>
                            <p class="mt-2 text-sm leading-6 text-white/65">Checklist persiapan membantumu bergerak satu per satu.</p>
                            <div class="mt-5 space-y-2 rounded-2xl bg-white/10 p-3 text-[10px]">
                                <div class="flex gap-2.5"><span class="text-[#c6d6aa]">✓</span><span class="text-white/55 line-through">Tentukan tanggal acara</span></div>
                                <div class="flex gap-2.5"><span class="text-[#c6d6aa]">✓</span><span class="text-white/55 line-through">Pilih kota venue</span></div>
                                <div class="flex gap-2.5"><span class="text-[#e7c77f]">○</span><strong>Bandingkan vendor catering</strong></div>
                            </div>
                        </article>
                        <article class="rounded-[1.7rem] bg-[#e8dfd1] p-6 sm:p-8">
                            <span class="rounded-full bg-white/60 px-3 py-1.5 text-[9px] font-bold tracking-wider text-[#8a7156]">03 · VENDOR LOKAL</span>
                            <h3 class="mt-5 font-display text-2xl">Mulai dari kota venue kalian.</h3>
                            <p class="mt-3 text-sm leading-6 text-charcoal/60">Jelajahi rekomendasi vendor berdasarkan kota, lalu simpan pilihan yang paling cocok.</p>
                            <div class="mt-5 flex flex-wrap gap-2"><span class="rounded-full bg-white/75 px-3 py-2 text-[10px] font-semibold">📍 Kota venue</span><span class="rounded-full bg-white/75 px-3 py-2 text-[10px] font-semibold">Pilihan tetap fleksibel</span></div>
                        </article>
                        <article class="relative flex min-h-56 items-end overflow-hidden rounded-[1.7rem] bg-[#d8d8c9] p-6 sm:p-8 lg:col-span-2">
                            <div class="placeholder-photo absolute inset-0" role="img" aria-label="Aesthetic Pre-wedding Photo (Portrait)"></div>
                            <div class="absolute inset-0 bg-gradient-to-r from-[#26372d]/80 via-[#26372d]/35 to-transparent"></div>
                            <div class="relative max-w-md text-white"><p class="text-[9px] font-bold tracking-[.2em] text-white/70">BUKAN SEKADAR CHECKLIST</p><h3 class="mt-3 font-display text-2xl sm:text-3xl">Ini tentang perjalanan kalian.</h3><p class="mt-2 text-sm leading-6 text-white/80">Ruang untuk membuat keputusan dengan lebih tenang, dan menikmati prosesnya bersama.</p></div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="paket" class="mx-auto max-w-7xl px-5 py-20 lg:px-8 lg:py-28">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-[10px] font-bold tracking-[.2em] text-sage">{{ promotionActive ? 'SPECIAL LAUNCHING' : 'INFORMASI PAKET' }}</p>
                    <h2 class="mt-4 font-display text-3xl sm:text-4xl">
                        {{ promotionActive ? 'Semua paket gratis untuk sekarang.' : 'Periode gratis telah berakhir.' }}
                    </h2>
                    <p class="mt-4 text-sm leading-6 text-charcoal/60">
                        {{ promotionActive
                            ? 'Rayakan special launching bersama kami—nikmati semua paket tanpa biaya dan mulai rencanakan hari istimewa kalian.'
                            : 'Program gratis special launching telah berakhir. Informasi harga paket akan diumumkan kemudian.' }}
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
                            <template v-if="promotionActive"><strong class="font-display text-3xl">Rp0</strong><span class="text-sm text-charcoal/50"> / selama special launching</span></template>
                            <strong v-else class="font-display text-sm">Harga diumumkan kemudian</strong>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Timeline dasar</li><li>✓ Satu skenario anggaran</li><li>✓ Catat vendor dan checklist</li></ul>
                        <a :href="urls.register" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">{{ accountCtaLabel }}</a>
                    </article>
                    <article class="relative flex flex-col rounded-3xl border-2 border-sage bg-white p-7 shadow-2xl shadow-sage/10">
                        <span class="absolute -top-3 left-7 rounded-full bg-sage px-4 py-1.5 text-[9px] font-bold tracking-wider text-white">PALING POPULER</span>
                        <p class="mt-3 text-xs font-bold tracking-widest text-sage">UNTUK RENCANA LEBIH BESAR</p><h3 class="mt-3 font-display text-2xl">Bismillah Pro</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Untuk kebutuhan kompleks dan anggaran di atas Rp50 juta.</p>
                        <div class="my-6 border-y border-charcoal/5 py-5">
                            <template v-if="promotionActive"><strong class="font-display text-2xl">Rp0</strong><span class="mt-1 block text-xs text-charcoal/50">Gratis selama special launching.</span></template>
                            <strong v-else class="font-display text-sm">Harga diumumkan kemudian</strong>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Skenario anggaran tanpa batas</li><li>✓ Ekspor PDF siap dibagikan</li><li>✓ Prioritas rekomendasi vendor lokal</li></ul>
                        <a :href="urls.register" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-5 text-sm font-semibold text-white transition hover:bg-[#74834a]">{{ accountCtaLabel }}</a>
                    </article>
                    <article class="soft-card flex flex-col rounded-3xl p-7">
                        <p class="text-xs font-bold tracking-widest text-sage">UNTUK PROFESIONAL</p><h3 class="mt-3 font-display text-2xl">Wedding Organizer</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Lisensi B2B untuk WO yang ingin mengelola rencana klien dengan lebih terstruktur.</p>
                        <div class="my-6 border-y border-charcoal/5 py-5">
                            <template v-if="promotionActive"><strong class="font-display text-2xl">Rp0</strong><span class="mt-1 block text-xs text-charcoal/50">Gratis selama special launching.</span></template>
                            <strong v-else class="font-display text-sm">Harga diumumkan kemudian</strong>
                        </div>
                        <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Alur kerja yang rapi</li><li>✓ Rundown siap dibagikan</li><li>✓ Diskusikan kebutuhan tim</li></ul>
                        <a href="#wo-contact" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">Ajukan demo</a>
                    </article>
                </div>
            </section>

            <section id="wo-contact" class="bg-cream px-5 py-20 lg:px-8 lg:py-24">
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

            <section id="faq" class="bg-white py-20 lg:py-24">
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

            <section id="daftar" class="px-5 py-20 lg:px-8 lg:py-24">
                <div class="mx-auto max-w-5xl overflow-hidden rounded-[2rem] bg-[#2f4035] px-6 py-10 text-white sm:px-12 sm:py-14">
                    <div class="grid gap-10 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
                        <div><p class="text-[10px] font-bold tracking-[.2em] text-[#cbd7b8]">MULAI DENGAN LANGKAH KECIL</p><h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Siap wujudkan pernikahan impianmu?</h2><p class="mt-4 text-sm leading-6 text-white/65">{{ promotionActive ? 'Buat akun gratis, lalu susun rencana yang terasa paling sesuai untuk kalian.' : 'Buat akun, lalu susun rencana yang terasa paling sesuai untuk kalian.' }}</p></div>
                        <form method="GET" :action="urls.register" class="grid gap-3 rounded-2xl bg-white p-4 sm:grid-cols-2 sm:p-5">
                            <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Email aktif
                                <input class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="email" name="email" autocomplete="email" placeholder="kamu@email.com" required>
                            </label>
                            <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Rencana tanggal nikah
                                <input class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="date" name="wedding_date" :min="minWeddingDate" required>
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
