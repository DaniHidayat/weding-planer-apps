<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $invitationData['palette']['bg'] ?? '#f7f5ef' }}">
    <title>{{ $invitationData['meta']['title'] }}</title>
    <meta name="description" content="{{ $invitationData['meta']['description'] }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Bismillah Wedding Planner">
    <meta property="og:title" content="{{ $invitationData['meta']['title'] }}">
    <meta property="og:description" content="{{ $invitationData['meta']['description'] }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $invitationData['meta']['title'] }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $invitationData['meta']['title'] }}">
    <meta name="twitter:description" content="{{ $invitationData['meta']['description'] }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="canonical" href="{{ $canonical }}">
    @vite(['resources/js/invitation/main.ts'])
</head>
<body>
    <div id="invitation-app"></div>
    <script id="invitation-data" type="application/json">{!! json_encode($invitationData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</body>
</html>
