<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Rencanakan pernikahan lebih tenang dengan wedding planner online. Atur budget, timeline, rundown, dan vendor lokal dalam satu dashboard. Gratis saat launching.">
    <meta name="robots" content="{{ app()->environment('production') ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah</title>
    @if (app()->environment('production'))
        <link rel="canonical" href="{{ rtrim(config('app.url'), '/') }}/">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="Bismillah Wedding Planner">
    <meta property="og:title" content="Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah">
    <meta property="og:description" content="Rencanakan pernikahan lebih tenang. Atur budget, timeline, rundown, dan vendor dalam satu dashboard. Gratis saat launching.">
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
        #demo-app { scroll-margin-top: 90px; }
        .demo-panel { animation: reveal .24s ease-out; }
        @keyframes reveal { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body>
    @inertia
    @include('components.adsense-unit', ['placement' => 'landing'])
    @include('components.ad-tracking', [
        'trackPageView' => true,
        'hasAdSensePlacement' => $adSense['enabled'] && $adSense['publisher_id'] && $adSense['landing_slot_id'],
    ])
</body>
</html>
