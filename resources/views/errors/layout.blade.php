<!doctype html>
<html lang="id" data-app-theme="{{ \App\Support\AppTheme::currentKey() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#4b6654">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>@yield('code', 'Error') &middot; {{ config('app.name', 'Bismillah Nikah') }}</title>
    <style>
        :root {
            --ink: #25352e;
            --sage: #4b6654;
            --sage-dark: #385341;
            --muted: #829087;
            --line: #e5eae2;
            --bg: #f7f8f4;
            --card: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: "Nunito Sans", Arial, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 15% 12%, rgba(113, 139, 120, .16), transparent 42%),
                radial-gradient(circle at 88% 88%, rgba(75, 102, 84, .12), transparent 46%),
                var(--bg);
        }

        .error-shell {
            position: relative;
            width: min(560px, 100%);
            overflow: hidden;
            padding: clamp(30px, 7vw, 52px) clamp(24px, 6vw, 46px);
            border: 1px solid var(--line);
            border-radius: 24px;
            background: var(--card);
            box-shadow: 0 28px 80px rgba(37, 53, 46, .10);
            text-align: center;
        }

        .error-shell::before,
        .error-shell::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .error-shell::before {
            top: -90px;
            right: -70px;
            width: 210px;
            height: 210px;
            background: radial-gradient(circle, rgba(113, 139, 120, .16), transparent 70%);
        }

        .error-shell::after {
            bottom: -110px;
            left: -80px;
            width: 230px;
            height: 230px;
            background: radial-gradient(circle, rgba(75, 102, 84, .10), transparent 70%);
        }

        .error-brand {
            position: relative;
            margin-bottom: 26px;
            color: var(--sage);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.6px;
            text-transform: uppercase;
        }

        .error-brand strong {
            display: block;
            margin-bottom: 5px;
            color: var(--ink);
            font-family: "Playfair Display", Georgia, serif;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
        }

        .error-icon {
            position: relative;
            display: grid;
            width: 74px;
            height: 74px;
            place-items: center;
            margin: 0 auto 20px;
            border: 1px solid #e6ece4;
            border-radius: 22px;
            background: #f2f6f0;
            color: var(--sage);
        }

        .error-icon svg {
            width: 34px;
            height: 34px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.6;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .error-code {
            position: relative;
            margin: 0;
            color: var(--sage);
            font-family: "Playfair Display", Georgia, serif;
            font-size: clamp(64px, 18vw, 96px);
            font-weight: 600;
            line-height: 1;
            letter-spacing: -.02em;
        }

        .error-title {
            position: relative;
            margin: 14px 0 10px;
            font-family: "Playfair Display", Georgia, serif;
            font-size: clamp(21px, 5vw, 27px);
            font-weight: 600;
            line-height: 1.25;
        }

        .error-message {
            position: relative;
            max-width: 40ch;
            margin: 0 auto;
            color: var(--muted);
            font-size: 13.5px;
            line-height: 1.7;
        }

        .error-message code {
            padding: 1px 6px;
            border-radius: 5px;
            background: #f1f4ee;
            color: var(--sage-dark);
            font-size: 12px;
        }

        .error-actions {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .error-button {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 20px;
            border: 0;
            border-radius: 10px;
            background: var(--sage);
            color: #fff;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s, transform .15s;
        }

        .error-button:hover {
            background: var(--sage-dark);
            transform: translateY(-1px);
        }

        .error-button:focus-visible {
            outline: 3px solid rgba(113, 139, 120, .35);
            outline-offset: 2px;
        }

        .error-button.secondary {
            border: 1px solid var(--line);
            background: #fff;
            color: var(--sage);
        }

        .error-button.secondary:hover {
            background: #f7faf5;
        }

        .error-hint {
            position: relative;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #eef1eb;
            color: #9aa79f;
            font-size: 11px;
            line-height: 1.6;
        }

        .error-hint a { color: var(--sage); font-weight: 700; }

        @media (max-width: 480px) {
            .error-actions { flex-direction: column; }
            .error-button { width: 100%; }
        }

        @media (prefers-reduced-motion: reduce) {
            .error-button { transition: none; }
        }
    </style>
    @include('components.app-theme')
</head>
<body>
    <main class="error-shell" role="main">
        <div class="error-brand">
            <strong>{{ config('app.name', 'Bismillah Nikah') }}</strong>
            Wedding Planner
        </div>

        <div class="error-icon" aria-hidden="true">
            @yield('icon')
        </div>

        <p class="error-code" aria-hidden="true">@yield('code')</p>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-message">@yield('message')</p>

        <div class="error-actions">
            <a class="error-button" href="{{ url('/') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5 12 3l9 7.5"/>
                    <path d="M5 9.5V21h14V9.5"/>
                </svg>
                Kembali ke Beranda
            </a>
            <button type="button" class="error-button secondary" onclick="history.length > 1 ? history.back() : (window.location.href = '{{ url('/') }}')">
                Halaman Sebelumnya
            </button>
        </div>

        <p class="error-hint">@yield('hint')</p>
    </main>
</body>
</html>
