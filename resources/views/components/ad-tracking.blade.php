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
        <section class="ad-consent-banner" id="ad-consent-banner" aria-labelledby="ad-consent-title" hidden>
            <div class="ad-consent-copy">
                <h2 id="ad-consent-title">Pilihan privasi</h2>
                <p>Dengan mengizinkan, kunjungan, pendaftaran, dan login dapat diukur oleh Meta, TikTok, dan Google Ads; unit iklan Google AdSense juga dapat dimuat. Semuanya hanya aktif setelah persetujuan, dan pilihan bisa diubah kapan saja.</p>
                <p class="ad-consent-warning" data-ad-consent-warning role="status" hidden>Browser tidak dapat menyimpan pilihan privasi, jadi pelacakan dan iklan tetap dinonaktifkan.</p>
            </div>
            <div class="ad-consent-actions">
                <button type="button" class="ad-consent-button ad-consent-reject" data-ad-consent="reject">Tolak</button>
                <button type="button" class="ad-consent-button ad-consent-accept" data-ad-consent="accept">Izinkan</button>
            </div>
        </section>
        <button type="button" class="ad-consent-settings" id="ad-consent-settings" data-ad-consent="settings" aria-controls="ad-consent-banner" hidden>Pengaturan privasi</button>
    </div>
    <script defer src="{{ asset('js/ad-tracking.js') }}?v={{ filemtime(public_path('js/ad-tracking.js')) }}"></script>
@endif
