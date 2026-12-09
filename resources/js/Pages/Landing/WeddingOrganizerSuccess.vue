<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    name: string;
    contactName: string;
    homeUrl: string;
}>();
</script>

<template>
    <Head title="Permintaan diterima — Bismillah Nikah" />
    <main class="hero-wash grid min-h-screen place-items-center px-5 py-12">
        <section class="soft-card w-full max-w-xl rounded-3xl p-8 text-center sm:p-12">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-sage/10 text-2xl text-sage" aria-hidden="true">✓</span>
            <p class="mt-6 text-[10px] font-bold tracking-[.2em] text-sage">PERMINTAAN DEMO WO</p>
            <h1 class="mt-3 font-display text-3xl leading-tight text-charcoal sm:text-4xl">Terima kasih, {{ name }}.</h1>
            <p class="mt-4 text-sm leading-6 text-charcoal/65">Permintaanmu sudah kami terima. {{ contactName }} akan membalas dalam 1×24 jam.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a
                    class="inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-6 text-sm font-semibold text-white"
                    :href="homeUrl"
                >Kembali ke aplikasi</a>
            </div>
        </section>
    </main>
</template>
