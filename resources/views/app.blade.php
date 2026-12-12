<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#4b6654">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/wedding-planner.css') }}?v={{ filemtime(public_path('css/wedding-planner.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/toast-alerts.css') }}?v={{ filemtime(public_path('css/toast-alerts.css')) }}">
    <script>
        try {
            if (window.localStorage.getItem('bismillah-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (error) {
            // Storage may be unavailable; the toggle still works for this page.
        }
    </script>
    @include('components.ad-tracking-head')
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body class="antialiased">
    @inertia
    @unless (request()->routeIs('password.request', 'password.reset'))
        @include('components.ad-tracking', [
            'trackPageView' => request()->routeIs('login', 'register', 'verification.notice'),
            'hasAdSensePlacement' => $adSense['enabled']
                && $adSense['publisher_id']
                && $adSense['dashboard_slot_id'],
        ])
    @endunless
</body>
</html>
