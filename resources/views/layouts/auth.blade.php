<!doctype html>
<html lang="id" data-app-theme="{{ \App\Support\AppTheme::currentKey() }}">
@php($supportsAdTracking = request()->routeIs('login', 'register', 'verification.notice'))
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $title ?? 'Bismillah Nikah' }}</title>
    <style>
        :root{font-family:Arial,sans-serif;color:#25352e;background:#f7f8f4}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px}.panel{width:min(440px,100%);padding:30px;border:1px solid #e8ece5;border-radius:16px;background:#fff;box-shadow:0 12px 40px #25352e0b}.brand{margin-bottom:24px;color:#4b6654;font-size:12px;font-weight:700;letter-spacing:1.4px}.brand strong{display:block;margin-bottom:5px;font:600 25px Georgia,serif;letter-spacing:0}.eyebrow{margin-bottom:8px;color:#718b78;font-size:10px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase}h1{margin:0 0 8px;font:600 26px Georgia,serif}p{color:#829087;font-size:13px;line-height:1.6}.field{display:grid;gap:6px;margin:14px 0}        .field label{font-size:12px;font-weight:600}.field input,.field select{width:100%;height:42px;padding:0 11px;border:1px solid #e4e9e2;border-radius:8px;background:white;font:inherit}.button{display:flex;width:100%;min-height:42px;align-items:center;justify-content:center;margin-top:12px;border:0;border-radius:8px;background:#4b6654;color:white;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer}.button.secondary{border:1px solid #e5e9e3;background:white;color:#4b6654}.footer{margin-top:20px;color:#879289;font-size:12px;text-align:center}.footer a{color:#4b6654;font-weight:700}.error{margin:6px 0;color:#a75f59;font-size:12px}.status{padding:10px;border-radius:8px;background:#edf3ed;color:#4b6654;font-size:12px}
        .currency-input-wrap{display:flex;width:100%;min-width:0;min-height:42px;align-items:center;border:1px solid #e4e9e2;border-radius:8px;background:#fff;color:#25352e}.currency-input-wrap:focus-within{border-color:#718b78;box-shadow:0 0 0 3px rgba(113,139,120,.12)}.currency-input-prefix{flex:0 0 auto;padding-left:11px;color:#78847b;font-size:13px;font-weight:600}.field .currency-input-wrap input{width:100%;min-width:0;height:40px;padding:0 11px 0 6px;border:0;border-radius:inherit;outline:0;background:transparent;box-shadow:none}
        .password-input{position:relative}.password-input input{padding-right:44px}.password-toggle{position:absolute;top:50%;right:7px;display:grid;width:30px;height:30px;place-items:center;transform:translateY(-50%);border:0;border-radius:6px;background:transparent;color:#718b78;cursor:pointer}.password-toggle:hover{background:#f4f6f1;color:#4b6654}.password-toggle:focus-visible{outline:3px solid rgba(113,139,120,.35);outline-offset:1px}.password-toggle svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round}.password-toggle svg[hidden]{display:none}
        .google-button{gap:10px}.google-mark{width:18px;height:18px;flex:0 0 18px}
        .city-combobox{position:relative}.city-combobox-options{position:absolute;top:calc(100% + 6px);right:0;left:0;z-index:20;display:grid;max-height:min(250px,36vh);gap:3px;overflow-y:auto;padding:6px;border:1px solid #e4e9e2;border-radius:8px;background:#fff;box-shadow:0 12px 30px rgba(37,53,46,.14)}.city-combobox-options[hidden],.city-combobox-option[hidden],.city-combobox-message[hidden]{display:none}.city-combobox-option{display:flex;width:100%;min-height:38px;align-items:center;padding:8px 10px;border:0;border-radius:7px;background:transparent;color:#25352e;cursor:pointer;font-size:12px;text-align:left}.city-combobox-option:hover,.city-combobox-option[aria-selected=true]{background:#edf3ed;color:#4b6654;font-weight:700}.city-combobox-message{margin:0;padding:11px 9px;color:#829087;font-size:11px;text-align:center}
        .button-loading-spinner{width:15px;height:15px;flex:0 0 15px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:button-loading-spin .7s linear infinite}.button.secondary .button-loading-spinner{border-color:rgba(75,102,84,.25);border-top-color:#4b6654}.button-loading-spinner[hidden]{display:none}@keyframes button-loading-spin{to{transform:rotate(360deg)}}
        .otp-resend-countdown{display:block;margin-top:8px;color:#829087;font-size:11px;text-align:center}
        .panel-account-password{width:min(520px,100%);padding:clamp(24px,6vw,38px);border-radius:22px;box-shadow:0 24px 70px rgba(37,53,46,.09)}
        .account-password-page .security-mark{display:grid;width:48px;height:48px;place-items:center;margin:0 0 20px;border:1px solid #e6ece4;border-radius:16px;background:#f2f6f0;color:#4b6654}
        .account-password-page .security-mark svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .account-password-page .eyebrow{margin-bottom:9px}
        .account-password-page h1{font-size:clamp(25px,6vw,31px);line-height:1.2}
        .account-password-page .intro{margin:0 0 22px}
        .account-password-page .first-login-note{display:flex;gap:11px;margin:20px 0;padding:13px 14px;border:1px solid #e5ece2;border-radius:12px;background:#f7faf6;color:#536b59;font-size:12px;line-height:1.55}
        .account-password-page .first-login-note strong{display:block;margin-bottom:2px;color:#385341}
        .account-password-page .note-mark{display:grid;width:22px;height:22px;flex:0 0 22px;place-items:center;border-radius:50%;background:#e8f0e5;font-size:13px;font-weight:700}
        .account-password-page form{margin-top:20px}
        .account-password-page .field{gap:7px;margin:16px 0}
        .account-password-page .field label{color:#39483e}
        .account-password-page .field input{height:46px;border-radius:10px}
        .account-password-page .field input:focus{border-color:#718b78;outline:3px solid rgba(113,139,120,.12)}
        .account-password-page .password-guidance{margin:5px 0 18px;padding:13px 15px;border-radius:12px;background:#f8f9f6;color:#728076;font-size:11px;line-height:1.7}
        .account-password-page .password-guidance strong{display:block;margin-bottom:3px;color:#4d6253;font-size:12px}
        .account-password-page .button{min-height:46px;margin-top:18px;border-radius:11px;transition:background .15s,transform .15s}
        .account-password-page .button:hover{transform:translateY(-1px);background:#3e5948}
        .account-password-page .footer{margin-top:22px}
        @media(max-width:480px){.panel-account-password{padding:24px 20px}.account-password-page .security-mark{width:44px;height:44px}}
    </style>
    @if (session('status') || $errors->any())
        <link rel="stylesheet" href="{{ asset('css/toast-alerts.css') }}?v={{ filemtime(public_path('css/toast-alerts.css')) }}">
    @endif
    @if ($supportsAdTracking)
        @include('components.ad-tracking-head')
    @endif
    @include('components.app-theme')
</head>
<body>
    <main class="panel @yield('panel-class')">
        <div class="brand"><strong>Bismillah Nikah</strong>WEDDING PLANNER</div>
        @yield('content')
    </main>
    @include('components.toast-alerts')
    @stack('scripts')
    <script src="{{ asset('js/form-loading.js') }}?v={{ filemtime(public_path('js/form-loading.js')) }}"></script>
    @if (session('status') || $errors->any())
        <script src="{{ asset('js/toast-alerts.js') }}?v={{ filemtime(public_path('js/toast-alerts.js')) }}"></script>
    @endif
    @if ($supportsAdTracking)
        @include('components.ad-tracking', ['trackPageView' => true, 'hasAdSensePlacement' => false])
    @endif
</body>
</html>
