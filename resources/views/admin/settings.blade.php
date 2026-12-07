@extends('layouts.admin', ['pageTitle' => 'Pengaturan situs'])

@section('content')
    <x-page-heading title="Pengaturan situs" subtitle="Kelola tautan donasi, pixel iklan, dan penempatan AdSense." />
    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Tujuan donasi</h2>
        <p class="page-subtitle">Gunakan alamat HTTPS untuk halaman donasi atau pembayaran. Perubahan langsung dipakai oleh popup di dashboard.</p>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="admin-inline-form">
            @csrf
            @method('PUT')
            <label for="donation-url">URL donasi
                <input id="donation-url" name="donation_url" type="url" value="{{ old('donation_url', $donationUrl) }}" placeholder="https://..." required>
            </label>
            <button class="button button-primary" type="submit">Simpan tautan</button>
        </form>
        <a class="text-button" href="{{ $donationUrl }}" target="_blank" rel="noopener noreferrer">Buka link saat ini ↗</a>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">AI Assistant</h2>
        <p class="page-subtitle">Izinkan customer memperbarui timeline dan mencatat pembayaran melalui percakapan dengan pratinjau dan konfirmasi.</p>
        <form method="POST" action="{{ route('admin.settings.ai-assistant.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label class="admin-checkbox ad-tracking-toggle">
                <input type="hidden" name="ai_assistant_enabled" value="0">
                <input type="checkbox" name="ai_assistant_enabled" value="1" @checked(old('ai_assistant_enabled', $aiAssistantEnabled))>
                <span>Aktifkan AI Assistant untuk customer</span>
            </label>
            <p class="ad-tracking-note">Saat dinonaktifkan, tombol AI Assistant tidak ditampilkan dan endpoint preview serta eksekusi menolak permintaan baru.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan AI Assistant</button>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Pixel iklan</h2>
        <p class="page-subtitle">SDK Meta, TikTok, dan Google Ads hanya dimuat setelah pengunjung memberi persetujuan. Halaman admin tidak dilacak; event pendaftaran dan login tidak mengirimkan data pribadi.</p>
        <form method="POST" action="{{ route('admin.settings.ad-tracking.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label class="admin-checkbox ad-tracking-toggle">
                <input type="hidden" name="ad_tracking_enabled" value="0">
                <input type="checkbox" name="ad_tracking_enabled" value="1" @checked(old('ad_tracking_enabled', $adTracking['enabled']))>
                <span>Aktifkan pixel setelah pengunjung menyetujui</span>
            </label>
            <label>Meta Pixel ID
                <input name="meta_pixel_id" type="text" inputmode="numeric" maxlength="20" value="{{ old('meta_pixel_id', $adTracking['meta_pixel_id']) }}" placeholder="123456789012345">
            </label>
            <label>TikTok Pixel ID
                <input name="tiktok_pixel_id" type="text" maxlength="32" value="{{ old('tiktok_pixel_id', $adTracking['tiktok_pixel_id']) }}" placeholder="C1234567890123456789">
            </label>
            <label>Google Ads Conversion ID
                <input name="google_ads_conversion_id" type="text" maxlength="23" value="{{ old('google_ads_conversion_id', $adTracking['google_ads_conversion_id']) }}" placeholder="AW-123456789">
            </label>
            <label>Google Ads Conversion Label
                <input name="google_ads_conversion_label" type="text" maxlength="128" value="{{ old('google_ads_conversion_label', $adTracking['google_ads_conversion_label']) }}" placeholder="AbCdEfGhIjKlMnOp">
            </label>
            <p class="ad-tracking-note">PageView dicatat di halaman publik dan autentikasi. Pendaftaran mengirim CompleteRegistration, sedangkan login mengirim Login. Isi ID dan label Google Ads bersamaan.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan pixel</button>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Google AdSense</h2>
        <p class="page-subtitle">Iklan responsif ditampilkan maksimal satu unit di bagian bawah landing page dan satu di bagian bawah dashboard customer. Area kerja lain, halaman autentikasi, dan admin tetap bebas iklan.</p>
        <form method="POST" action="{{ route('admin.settings.adsense.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label class="admin-checkbox ad-tracking-toggle">
                <input type="hidden" name="adsense_enabled" value="0">
                <input type="checkbox" name="adsense_enabled" value="1" @checked(old('adsense_enabled', $adSense['enabled']))>
                <span>Aktifkan unit AdSense setelah persetujuan pengunjung</span>
            </label>
            <label>Publisher ID
                <input name="adsense_publisher_id" type="text" maxlength="23" value="{{ old('adsense_publisher_id', $adSense['publisher_id']) }}" placeholder="ca-pub-1234567890123456">
            </label>
            <label>ID slot landing page
                <input name="adsense_landing_slot_id" type="text" inputmode="numeric" maxlength="20" value="{{ old('adsense_landing_slot_id', $adSense['landing_slot_id']) }}" placeholder="1234567890">
            </label>
            <label>ID slot dashboard customer
                <input name="adsense_dashboard_slot_id" type="text" inputmode="numeric" maxlength="20" value="{{ old('adsense_dashboard_slot_id', $adSense['dashboard_slot_id']) }}" placeholder="0987654321">
            </label>
            <p class="ad-tracking-note">Buat dua unit Display responsif terpisah di AdSense, lalu masukkan ID-nya di sini. Iklan baru tampil jika konfigurasi aktif dan pengunjung memilih “Izinkan”. Untuk pengunjung di EEA, Inggris, dan Swiss, siapkan Google-certified CMP sesuai persyaratan AdSense.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan AdSense</button>
        </form>
    </section>
@endsection
