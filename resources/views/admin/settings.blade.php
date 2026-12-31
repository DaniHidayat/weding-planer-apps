@extends('layouts.admin', ['pageTitle' => 'Pengaturan situs'])

@section('content')
    <x-page-heading title="Pengaturan situs" subtitle="Kelola tautan donasi, pixel iklan, dan penempatan AdSense." />
    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Warna aplikasi</h2>
        <p class="page-subtitle">Pilih palet warna yang dipakai di landing page, dashboard customer, halaman masuk, dan panel admin. Perubahan langsung berlaku untuk semua pengunjung.</p>
        <form method="POST" action="{{ route('admin.settings.app-theme.update') }}" class="app-theme-form">
            @csrf
            @method('PUT')
            <div class="app-theme-grid">
                @foreach ($appThemes as $key => $theme)
                    <label class="app-theme-card">
                        <span class="app-theme-card-head">
                            <input type="radio" name="app_theme" value="{{ $key }}" @checked(old('app_theme', $currentAppTheme) === $key)>
                            <span>
                                <strong>{{ $theme['label'] }}</strong>
                                <small>{{ $theme['description'] }}</small>
                            </span>
                        </span>
                        <span class="app-theme-swatches" aria-hidden="true">
                            @foreach ($theme['palette']['primary'] as $shade => $hex)
                                <span class="app-theme-swatch" style="background: {{ $hex }}"></span>
                            @endforeach
                            @foreach ($theme['palette']['accent'] as $accent)
                                <span class="app-theme-swatch" style="background: {{ $accent['hex'] }}"></span>
                            @endforeach
                        </span>
                        <span class="app-theme-palette">
                            <span class="app-theme-group-title">{{ $theme['primary_label'] }}</span>
                            <span class="app-theme-color-list">
                                @foreach ($theme['palette']['primary'] as $shade => $hex)
                                    <span class="app-theme-color"><span class="app-theme-color-dot" style="background: {{ $hex }}"></span>{{ $shade }} <code>{{ $hex }}</code></span>
                                @endforeach
                            </span>
                            <span class="app-theme-group-title">Aksen</span>
                            <span class="app-theme-color-list">
                                @foreach ($theme['palette']['accent'] as $accent)
                                    <span class="app-theme-color"><span class="app-theme-color-dot" style="background: {{ $accent['hex'] }}"></span>{{ $accent['name'] }} <code>{{ $accent['hex'] }}</code></span>
                                @endforeach
                            </span>
                            <span class="app-theme-group-title">Netral</span>
                            <span class="app-theme-color-list">
                                @foreach ($theme['palette']['neutral'] as $neutral)
                                    <span class="app-theme-color"><span class="app-theme-color-dot" style="background: {{ $neutral['hex'] }}"></span>{{ $neutral['name'] }} <code>{{ $neutral['hex'] }}</code></span>
                                @endforeach
                            </span>
                            <span class="app-theme-group-title">Status</span>
                            <span class="app-theme-color-list">
                                @foreach ($theme['palette']['status'] as $status)
                                    <span class="app-theme-color"><span class="app-theme-color-dot" style="background: {{ $status['hex'] }}"></span>{{ $status['name'] }} <code>{{ $status['hex'] }}</code></span>
                                @endforeach
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('app_theme')
                <small class="error" role="alert">{{ $message }}</small>
            @enderror
            <button class="button button-primary" type="submit" style="margin-top: 1rem">Simpan warna aplikasi</button>
        </form>
    </section>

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
        <h2 class="section-title">Laporan Pernikahan PDF Premium</h2>
        <p class="page-subtitle">Pengaturan ini tampil di halaman Laporan untuk customer non-Premium. Harga dan nomor WhatsApp diambil dari sini tanpa perlu deploy. Jika harga belum diisi (atau 0), halaman menampilkan "Segera hadir" dan menyembunyikan instruksi serta tombol WhatsApp.</p>
        <form method="POST" action="{{ route('admin.settings.pro-report.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label>Harga Premium (Rupiah)
                <input name="pro_report_price" type="text" inputmode="numeric" maxlength="10" value="{{ old('pro_report_price', $proReportSettings['price'] > 0 ? (string) $proReportSettings['price'] : '') }}" placeholder="99000">
                <small>Isi angka tanpa titik atau Rp, contoh 99000. Kosongkan atau isi 0 untuk status "Segera hadir".</small>
                @error('pro_report_price')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label>Nomor WhatsApp konfirmasi
                <input name="pro_report_whatsapp_number" type="tel" maxlength="32" value="{{ old('pro_report_whatsapp_number', $proReportSettings['whatsapp_number']) }}" placeholder="+62812...">
                <small>Nomor tujuan tombol konfirmasi. Format 08..., 62..., atau +62... didukung.</small>
                @error('pro_report_whatsapp_number')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label class="admin-full-width">Instruksi pembayaran
                <textarea name="pro_report_payment_instructions" rows="4" maxlength="2000" placeholder="Contoh: Transfer ke BCA 1234567890 a.n. ... lalu kirim bukti via WhatsApp.">{{ old('pro_report_payment_instructions', $proReportSettings['payment_instructions']) }}</textarea>
                <small>Tampil apa adanya sebagai teks (baris baru dipertahankan), tanpa HTML.</small>
                @error('pro_report_payment_instructions')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <div class="admin-full-width">
                <button class="button button-primary" type="submit">Simpan pengaturan Laporan Premium</button>
            </div>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Pembayaran Otomatis (Midtrans)</h2>
        <p class="page-subtitle">Aktifkan pembayaran Premium otomatis lewat Midtrans Snap. Harga diambil dari Harga Premium di atas (minimal Rp 1.000). Server Key disimpan terenkripsi dan tidak pernah ditampilkan utuh; biarkan kosong jika tidak ingin mengubahnya. Jika mode diganti, kedua key wajib diisi ulang untuk mode baru.</p>
        <form method="POST" action="{{ route('admin.settings.midtrans.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label>Mode Midtrans
                <select name="midtrans_mode" id="midtrans-mode" data-stored-mode="{{ $midtransSettings['mode'] }}">
                    <option value="sandbox" @selected(old('midtrans_mode', $midtransSettings['mode']) === 'sandbox')>Sandbox (uji coba)</option>
                    <option value="production" @selected(old('midtrans_mode', $midtransSettings['mode']) === 'production')>Production (pembayaran asli)</option>
                </select>
                <small>Default sandbox. Ganti ke production hanya setelah key production siap.</small>
                @error('midtrans_mode')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label>Client Key
                <input name="midtrans_client_key" id="midtrans-client-key" type="text" maxlength="255" autocomplete="off" value="{{ old('midtrans_client_key', $midtransSettings['client_key']) }}" placeholder="SB-Mid-client-...">
                <small>Client Key boleh dikirim ke browser customer saat Snap dimuat. Kosongkan untuk menghapus key saat mode tidak diubah.</small>
                @error('midtrans_client_key')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label class="admin-full-width">Server Key
                <input name="midtrans_server_key" id="midtrans-server-key" type="password" maxlength="255" autocomplete="new-password" value="" placeholder="{{ $midtransSettings['server_key_set'] ? ($midtransSettings['server_key_readable'] ? 'Tersimpan, 4 karakter terakhir: '.$midtransSettings['server_key_last_four'].' (kosongkan jika tidak diubah)' : 'Tersimpan tetapi gagal didekripsi, isi ulang') : 'Belum diisi' }}">
                <small>
                    @if ($midtransSettings['server_key_set'] && $midtransSettings['server_key_readable'])
                        Server Key tersimpan terenkripsi (4 karakter terakhir: {{ $midtransSettings['server_key_last_four'] }}). Biarkan kosong untuk mempertahankan key saat ini.
                    @elseif ($midtransSettings['server_key_set'])
                        Server Key tersimpan tetapi gagal didekripsi. Isi ulang Server Key agar pembayaran dapat aktif.
                    @else
                        Server Key belum diisi. Key disimpan terenkripsi dan tidak pernah dikirim ke browser.
                    @endif
                </small>
                @error('midtrans_server_key')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <label class="admin-checkbox ad-tracking-toggle">
                <input type="hidden" name="midtrans_payment_enabled" value="0">
                <input type="checkbox" name="midtrans_payment_enabled" value="1" @checked(old('midtrans_payment_enabled', $midtransSettings['payment_enabled']))>
                <span>Aktifkan pembayaran Premium otomatis</span>
            </label>
            @error('midtrans_payment_enabled')
                <p class="error admin-full-width" role="alert">{{ $message }}</p>
            @enderror
            <p class="ad-tracking-note">
                Status konfigurasi: {{ $midtransSettings['configured'] ? 'key lengkap dan dapat didekripsi' : 'key belum lengkap atau tidak dapat didekripsi' }}.
                Tombol beli hanya tampil jika pembayaran aktif, key lengkap, dan Harga Premium minimal Rp 1.000.
            </p>
            <div class="admin-full-width">
                <button class="button button-primary" type="submit">Simpan pengaturan Midtrans</button>
            </div>
        </form>
        <script>
            (() => {
                const modeSelect = document.getElementById('midtrans-mode');
                const serverKeyInput = document.getElementById('midtrans-server-key');
                const clientKeyInput = document.getElementById('midtrans-client-key');
                if (!(modeSelect instanceof HTMLSelectElement)
                    || !(serverKeyInput instanceof HTMLInputElement)
                    || !(clientKeyInput instanceof HTMLInputElement)) {
                    return;
                }

                const storedMode = modeSelect.dataset.storedMode ?? '';
                const originalClientKey = clientKeyInput.value;
                const syncModeFields = () => {
                    if (modeSelect.value !== storedMode) {
                        serverKeyInput.value = '';
                        clientKeyInput.value = '';
                    } else if (clientKeyInput.value === '') {
                        clientKeyInput.value = originalClientKey;
                    }
                };

                modeSelect.addEventListener('change', syncModeFields);
                syncModeFields();
            })();
        </script>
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
        <p class="page-subtitle">Iklan responsif ditampilkan di antara bagian cara kerja dan demo aplikasi pada landing page, serta satu unit di bagian bawah setiap halaman workspace customer (dashboard, timeline, anggaran, dan halaman planner lainnya). Halaman autentikasi dan admin tetap bebas iklan.</p>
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
            <label>ID slot halaman customer
                <input name="adsense_dashboard_slot_id" type="text" inputmode="numeric" maxlength="20" value="{{ old('adsense_dashboard_slot_id', $adSense['dashboard_slot_id']) }}" placeholder="0987654321">
            </label>
            <p class="ad-tracking-note">Buat dua unit Display responsif terpisah di AdSense (satu untuk landing page, satu untuk halaman customer), lalu masukkan ID-nya di sini. Iklan tampil otomatis saat konfigurasi aktif dan unit sudah terisi. Untuk pengunjung di EEA, Inggris, dan Swiss, siapkan Google-certified CMP sesuai persyaratan AdSense.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan AdSense</button>
        </form>
    </section>

    <section class="card card-pad admin-form-card">
        <h2 class="section-title">Push Notification (Firebase)</h2>
        <p class="page-subtitle">Isi konfigurasi Firebase di sini untuk mengaktifkan pengiriman push notification ke perangkat customer. Pengiriman memakai FCM HTTP v1 (disarankan, lewat Service Account JSON) atau legacy Server Key. Konfigurasi web dipakai customer untuk mendaftarkan token perangkat dari browser.</p>
        <form method="POST" action="{{ route('admin.settings.firebase.update') }}" class="admin-grid-form ad-tracking-form">
            @csrf
            @method('PUT')
            <label>Firebase API Key
                <input name="firebase_api_key" type="text" maxlength="255" value="{{ old('firebase_api_key', $firebaseSettings['api_key']) }}" placeholder="AIza...">
            </label>
            <label>Firebase Auth Domain
                <input name="firebase_auth_domain" type="text" maxlength="255" value="{{ old('firebase_auth_domain', $firebaseSettings['auth_domain']) }}" placeholder="project-id.firebaseapp.com">
            </label>
            <label>Firebase Project ID
                <input name="firebase_project_id" type="text" maxlength="255" value="{{ old('firebase_project_id', $firebaseSettings['project_id']) }}" placeholder="project-id">
            </label>
            <label>Messaging Sender ID
                <input name="firebase_messaging_sender_id" type="text" maxlength="255" value="{{ old('firebase_messaging_sender_id', $firebaseSettings['messaging_sender_id']) }}" placeholder="123456789012">
            </label>
            <label>Firebase App ID
                <input name="firebase_app_id" type="text" maxlength="255" value="{{ old('firebase_app_id', $firebaseSettings['app_id']) }}" placeholder="1:123456789012:web:abc123">
            </label>
            <label>VAPID Key (Web Push Certificate)
                <input name="firebase_vapid_key" type="text" maxlength="255" value="{{ old('firebase_vapid_key', $firebaseSettings['vapid_key']) }}" placeholder="B...">
            </label>
            <label>Legacy Server Key <span class="muted">(opsional)</span>
                <input name="firebase_server_key" type="text" maxlength="255" value="{{ old('firebase_server_key', $firebaseSettings['server_key']) }}" placeholder="AAAA...">
            </label>
            <label style="grid-column: 1 / -1">Service Account JSON <span class="muted">(disarankan untuk FCM HTTP v1)</span>
                <textarea name="firebase_service_account_json" rows="6" style="width: 100%" placeholder='{"type":"service_account","project_id":"...","client_email":"...","private_key":"-----BEGIN PRIVATE KEY-----\n..."}'>{{ old('firebase_service_account_json', $firebaseSettings['service_account_json']) }}</textarea>
                @error('firebase_service_account_json')
                    <small class="error" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <p class="ad-tracking-note">Ambil Service Account JSON dari Firebase Console → Project settings → Service accounts → Generate new private key. Untuk web push, isi API Key, Auth Domain, Project ID, Messaging Sender ID, App ID, dan VAPID Key dari Firebase Console → Project settings → General → Your apps.</p>
            <button class="button button-primary" type="submit">Simpan pengaturan Firebase</button>
        </form>
    </section>
@endsection
