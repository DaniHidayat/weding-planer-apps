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
        <form method="POST" action="{{ route('admin.settings.donation-prompt.update') }}" class="admin-grid-form ad-tracking-form" style="margin-top: 1.5rem">
            @csrf
            @method('PUT')
            <label class="admin-checkbox ad-tracking-toggle">
                <input type="hidden" name="donation_prompt_enabled" value="0">
                <input type="checkbox" name="donation_prompt_enabled" value="1" @checked(old('donation_prompt_enabled', $donationPromptEnabled))>
                <span>Tampilkan modal ajakan donasi di dashboard customer</span>
            </label>
            <p class="ad-tracking-note">Jika dinonaktifkan, modal tidak muncul kepada customer. Pengaturan ini tidak memengaruhi administrator.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan modal</button>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Promo gratis special launching</h2>
        <p class="page-subtitle">Atur tanggal dan jam berakhirnya promo. Countdown dan keterangan paket di landing page mengikuti waktu ini. Zona waktu aplikasi: {{ config('app.timezone') }}. Kosongkan batas waktu untuk membiarkan promo tetap aktif tanpa countdown.</p>
        <form method="POST" action="{{ route('admin.settings.promotion.update') }}" class="admin-inline-form">
            @csrf
            @method('PUT')
            <label for="promotion-ends-at">Batas promo gratis
                <input id="promotion-ends-at" name="promotion_ends_at" type="datetime-local" value="{{ old('promotion_ends_at', $promotionEndsAt) }}">
                @error('promotion_ends_at')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <button class="button button-primary" type="submit">Simpan batas promo</button>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Kontak Wedding Organizer</h2>
        <p class="page-subtitle">Kontak ini dipakai pada form WO dan balasan otomatis. Email dan nama penanda tangan wajib diisi; WhatsApp opsional dan tombolnya hanya tampil jika nomor valid diisi. Email notifikasi internal akan dikirim ke alamat notifikasi, atau ke email kontak jika dikosongkan.</p>
        <form method="POST" action="{{ route('admin.settings.wedding-organizer.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label>Nama penanda tangan
                <input name="organizer_contact_name" type="text" maxlength="120" value="{{ old('organizer_contact_name', $organizerContact['name']) }}" required>
                @error('organizer_contact_name')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label>Email kontak / Reply-To
                <input name="organizer_contact_email" type="email" maxlength="254" value="{{ old('organizer_contact_email', $organizerContact['email']) }}" required>
                @error('organizer_contact_email')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label>Nomor WhatsApp <span class="muted">(opsional)</span>
                <input name="organizer_whatsapp_number" type="tel" maxlength="32" value="{{ old('organizer_whatsapp_number', $organizerContact['whatsapp']) }}" placeholder="+62812...">
                @error('organizer_whatsapp_number')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label>Email notifikasi internal <span class="muted">(opsional)</span>
                <input name="organizer_notification_email" type="email" maxlength="254" value="{{ old('organizer_notification_email', $organizerContact['notificationEmail']) }}" placeholder="Kosongkan untuk memakai email kontak">
                @error('organizer_notification_email')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <p class="ad-tracking-note">Balasan otomatis memakai MAIL_FROM_ADDRESS dan MAIL_FROM_NAME dari konfigurasi server. Atur MAIL_MAILER dan kredensial SMTP domain di file .env server; jangan masukkan kredensial mail di pengaturan Admin. Email kontak di atas menjadi Reply-To.</p>
            <button class="button button-primary" type="submit">Simpan kontak WO</button>
        </form>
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
        <p class="page-subtitle">Iklan responsif ditampilkan di antara bagian cara kerja dan demo aplikasi pada landing page, serta satu di bagian bawah dashboard customer. Area kerja lain, halaman autentikasi, dan admin tetap bebas iklan.</p>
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
