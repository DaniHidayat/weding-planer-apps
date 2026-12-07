@php($hasAdPixels = $adTracking['enabled'] && ($adTracking['meta_pixel_id'] || $adTracking['tiktok_pixel_id'] || $adTracking['google_ads_conversion_id']))
@php($hasAdSense = $adSense['enabled'] && $adSense['publisher_id'] && ($adSense['landing_slot_id'] || $adSense['dashboard_slot_id']))
@if ($hasAdPixels || $hasAdSense)
    <link rel="stylesheet" href="{{ asset('css/ad-tracking.css') }}?v={{ filemtime(public_path('css/ad-tracking.css')) }}">
@endif
