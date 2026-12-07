<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Rencanakan pernikahan lebih tenang dengan wedding planner online. Atur budget, timeline, rundown, dan vendor lokal dalam satu dashboard. Gratis saat launching.">
    <meta name="robots" content="{{ app()->environment('production') ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah</title>
    @if (app()->environment('production'))
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Bismillah Wedding Planner">
    <meta property="og:title" content="Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah">
    <meta property="og:description" content="Rencanakan pernikahan lebih tenang. Atur budget, timeline, rundown, dan vendor lokal dalam satu dashboard. Gratis saat launching.">
    @if (app()->environment('production'))
        <meta property="og:url" content="{{ rtrim(config('app.url'), '/') }}/">
    @endif
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah">
    <meta name="twitter:description" content="Rencanakan pernikahan lebih tenang dengan budget, timeline, rundown, dan vendor dalam satu dashboard.">
    @php
        $seoSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => 'Bismillah Wedding Planner',
            'url' => rtrim(config('app.url'), '/') . '/',
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'id-ID',
            'description' => 'Aplikasi wedding planner online untuk mengatur anggaran, timeline, rundown, dan vendor pernikahan.',
        ];
    @endphp
    <script type="application/ld+json">@json($seoSchema)</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    @include('components.ad-tracking-head')
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sage: '#8A9A5B',
                        cream: '#FAF9F6',
                        charcoal: '#2D2D2D',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Playfair Display', 'serif'],
                    },
                },
            },
        };
    </script>
    <style>
        :root { color-scheme: light; scroll-behavior: smooth; }
        body { margin: 0; background: #FAF9F6; color: #2D2D2D; font-family: Inter, sans-serif; }
        .hero-wash { background: radial-gradient(circle at 88% 18%, rgba(138,154,91,.08) 0 1px, transparent 1.5px) 0 0/24px 24px, radial-gradient(ellipse at 82% 42%, rgba(138,154,91,.15), transparent 38%), linear-gradient(145deg,#FAF9F6 48%,#f0f1e9); }
        .dashboard-frame { border: 1px solid rgba(45,45,45,.08); background: rgba(255,255,255,.92); box-shadow: 0 28px 80px rgba(49,58,39,.14); }
        .placeholder-photo { background: linear-gradient(145deg,rgba(138,154,91,.15),rgba(226,213,196,.68)), repeating-linear-gradient(135deg,rgba(255,255,255,.2) 0 1px,transparent 1px 18px); }
        .soft-card { border: 1px solid rgba(45,45,45,.08); background: rgba(255,255,255,.76); }
        .faq-answer[hidden], #mobile-menu[hidden] { display: none; }
        .faq-answer { animation: reveal .2s ease-out; }
        @keyframes reveal { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <header class="sticky top-0 z-40 border-b border-charcoal/5 bg-cream/90 backdrop-blur-xl">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="Bismillah Wedding Planner, beranda">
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
                <a href="{{ route('login') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-charcoal/70 transition hover:bg-sage/10 hover:text-sage">Masuk</a>
                <a href="{{ route('register') }}" class="rounded-full bg-sage px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">Mulai gratis</a>
            </div>
            <button id="menu-toggle" class="grid h-10 w-10 place-items-center rounded-full border border-charcoal/10 text-xl md:hidden" type="button" aria-label="Buka menu" aria-controls="mobile-menu" aria-expanded="false">☰</button>
        </nav>
        <div id="mobile-menu" class="border-t border-charcoal/5 bg-cream px-5 py-4 md:hidden" hidden>
            <div class="mx-auto grid max-w-7xl gap-1">
                <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#fitur">Fitur</a>
                <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#cara-kerja">Cara kerja</a>
                <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#paket">Paket</a>
                <a class="rounded-xl px-3 py-3 text-sm hover:bg-sage/10" href="#faq">FAQ</a>
                <a class="mt-2 rounded-full bg-sage px-4 py-3 text-center text-sm font-semibold text-white" href="{{ route('register') }}">Mulai gratis</a>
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
                        <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-7 text-sm font-semibold text-white shadow-xl shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">
                            Mulai Rencanakan Gratis <span class="ml-2">→</span>
                        </a>
                        <a href="#demo" class="inline-flex min-h-12 items-center justify-center rounded-full border border-charcoal/15 bg-white/60 px-7 text-sm font-semibold text-charcoal transition hover:border-sage/50 hover:bg-white">
                            Lihat Demo Dashboard
                        </a>
                    </div>
                    <div class="mt-6 flex items-center gap-3 text-xs text-charcoal/55">
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-sage/10 text-sage">✦</span>
                        Mulai gratis, tanpa kartu kredit.
                    </div>
                </div>

                <div id="demo" class="relative">
                    <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-[#e7d8c8]/50 blur-3xl"></div>
                    <!-- MOCKUP DASHBOARD CSS-ONLY: ganti markup ini jika ingin memakai screenshot produk. -->
                    <div class="dashboard-frame relative rounded-[1.6rem] p-3 sm:rotate-[1.2deg] sm:p-5">
                        <div class="overflow-hidden rounded-[1.1rem] border border-charcoal/5 bg-white">
                            <div class="flex items-center justify-between border-b border-charcoal/5 px-4 py-3 sm:px-6">
                                <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-[#dba69b]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#e7c77f]"></span><span class="h-2.5 w-2.5 rounded-full bg-[#a7ba9b]"></span></div>
                                <span class="text-[9px] font-semibold tracking-[.16em] text-charcoal/35">BISMILLAH WEDDING PLANNER</span>
                                <span class="h-7 w-7 rounded-full bg-[#eee6dc]"></span>
                            </div>
                            <div class="grid gap-4 p-4 sm:grid-cols-[1.25fr_.75fr] sm:p-6">
                                <div class="space-y-4">
                                    <div><p class="text-[9px] font-bold tracking-[.16em] text-sage">RENCANA PERNIKAHAN</p><h2 class="mt-1 font-display text-xl text-charcoal sm:text-2xl">Nina & Ponar</h2><p class="mt-1 text-[10px] text-charcoal/45">12 September 2027 · Detail tersimpan</p></div>
                                    <div class="rounded-2xl bg-cream p-4">
                                        <div class="flex items-start justify-between"><div><p class="text-[9px] text-charcoal/50">Skenario anggaran</p><strong class="mt-1 block font-display text-xl text-charcoal">Rp50.000.000</strong></div><span class="rounded-full bg-sage/10 px-2.5 py-1 text-[8px] font-bold text-sage">DIPILIH</span></div>
                                        <div class="mt-4 space-y-3">
                                            <div><div class="mb-1.5 flex justify-between text-[9px]"><span class="text-charcoal/60">Venue & dekorasi</span><strong>Rp14 jt</strong></div><div class="h-1.5 rounded-full bg-white"><div class="h-full w-[72%] rounded-full bg-sage"></div></div></div>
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
                                <div class="flex items-center justify-between text-[8px]"><span>Venue & dekorasi</span><b>Rp6,3 jt</b></div><div class="h-1 rounded-full bg-white"><div class="h-full w-1/2 rounded-full bg-[#c5b88e]"></div></div>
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
                        <!-- GANTI GAMBAR DI SINI: placeholder foto pre-wedding portrait, gunakan aset berlisensi milik sendiri. -->
                        <div class="placeholder-photo absolute inset-0" role="img" aria-label="Aesthetic Pre-wedding Photo (Portrait)"></div>
                        <div class="absolute inset-0 bg-gradient-to-r from-[#26372d]/80 via-[#26372d]/35 to-transparent"></div>
                        <div class="relative max-w-md text-white"><p class="text-[9px] font-bold tracking-[.2em] text-white/70">BUKAN SEKADAR CHECKLIST</p><h3 class="mt-3 font-display text-2xl sm:text-3xl">Ini tentang perjalanan kalian.</h3><p class="mt-2 text-sm leading-6 text-white/80">Ruang untuk membuat keputusan dengan lebih tenang, dan menikmati prosesnya bersama.</p></div>
                    </article>
                </div>
            </div>
        </section>

        <section id="paket" class="mx-auto max-w-7xl px-5 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto max-w-2xl text-center"><p class="text-[10px] font-bold tracking-[.2em] text-sage">SPECIAL LAUNCHING</p><h2 class="mt-4 font-display text-3xl sm:text-4xl">Semua paket gratis untuk sekarang.</h2><p class="mt-4 text-sm leading-6 text-charcoal/60">Rayakan special launching bersama kami—nikmati semua paket tanpa biaya dan mulai rencanakan hari istimewa kalian.</p></div>
            <div class="mt-12 grid items-stretch gap-5 lg:grid-cols-3">
                <article class="soft-card flex flex-col rounded-3xl p-7">
                    <p class="text-xs font-bold tracking-widest text-sage">MULAI DULU</p><h3 class="mt-3 font-display text-2xl">Gratis</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Untuk pasangan dengan rencana di bawah Rp50 juta yang ingin mulai lebih terarah.</p>
                    <div class="my-6 border-y border-charcoal/5 py-5"><strong class="font-display text-3xl">Rp0</strong><span class="text-sm text-charcoal/50"> / selama special launching</span></div>
                    <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Timeline dasar</li><li>✓ Satu skenario anggaran</li><li>✓ Catat vendor dan checklist</li></ul>
                    <a href="{{ route('register') }}" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">Mulai gratis</a>
                </article>
                <article class="relative flex flex-col rounded-3xl border-2 border-sage bg-white p-7 shadow-2xl shadow-sage/10">
                    <span class="absolute -top-3 left-7 rounded-full bg-sage px-4 py-1.5 text-[9px] font-bold tracking-wider text-white">PALING POPULER</span>
                    <p class="mt-3 text-xs font-bold tracking-widest text-sage">UNTUK RENCANA LEBIH BESAR</p><h3 class="mt-3 font-display text-2xl">Bismillah Pro</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Untuk kebutuhan kompleks dan anggaran di atas Rp50 juta.</p>
                    <div class="my-6 border-y border-charcoal/5 py-5"><strong class="font-display text-2xl">Rp0</strong><span class="mt-1 block text-xs text-charcoal/50">Gratis selama special launching.</span></div>
                    <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Skenario anggaran tanpa batas</li><li>✓ Ekspor PDF siap dibagikan</li><li>✓ Prioritas rekomendasi vendor lokal</li></ul>
                    <a href="{{ route('register') }}" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full bg-sage px-5 text-sm font-semibold text-white transition hover:bg-[#74834a]">Mulai gratis</a>
                </article>
                <article class="soft-card flex flex-col rounded-3xl p-7">
                    <p class="text-xs font-bold tracking-widest text-sage">UNTUK PROFESIONAL</p><h3 class="mt-3 font-display text-2xl">Wedding Organizer</h3><p class="mt-2 text-sm leading-6 text-charcoal/55">Lisensi B2B untuk WO yang ingin mengelola rencana klien dengan lebih terstruktur.</p>
                    <div class="my-6 border-y border-charcoal/5 py-5"><strong class="font-display text-2xl">Rp0</strong><span class="mt-1 block text-xs text-charcoal/50">Gratis selama special launching.</span></div>
                    <ul class="flex-1 space-y-3 text-sm text-charcoal/70"><li>✓ Alur kerja yang rapi</li><li>✓ Rundown siap dibagikan</li><li>✓ Diskusikan kebutuhan tim</li></ul>
                    <a href="{{ route('register') }}" class="mt-8 inline-flex min-h-12 items-center justify-center rounded-full border border-sage/30 px-5 text-sm font-semibold text-sage transition hover:bg-sage/5">Mulai gratis</a>
                </article>
            </div>
        </section>

        <section id="faq" class="bg-white py-20 lg:py-24">
            <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-[.75fr_1.25fr] lg:px-8">
                <div><p class="text-[10px] font-bold tracking-[.2em] text-sage">MASIH ADA YANG INGIN DITANYAKAN?</p><h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Jawaban yang jelas, supaya lebih tenang.</h2><p class="mt-4 text-sm leading-6 text-charcoal/60">Kalau belum menemukan jawabannya, kalian bisa mulai dari akun gratis dan melihat alurnya langsung.</p><a href="{{ route('register') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-sage">Coba sekarang <span>→</span></a></div>
                <div class="divide-y divide-charcoal/10">
                    <article class="faq-item py-5">
                        <button class="faq-trigger flex w-full items-center justify-between gap-5 text-left" type="button" data-faq-trigger aria-expanded="false" aria-controls="faq-answer-1"><span class="font-semibold">Apakah data rencana saya aman?</span><span class="faq-icon text-xl text-sage">+</span></button>
                        <div id="faq-answer-1" class="faq-answer pt-3 text-sm leading-6 text-charcoal/60" hidden>Rencana tersimpan di akun kalian. Gunakan kata sandi yang kuat dan jangan membagikannya untuk membantu menjaga akses tetap aman.</div>
                    </article>
                    <article class="faq-item py-5">
                        <button class="faq-trigger flex w-full items-center justify-between gap-5 text-left" type="button" data-faq-trigger aria-expanded="false" aria-controls="faq-answer-2"><span class="font-semibold">Apakah ada biaya selama special launching?</span><span class="faq-icon text-xl text-sage">+</span></button>
                        <div id="faq-answer-2" class="faq-answer pt-3 text-sm leading-6 text-charcoal/60" hidden>Tidak. Semua paket, termasuk Bismillah Pro dan Wedding Organizer, gratis selama special launching. Kalian bisa mulai tanpa biaya.</div>
                    </article>
                    <article class="faq-item py-5">
                        <button class="faq-trigger flex w-full items-center justify-between gap-5 text-left" type="button" data-faq-trigger aria-expanded="false" aria-controls="faq-answer-3"><span class="font-semibold">Bisa berbagi akses langsung dengan pasangan?</span><span class="faq-icon text-xl text-sage">+</span></button>
                        <div id="faq-answer-3" class="faq-answer pt-3 text-sm leading-6 text-charcoal/60" hidden>Untuk saat ini, rencana terhubung ke akun pemilik. Rundown bisa diekspor ke PDF untuk dibagikan; akses kolaboratif dalam satu rencana belum tersedia.</div>
                    </article>
                </div>
            </div>
        </section>

        <section id="daftar" class="px-5 py-20 lg:px-8 lg:py-24">
            <div class="mx-auto max-w-5xl overflow-hidden rounded-[2rem] bg-[#2f4035] px-6 py-10 text-white sm:px-12 sm:py-14">
                <div class="grid gap-10 lg:grid-cols-[.9fr_1.1fr] lg:items-center">
                    <div><p class="text-[10px] font-bold tracking-[.2em] text-[#cbd7b8]">MULAI DENGAN LANGKAH KECIL</p><h2 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">Siap wujudkan pernikahan impianmu?</h2><p class="mt-4 text-sm leading-6 text-white/65">Buat akun gratis, lalu susun rencana yang terasa paling sesuai untuk kalian.</p></div>
                    <form method="GET" action="{{ route('register') }}" class="grid gap-3 rounded-2xl bg-white p-4 sm:grid-cols-2 sm:p-5">
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Email aktif
                            <input class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="email" name="email" autocomplete="email" placeholder="kamu@email.com" required>
                        </label>
                        <label class="grid gap-2 text-xs font-semibold text-charcoal/70 sm:col-span-2">Rencana tanggal nikah
                            <input class="min-h-12 rounded-xl border border-charcoal/10 px-4 text-sm text-charcoal outline-none transition focus:border-sage focus:ring-4 focus:ring-sage/10" type="date" name="wedding_date" min="{{ now()->toDateString() }}" required>
                        </label>
                        <button class="min-h-12 rounded-full bg-sage px-5 text-sm font-semibold text-white transition hover:bg-[#74834a] sm:col-span-2" type="submit">Daftar Sekarang <span aria-hidden="true">→</span></button>
                        <p class="text-center text-[10px] leading-5 text-charcoal/45 sm:col-span-2">Email dan tanggal akan membantu memulai pendaftaran. Kamu bisa meninjau detail rencana setelah membuat akun.</p>
                    </form>
                </div>
            </div>
        </section>
    </main>

    @include('components.adsense-unit', ['placement' => 'landing'])

    <footer class="border-t border-charcoal/5 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-8 text-xs text-charcoal/50 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <a href="{{ route('home') }}" class="font-display text-lg font-semibold text-charcoal">Bismillah Wedding Planner</a>
            <p>Semoga ikhtiar kalian dipenuhi ketenangan dan keberkahan.</p>
            <div class="flex gap-5"><a class="hover:text-sage" href="{{ route('login') }}">Masuk</a><a class="hover:text-sage" href="{{ route('register') }}">Daftar gratis</a></div>
        </div>
    </footer>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const mobileMenu = document.getElementById('mobile-menu');

        menuToggle.addEventListener('click', () => {
            const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!isExpanded));
            menuToggle.setAttribute('aria-label', isExpanded ? 'Buka menu' : 'Tutup menu');
            mobileMenu.hidden = isExpanded;
        });

        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                mobileMenu.hidden = true;
                menuToggle.setAttribute('aria-expanded', 'false');
                menuToggle.setAttribute('aria-label', 'Buka menu');
            });
        });

        document.querySelectorAll('[data-faq-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const answer = document.getElementById(trigger.getAttribute('aria-controls'));
                const isExpanded = trigger.getAttribute('aria-expanded') === 'true';

                document.querySelectorAll('[data-faq-trigger]').forEach((otherTrigger) => {
                    const otherAnswer = document.getElementById(otherTrigger.getAttribute('aria-controls'));
                    otherTrigger.setAttribute('aria-expanded', 'false');
                    otherAnswer.hidden = true;
                    otherTrigger.querySelector('.faq-icon').textContent = '+';
                });

                if (!isExpanded) {
                    trigger.setAttribute('aria-expanded', 'true');
                    answer.hidden = false;
                    trigger.querySelector('.faq-icon').textContent = '−';
                }
            });
        });

    </script>
    @include('components.ad-tracking', ['trackPageView' => true])
</body>
</html>
