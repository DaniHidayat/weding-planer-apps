<!DOCTYPE html>
<html lang="id" data-app-theme="{{ \App\Support\AppTheme::currentKey() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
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
    <script src="{{ asset('js/firebase-push.js') }}?v={{ filemtime(public_path('js/firebase-push.js')) }}" defer></script>
    <script src="{{ asset('js/notification-permission.js') }}?v={{ filemtime(public_path('js/notification-permission.js')) }}" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
    @include('components.app-theme')
</head>
<body class="antialiased">
    @inertia
    @include('components.notification-permission-modal')
    @unless (request()->routeIs('password.request', 'password.reset', 'invite.*'))
        @include('components.ad-tracking', [
            'trackPageView' => request()->routeIs('login', 'register', 'verification.notice'),
            'hasAdSensePlacement' => $adSense['enabled']
                && $adSense['publisher_id']
                && $adSense['dashboard_slot_id'],
        ])
    @endunless
</body>
</html>
