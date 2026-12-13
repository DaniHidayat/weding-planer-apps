<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

interface LegalSection {
    id: string;
    label: string;
}

withDefaults(
    defineProps<{
        title: string;
        description: string;
        updated?: string;
        sections?: LegalSection[];
    }>(),
    {
        updated: '',
        sections: () => [],
    },
);
</script>

<template>
    <Head :title="`${title} — Bismillah Wedding Planner`">
        <meta name="description" :content="description">
        <meta name="robots" content="index, follow">
    </Head>

    <div class="min-h-screen bg-cream text-charcoal">
        <header class="sticky top-0 z-40 border-b border-charcoal/5 bg-cream/90 backdrop-blur-xl">
            <nav class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4 lg:px-8" aria-label="Navigasi halaman legal">
                <a href="/" class="flex items-center gap-3" aria-label="Bismillah Wedding Planner, beranda">
                    <span class="grid h-10 w-10 place-items-center rounded-2xl rounded-bl-md bg-sage font-display text-lg text-white">bn</span>
                    <span class="leading-tight">
                        <strong class="block font-display text-lg text-charcoal">Bismillah</strong>
                        <small class="text-[9px] font-semibold tracking-[.2em] text-sage">WEDDING PLANNER</small>
                    </span>
                </a>

                <div class="hidden items-center gap-8 text-sm text-charcoal/70 md:flex">
                    <a class="transition hover:text-sage" href="/terms-and-conditions">Syarat &amp; Ketentuan</a>
                    <a class="transition hover:text-sage" href="/privacy-policy">Kebijakan Privasi</a>
                </div>

                <a href="/" class="inline-flex min-h-10 items-center justify-center rounded-full bg-sage px-5 text-sm font-semibold text-white shadow-lg shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">
                    Kembali ke aplikasi
                </a>
            </nav>
        </header>

        <section class="border-b border-charcoal/5 bg-gradient-to-b from-[#f0f1e9] to-cream">
            <div class="mx-auto max-w-6xl px-5 py-12 sm:py-16 lg:px-8">
                <span class="inline-flex items-center gap-2 rounded-full border border-sage/20 bg-white/70 px-4 py-1.5 text-[10px] font-bold tracking-[.16em] text-sage">
                    <span class="h-1.5 w-1.5 rounded-full bg-sage"></span> INFORMASI LEGAL
                </span>
                <h1 class="mt-5 max-w-3xl font-display text-3xl leading-tight text-charcoal sm:text-4xl lg:text-[2.75rem]">{{ title }}</h1>
                <p class="mt-4 max-w-2xl text-sm leading-6 text-charcoal/60 sm:text-base">{{ description }}</p>
                <p v-if="updated" class="mt-5 inline-flex items-center gap-2 text-xs font-semibold text-charcoal/50">
                    <span class="grid h-6 w-6 place-items-center rounded-full bg-sage/10 text-sage">✓</span>
                    Terakhir diperbarui: {{ updated }}
                </p>
            </div>
        </section>

        <main class="mx-auto max-w-6xl px-5 py-12 sm:py-16 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-[240px_minmax(0,1fr)]">
                <aside class="hidden lg:block">
                    <div class="sticky top-28 space-y-6">
                        <nav v-if="sections.length" aria-label="Daftar isi">
                            <p class="mb-3 text-[10px] font-bold tracking-[.18em] text-charcoal/40">DAFTAR ISI</p>
                            <ul class="space-y-1 border-l border-charcoal/10">
                                <li v-for="section in sections" :key="section.id">
                                    <a
                                        :href="`#${section.id}`"
                                        class="-ml-px block border-l-2 border-transparent py-1.5 pl-4 text-xs leading-5 text-charcoal/60 transition hover:border-sage hover:text-sage"
                                    >
                                        {{ section.label }}
                                    </a>
                                </li>
                            </ul>
                        </nav>

                        <div class="rounded-2xl border border-charcoal/5 bg-white p-4 shadow-sm">
                            <p class="text-[10px] font-bold tracking-[.18em] text-sage">BUTUH BANTUAN?</p>
                            <p class="mt-2 text-xs leading-5 text-charcoal/60">Ada pertanyaan tentang dokumen ini? Hubungi tim kami melalui halaman kontak.</p>
                            <a href="/#wo-contact" class="mt-3 inline-flex text-xs font-bold text-sage underline-offset-4 hover:underline">Hubungi kami →</a>
                        </div>
                    </div>
                </aside>

                <article class="space-y-10 rounded-3xl border border-charcoal/5 bg-white p-6 shadow-sm sm:p-10">
                    <slot />
                </article>
            </div>

            <footer class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-charcoal/10 pt-6 text-xs text-charcoal/55">
                <a class="font-semibold text-sage hover:underline" href="/terms-and-conditions">Syarat &amp; Ketentuan</a>
                <a class="font-semibold text-sage hover:underline" href="/privacy-policy">Kebijakan Privasi</a>
                <button type="button" class="font-semibold text-sage hover:underline" data-ad-consent="settings" aria-controls="ad-consent-banner">Pengaturan privasi</button>
                <a class="font-semibold text-sage hover:underline" href="/">Kembali ke aplikasi</a>
                <span class="ml-auto">© {{ new Date().getFullYear() }} Bismillah Wedding Planner</span>
            </footer>
        </main>
    </div>
</template>
