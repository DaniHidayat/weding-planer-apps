@php($hasAdPixels = $adTracking['enabled'] && ($adTracking['meta_pixel_id'] || $adTracking['tiktok_pixel_id'] || $adTracking['google_ads_conversion_id']))
@php($defaultHasAdSense = $adSense['enabled'] && $adSense['publisher_id'] && ($adSense['landing_slot_id'] || $adSense['dashboard_slot_id']))
@php($hasAdSense = $hasAdSensePlacement ?? $defaultHasAdSense)
@if ($hasAdPixels || $hasAdSense)
    <div
        id="ad-tracking-root"
        data-pixels-enabled="{{ $adTracking['enabled'] ? 'true' : 'false' }}"
        data-meta-pixel-id="{{ $adTracking['enabled'] ? $adTracking['meta_pixel_id'] : '' }}"
        data-tiktok-pixel-id="{{ $adTracking['enabled'] ? $adTracking['tiktok_pixel_id'] : '' }}"
        data-google-ads-conversion-id="{{ $adTracking['enabled'] ? $adTracking['google_ads_conversion_id'] : '' }}"
        data-google-ads-conversion-label="{{ $adTracking['enabled'] ? $adTracking['google_ads_conversion_label'] : '' }}"
        data-adsense-enabled="{{ $hasAdSense ? 'true' : 'false' }}"
        data-adsense-publisher-id="{{ $adSense['publisher_id'] }}"
        data-event="{{ session('ad_tracking_event', '') }}"
        data-track-pageview="{{ $trackPageView ? 'true' : 'false' }}"
    >
    </div>
    <script defer src="{{ asset('js/ad-tracking.js') }}?v={{ filemtime(public_path('js/ad-tracking.js')) }}"></script>
@endif
