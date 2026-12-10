# Fitur: Undangan Digital (Template Undangan Khas Indonesia)

Spesifikasi dan prompt implementasi untuk fitur **Undangan Digital** pada aplikasi **Wedding Planner (Bismillah Nikah)**.
Pengguna membuka tab baru **Undangan Digital** di halaman **Daftar Tamu** (`/guests`), memilih salah satu dari **10 template**, mengisi data pernikahan, mengunggah foto, menyesuaikan tampilan, lalu menerbitkan link undangan untuk dibagikan ke tamu (termasuk link personal per tamu).

> **Status:** Draft v0.1. **Fase ini GRATIS, tanpa proses pembayaran.** Struktur sudah disiapkan agar pembayaran mudah ditambahkan kemudian ([bagian 14](#14-gratis-sekarang-siap-berbayar-nanti)).
> **Stack:** Laravel + Vue 3 + Inertia.js v3 + MySQL 8 + Tailwind (lihat `README.md`, `MIGRASI_LARAVEL_VUE_INERTIA.md`, `FITUR_QR_CHECKIN_TAMU.md`).
> **File pendamping:** `templates.manifest.json` (katalog 10 template, siap dibaca seeder). Bagian bertanda ⚠️ perlu diverifikasi ke dokumentasi/versi terbaru sebelum dikode.

---

## Cara Memakai Dokumen Ini (untuk AI dan developer)

1. Taruh file di repo: `docs/FITUR_UNDANGAN_DIGITAL.md` dan `docs/templates.manifest.json`.
2. Tambahkan **Prompt T0** (bagian 18) ke `CLAUDE.md`.
3. Jalankan prompt **T1 sampai T8, satu per sesi**; review dan commit setiap tahap.
4. Pastikan `docs/README.md`, `docs/FITUR_QR_CHECKIN_TAMU.md` ikut tersedia sebagai konteks (fitur ini terhubung ke tabel `guests`, RSVP, dan tiket QR).

---

## Daftar Isi

1. [Ringkasan & Ruang Lingkup](#1-ringkasan--ruang-lingkup)
2. [Keputusan Desain Utama](#2-keputusan-desain-utama)
3. [Alur Pengguna](#3-alur-pengguna)
4. [UI di Halaman Daftar Tamu (Tab Baru)](#4-ui-di-halaman-daftar-tamu-tab-baru)
5. [Skema Konten Undangan](#5-skema-konten-undangan-json)
6. [Desain Database](#6-desain-database-mysql)
7. [Route & Endpoint](#7-route--endpoint)
8. [Arsitektur Template & Renderer](#8-arsitektur-template--renderer)
9. [Halaman Undangan Publik](#9-halaman-undangan-publik-sisi-tamu)
10. [Spesifikasi 10 Template](#10-spesifikasi-10-template)
11. [Konten & Budaya Indonesia](#11-konten--budaya-indonesia)
12. [Media, Musik & Penyimpanan](#12-media-musik--penyimpanan)
13. [Keamanan, Privasi & Moderasi](#13-keamanan-privasi--moderasi)
14. [Gratis Sekarang, Siap Berbayar Nanti](#14-gratis-sekarang-siap-berbayar-nanti)
15. [Performa & Aksesibilitas](#15-performa--aksesibilitas)
16. [Pengujian](#16-pengujian)
17. [Masalah Umum & Pertanyaan Terbuka & Roadmap](#17-masalah-umum-pertanyaan-terbuka--roadmap)
18. [Prompt AI untuk Implementasi](#18-prompt-ai-untuk-implementasi)

---

## 1. Ringkasan & Ruang Lingkup

| Item | Keterangan |
|---|---|
| **Tujuan** | Pengguna membuat undangan digital yang indah dan personal tanpa keahlian desain, langsung dari aplikasi perencanaan, tanpa pindah layanan. |
| **Nilai tambah** | Terhubung dengan modul lain: daftar tamu, RSVP otomatis masuk ke status tamu, link personal per tamu, dan **tiket QR** untuk check-in hari-H. |
| **Model bisnis (fase ini)** | Gratis selama peluncuran. Ada label "Gratis selama peluncuran". Footer kecil "Dibuat dengan Bismillah Wedding Planner" (bisa dimatikan pada paket berbayar kelak). |

### Ruang lingkup

| MVP (fase ini) | Fase berikutnya |
|---|---|
| Tab **Undangan Digital**, katalog 10 template, demo, wizard isi data, unggah foto, kustomisasi terbatas, preview real-time, publikasi, link personal per tamu, RSVP, ucapan, ekspor kalender, tombol bagikan WhatsApp, statistik dasar | Pembayaran, template premium, domain kustom, unggah musik sendiri, bahasa Inggris/Arab penuh, editor lanjutan, permintaan desain eksklusif (diproses manual), panel admin lengkap, template adat tambahan (Bugis, Betawi, Toraja, Dayak, dll.) |

### Di luar cakupan
Pembayaran, penjualan template oleh pihak ketiga (marketplace), pengeditan HTML/CSS bebas oleh pelanggan (alasan di bagian 2.3).

---

## 2. Keputusan Desain Utama

### 2.1 Tab di halaman Daftar Tamu
Halaman `/guests` mendapat navigasi tab: **Daftar Tamu** | **Undangan Digital**. Tiap tab punya **URL sendiri** (`/guests` dan `/guests/invitation`) sehingga bisa di-bookmark, tombol back berfungsi, dan state tidak hilang. Tab hanyalah komponen navigasi; kontennya halaman Inertia terpisah.

### 2.2 Halaman publik dirender dengan Blade + data JSON (bukan halaman Inertia penuh)
Link undangan dibuka tamu dari **WhatsApp**. Pratinjau link WhatsApp (judul, foto) dibaca dari **meta Open Graph pada HTML awal**; crawler WhatsApp **tidak menjalankan JavaScript**. Karena itu:
- Route publik `/u/{slug}` merender view Blade berisi meta OG (judul, deskripsi, gambar) dari server.
- Data undangan disematkan sebagai JSON aman (`Js::from()` / flag `JSON_HEX_*`), lalu **entry Vue terpisah yang ringan** (`resources/js/invitation/main.ts`) merender template.
- Tamu **tidak** memuat bundel dashboard (sidebar, grafik, dll.). Banyak tamu memakai HP murah dan jaringan lambat.
- Setiap template dimuat secara **dinamis (lazy)**, jadi tamu hanya mengunduh template yang dipakai.

### 2.3 Template = data + tema, bukan HTML bebas
Pelanggan **tidak** boleh menulis HTML/CSS/JS sendiri: risiko XSS, halaman rusak, dan sulit dirawat. Kustomisasi dibatasi pada **token desain** (warna, font, bagian tampil/urutan, ornamen, animasi). Hasilnya selalu rapi dan selalu lolos aturan kontras. Untuk kebutuhan desain eksklusif, sediakan tombol **"Ajukan desain khusus"** (diproses manual, fase 2).

### 2.4 Konten terpisah dari template
Data pernikahan (nama, acara, foto) disimpan **sekali** dan tidak terikat template. Pengguna bisa **ganti template tanpa mengisi ulang**.

### 2.5 Draf vs Terbit (snapshot)
Perubahan disimpan otomatis sebagai **draf**. Halaman publik hanya menampilkan **snapshot terbit**. Edit tidak langsung mengubah undangan yang sudah dibagikan sampai pengguna menekan **Terbitkan/Perbarui**.

### 2.6 Link personal per tamu
`/u/{slug}/{invite_token}`: menampilkan nama tamu pada cover, mengisi RSVP otomatis, dan membatasi jumlah orang sesuai undangan. Token terpisah dari `qr_token` (tiket), sehingga tiket bisa dicabut tanpa merusak link undangan.
Link umum `/u/{slug}` tetap ada. Parameter `?to=Nama` didukung sebagai cadangan (disanitasi, maks. 60 karakter, tampil sebagai teks biasa).

### 2.7 Siap berbayar
Semua pengecekan hak akses lewat satu service (`InvitationEntitlements`) yang saat ini selalu mengizinkan. Detail di bagian 14.

---

## 3. Alur Pengguna

```mermaid
flowchart TD
    A[Buka Daftar Tamu] --> B[Tab Undangan Digital]
    B --> C{Sudah punya undangan?}
    C -- Belum --> D[Katalog 10 template + filter]
    D --> E[Lihat demo di frame HP]
    E --> F[Pakai template ini]
    F --> G[Wizard: isi data]
    G --> G1[1 Mempelai & orang tua]
    G1 --> G2[2 Acara & lokasi]
    G2 --> G3[3 Foto & galeri]
    G3 --> G4[4 Cerita, ayat, hadiah]
    G4 --> G5[5 Kustomisasi tampilan & musik]
    G5 --> H[Preview real-time]
    H --> I[Terbitkan: pilih alamat link]
    I --> J[Dashboard undangan]
    C -- Sudah --> J
    J --> K[Bagikan: link umum / link personal per tamu via WhatsApp]
    K --> L[Tamu membuka undangan]
    L --> M[RSVP + ucapan]
    M --> N[Status tamu di Daftar Tamu otomatis terbarui]
    N --> O[Hari-H: tiket QR untuk check-in]
```

Prinsip alur:
- **Boleh berhenti dan lanjut kapan saja** (autosave).
- **Data yang sudah ada diisi otomatis**: nama mempelai dari profil pernikahan, tanggal dari pengaturan wedding, acara dari modul Rundown/Timeline bila ada.
- Pratinjau selalu terlihat saat mengedit.
- Mengganti template tidak menghapus isi.

---

## 4. UI di Halaman Daftar Tamu (Tab Baru)

### 4.1 Navigasi tab
Komponen `GuestsTabs.vue`: dua tab dengan ikon + teks, tab aktif jelas, lebar penuh di HP (bukan ikon saja). Badge kecil di tab Undangan Digital: `Draf` / `Terbit`.

### 4.2 Katalog template (`/guests/invitation`, belum punya undangan)

- Judul: "Undangan Digital" + subjudul "Pilih desain, isi data, bagikan link. **Gratis selama peluncuran**."
- **Filter**: Gaya (Minimalis, Elegan, Boho, Formal), Adat/Budaya (Jawa, Minang, Batak, Cirebon, Bali, Melayu, Islami), Warna (terang/gelap), dan pencarian nama.
- **Kartu template** (grid 1 kolom di HP, 2-3 kolom di desktop): gambar pratinjau, nama, tagline, tag, badge "Gratis", tombol **Lihat demo** dan **Pakai template**.
- **Demo**: layar penuh dengan bingkai HP di desktop; di HP layar penuh. Memakai **data contoh fiktif** ("Aisyah & Raka"), bisa digulir seperti undangan sungguhan, dengan tombol **Pakai template ini** menempel di bawah.
- Gambar pratinjau katalog dibuat otomatis dari demo (tangkapan layar lewat Playwright pada saat build/seed), bukan digambar manual.

### 4.3 Wizard pengisian (5 langkah + preview)

Pola layout: **desktop** dua kolom (form kiri, preview HP kanan, sticky). **HP**: form penuh dengan tombol mengambang **"Lihat preview"** yang membuka preview layar penuh. Progres langkah di atas, tombol **Simpan & lanjut** selalu terlihat, indikator "Tersimpan otomatis".

| Langkah | Isi | Validasi utama |
|---|---|---|
| **1. Mempelai** | Nama panggilan + nama lengkap (gelar opsional) kedua mempelai, anak ke-berapa, nama orang tua (opsional tampil), Alm./Almh. opsional, foto masing-masing (opsional), agama/gaya salam | Nama wajib; panjang maks. wajar; HTML dibuang |
| **2. Acara** | Daftar acara (Akad/Pemberkatan, Resepsi, + acara tambahan seperti Ngunduh Mantu, Tasyakuran, Siraman/Midodareni untuk Jawa dsb.): nama, tanggal, jam mulai-selesai, zona waktu (WIB/WITA/WIT), nama tempat, alamat, **tautan Google Maps**, catatan (dress code, parkir) | Tanggal valid; jam selesai > jam mulai; URL peta hanya `https` |
| **3. Foto** | Foto cover, foto pasangan, galeri (maks. 12), foto cerita; atur **titik fokus** tiap foto; teks alternatif opsional | Tipe/ukuran/jumlah (bagian 12) |
| **4. Cerita, ayat, hadiah** | Kata pembuka, kutipan/ayat (preset per agama, bisa diedit), cerita singkat (maks. 4 titik waktu), **amplop digital** (bank/e-wallet: nama bank, nomor, atas nama, tombol salin), alamat kirim kado (opsional), tautan live streaming (opsional), ucapan penutup | Nomor rekening hanya angka/spasi; URL `https` |
| **5. Tampilan** | Palet warna (3 varian bawaan + warna kustom dengan penjaga kontras), pasangan font (3 preset), tampilkan/sembunyikan dan urutkan bagian, ornamen on/off, level animasi (penuh/kurang/mati), musik (perpustakaan atau tanpa musik), pengaturan RSVP & ucapan | Warna kustom harus lolos kontras (bagian 8.4) |

### 4.4 Batas kustomisasi ("custom desain")

| Boleh | Tidak boleh |
|---|---|
| Ganti palet (varian + warna kustom terjaga kontras) | HTML/CSS/JS bebas |
| Ganti pasangan font dari daftar | Upload font sendiri (fase 2) |
| Atur bagian tampil/urutan (cover & penutup terkunci) | Menghapus watermark footer (kecuali paket berbayar kelak) |
| Ornamen on/off, level animasi | Mengubah struktur layout dasar template |
| Titik fokus foto, urutan galeri | Menyisipkan skrip pihak ketiga |
| Teks semua bagian | |

Tombol **Reset ke bawaan template** tersedia pada langkah 5. **Ajukan desain khusus** (fase 2) membuka formulir brief (referensi, warna, catatan) yang masuk ke tabel `invitation_custom_requests`.

### 4.5 Dashboard undangan (setelah dibuat)

- Status (Draf / Terbit / Dinonaktifkan), tautan undangan dengan tombol **Salin** dan **Buka**, tombol **Terbitkan/Perbarui** dan **Nonaktifkan**.
- Aksi: Edit, Ganti template, Pratinjau, Atur alamat link (selama belum dibagikan luas; perubahan alamat memperingatkan bahwa link lama mati).
- **Bagikan ke tamu**: daftar tamu dengan tombol **Kirim via WhatsApp** (memakai `wa.me` dan nomor yang sudah dinormalisasi `+62`, pesan berisi link personal). Penanda "sudah dikirim" per tamu dan filter "belum dikirim".
- Statistik ringan: jumlah kunjungan per hari, jumlah RSVP (hadir / tidak / ragu / belum), jumlah ucapan.
- **Kelola ucapan**: sembunyikan/hapus.
- Tautan ke **tiket QR** (modul check-in) dan penjelasan "tamu yang RSVP hadir akan melihat tiket QR di undangan".

### 4.6 UX umum

- Mobile-first, target sentuh ≥ 44 px, bottom sheet untuk dialog.
- Angka/harga memakai **angka lurus (lining numerals)**: `font-variant-numeric: lining-nums` (Tailwind `lining-nums`), karena font serif bergaya lama membuat angka 0 terlihat seperti huruf "o".
- Empty state ramah, skeleton loading, konfirmasi sebelum menerbitkan/menonaktifkan.
- Peringatan jujur bila data belum lengkap sebelum terbit (mis. belum ada tanggal atau lokasi acara).
- Ringkasan sebelum terbit: daftar bagian yang tampil dan yang masih kosong.

---

## 5. Skema Konten Undangan (JSON)

Konten disimpan pada kolom JSON `invitations.content` dan divalidasi dengan FormRequest/JSON Schema di server. Contoh (data fiktif):

```json
{
  "language": "id",
  "religion": "islam",
  "couple": {
    "groom": {
      "nickname": "Raka", "full_name": "Raka Pratama, S.T.",
      "child_order": "Putra pertama", "father": "Bapak Hendra Pratama", "mother": "Ibu Sari Wulandari",
      "father_deceased": false, "mother_deceased": false, "photo_asset_id": 101
    },
    "bride": {
      "nickname": "Aisyah", "full_name": "Aisyah Putri Lestari, S.Pd.",
      "child_order": "Putri kedua", "father": "Bapak Dedi Lestari", "mother": "Ibu Rini Handayani",
      "father_deceased": false, "mother_deceased": false, "photo_asset_id": 102
    },
    "show_parents": true,
    "order": "bride_first"
  },
  "opening": {
    "greeting": "Assalamu'alaikum Warahmatullahi Wabarakatuh",
    "text": "Dengan memohon rahmat dan ridho Allah SWT, kami bermaksud mengundang Bapak/Ibu/Saudara/i ...",
    "quote": { "text": "", "source": "QS. Ar-Rum: 21" }
  },
  "events": [
    {
      "key": "akad", "title": "Akad Nikah",
      "date": "2027-05-15", "start_time": "08:00", "end_time": "10:00", "timezone": "Asia/Jakarta",
      "venue": "Masjid Al-Hikmah", "address": "Jl. Contoh No. 1, Kota Contoh",
      "map_url": "https://maps.google.com/?q=...", "note": "Dress code: earth tone", "show_countdown": true
    },
    { "key": "resepsi", "title": "Resepsi", "date": "2027-05-15", "start_time": "11:00", "end_time": "14:00", "timezone": "Asia/Jakarta", "venue": "Gedung Contoh", "address": "...", "map_url": "https://..." }
  ],
  "story": [ { "date_label": "2021", "title": "Pertama bertemu", "text": "...", "photo_asset_id": 103 } ],
  "gallery_asset_ids": [104, 105, 106],
  "gift": {
    "enabled": true,
    "accounts": [ { "bank": "BCA", "number": "1234567890", "holder": "Raka Pratama" } ],
    "ewallets": [ { "name": "DANA", "number": "081234567890", "holder": "Aisyah Putri" } ],
    "shipping_address": ""
  },
  "livestream_url": "",
  "closing": { "text": "Merupakan kehormatan dan kebahagiaan bagi kami ...", "signature": "Kami yang berbahagia, Raka & Aisyah" },
  "rsvp": { "enabled": true, "deadline": "2027-05-08", "max_pax_public": 5, "ask_message": true },
  "wishes": { "enabled": true, "moderation": "after" }
}
```

Aturan validasi:
- Semua teks bebas di-**strip tag HTML**, dibatasi panjang (mis. nama ≤ 80, paragraf ≤ 600, ucapan ≤ 300), dan di-render sebagai teks biasa (tidak pernah `v-html`).
- URL: hanya `https://`; peta dan live streaming disaring (cukup `https`).
- Nomor rekening: hanya digit/spasi/tanda hubung. Jangan memakai nomor rekening untuk apa pun selain ditampilkan.
- Tanggal dan zona waktu divalidasi; `timezone` salah satu dari `Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`.
- Bagian yang kosong **tidak dirender** (mis. tidak ada cerita, bagian cerita hilang otomatis).

Pengaturan tampilan (`theme_overrides`) dan bagian (`section_config`):

```json
{
  "theme_overrides": { "palette": "Dusty Blue", "custom": { "primary": "#3F5F7F" }, "font_preset": "classic", "ornaments": true, "animation": "reduced" },
  "section_config": [
    { "key": "cover", "visible": true, "locked": true },
    { "key": "opening", "visible": true },
    { "key": "couple", "visible": true },
    { "key": "events", "visible": true },
    { "key": "countdown", "visible": true },
    { "key": "story", "visible": false },
    { "key": "gallery", "visible": true },
    { "key": "gift", "visible": true },
    { "key": "rsvp", "visible": true },
    { "key": "wishes", "visible": true },
    { "key": "closing", "visible": true, "locked": true }
  ]
}
```

---

## 6. Desain Database (MySQL)

Semua tabel milik pengguna memakai `wedding_id` dan global scope yang sama dengan modul lain.

### 6.1 `invitation_templates` (katalog, diisi seeder dari `templates.manifest.json`)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `slug` | string unique | `sage-minimalis`, dst. |
| `name`, `tagline`, `culture` | string | |
| `tags` | JSON | array |
| `manifest` | JSON | fonts, cover_variant, ornament, supported_sections, palettes |
| `preview_path` | string nullable | tangkapan layar katalog |
| `price_idr` | unsignedInteger default 0 | siap berbayar; **0 sekarang** |
| `is_active` | boolean | |
| `version` | unsignedSmallInteger | naikkan bila tampilan berubah |
| `sort_order` | smallInteger | |

### 6.2 `invitations`

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `wedding_id` | FK | **MVP: satu undangan aktif per wedding** (unique parsial lewat aturan aplikasi) |
| `template_id` | FK | |
| `slug` | string(40) unique | alamat publik; aturan bagian 7.3 |
| `status` | string | `draft` / `published` / `unpublished` / `suspended` |
| `content` | JSON | bagian 5 |
| `theme_overrides` | JSON | |
| `section_config` | JSON | |
| `settings` | JSON | rsvp, wishes, branding, noindex, dll. |
| `music` | JSON nullable | `{ "track_id": 3 }` atau `null` |
| `published_snapshot` | JSON nullable | salinan konten + tema + peta aset saat terbit |
| `published_at`, `unpublished_at` | timestamp nullable | |
| `plan` | string default `free` | siap berbayar |
| `expires_at` | timestamp nullable | untuk kebijakan masa aktif kelak |
| `og_asset_id` | FK nullable | gambar pratinjau WhatsApp |
| `timestamps`, `deleted_at` | | soft delete |

### 6.3 `invitation_assets`

| Kolom | Tipe | Catatan |
|---|---|---|
| `id`, `invitation_id` (FK), `wedding_id` (FK) | | |
| `kind` | string | `cover` / `groom` / `bride` / `gallery` / `story` / `og` |
| `path_base` | string | folder berisi varian |
| `variants` | JSON | `{ "480": "...webp", "960": "...", "1600": "..." }` |
| `width`, `height`, `bytes` | int | |
| `focal_x`, `focal_y` | decimal(4,3) | titik fokus 0-1 |
| `alt_text` | string nullable | |
| `sort_order` | smallInteger | |

### 6.4 `invitation_guest_links` (atau kolom pada `guests`)
Cara paling sederhana: tambah pada `guests`:
- `invite_token` (`CHAR(32)` unique), `invite_sent_at` (timestamp nullable), `invite_opened_at` (timestamp nullable).
Dibuat otomatis (`Str::random(32)`); perintah backfill untuk tamu lama.

### 6.5 `invitation_rsvps`

| Kolom | Tipe | Catatan |
|---|---|---|
| `id`, `invitation_id`, `guest_id` (nullable) | | |
| `name` | string(80) | untuk link umum |
| `status` | string | `attending` / `not_attending` / `maybe` |
| `pax` | unsignedTinyInteger | |
| `message` | string(300) nullable | |
| `ip_hash` | string(64) nullable | hash + garam, bukan IP mentah |
| `created_at`, `updated_at` | | satu RSVP aktif per `guest_id` (update bila kirim ulang) |

Saat RSVP masuk dari link personal, **perbarui** `guests.rsvp_status` (dan jumlah konfirmasi) sehingga tab Daftar Tamu otomatis sinkron.

### 6.6 `invitation_wishes`

| Kolom | Tipe | Catatan |
|---|---|---|
| `id`, `invitation_id`, `guest_id` (nullable) | | |
| `name` | string(60) | |
| `message` | string(300) | |
| `status` | string | `visible` / `hidden` / `pending` |
| `ip_hash` | string(64) nullable | |
| `created_at` | timestamp | |

### 6.7 Lain-lain

- `invitation_daily_stats` (`invitation_id`, `date`, `views`, `unique_views`): hanya hitungan; **tanpa IP mentah**.
- `invitation_music_tracks` (perpustakaan): `id`, `title`, `artist`, `mood`, `file_path`, `duration`, `license_note`, `is_active`.
- `invitation_custom_requests` (fase 2): `wedding_id`, `brief`, `reference_urls` (JSON), `status`.

Indeks: `invitations(slug)`, `invitation_rsvps(invitation_id, status)`, `invitation_wishes(invitation_id, status, created_at)`, `invitation_assets(invitation_id, kind, sort_order)`, `guests(invite_token)`.

---

## 7. Route & Endpoint

### 7.1 Pemilik (login, Inertia)

| Method | URL | Fungsi |
|---|---|---|
| GET | `/guests` | Tab Daftar Tamu (sudah ada) |
| GET | `/guests/invitation` | Tab Undangan Digital: katalog **atau** dashboard (jika sudah punya) |
| GET | `/guests/invitation/templates/{slug}/demo` | Demo template (data contoh) |
| POST | `/guests/invitation` | Buat undangan dari template (`template_slug`) |
| GET | `/guests/invitation/edit/{step?}` | Wizard |
| PATCH | `/guests/invitation/content` | **Autosave** konten (parsial, divalidasi) |
| PATCH | `/guests/invitation/theme` | Simpan kustomisasi tampilan |
| POST | `/guests/invitation/template` | Ganti template (konten tetap) |
| POST/PATCH/DELETE | `/guests/invitation/assets` | Unggah/ubah fokus/hapus foto |
| POST | `/guests/invitation/publish` | Terbitkan/Perbarui (membuat snapshot) |
| POST | `/guests/invitation/unpublish` | Nonaktifkan |
| PATCH | `/guests/invitation/slug` | Ubah alamat |
| GET | `/guests/invitation/preview` | Halaman preview draf (untuk iframe, wajib login) |
| GET | `/guests/invitation/share` | Daftar tamu + link personal + status kirim |
| POST | `/guests/{guest}/invitation/mark-sent` | Tandai terkirim |
| PATCH | `/guests/invitation/wishes/{wish}` | Sembunyikan/hapus ucapan |
| GET | `/guests/invitation/stats` | Statistik (partial reload) |

### 7.2 Publik (tanpa login)

| Method | URL | Fungsi |
|---|---|---|
| GET | `/u/{slug}` | Undangan (link umum). Blade + OG |
| GET | `/u/{slug}/{token}` | Undangan personal. Nama tamu tampil |
| POST | `/u/{slug}/rsvp` | Kirim RSVP (rate-limited; token opsional di body) |
| POST | `/u/{slug}/wishes` | Kirim ucapan (rate-limited) |
| GET | `/u/{slug}/wishes` | Daftar ucapan (JSON, paginasi) |
| GET | `/u/{slug}/calendar/{eventKey}.ics` | Unduh acara ke kalender |
| GET | `/u/{slug}/og.jpg` | Gambar pratinjau (opsional, ter-cache) |
| POST | `/u/{slug}/report` | Laporkan undangan (rate-limited) |

### 7.3 Aturan slug
- Huruf kecil, angka, tanda hubung; 3-40 karakter; tidak diawali/diakhiri tanda hubung.
- Default dari nama panggilan (`aisyah-raka`); bentrok → tambah akhiran angka acak pendek.
- **Daftar slug terlarang**: `admin`, `api`, `app`, `login`, `register`, `guests`, `t`, `u`, `demo`, `storage`, `build`, dan kata kasar. Cek juga terhadap route yang ada.
- Tidak boleh mengubah slug ke yang sudah dipakai; peringatan bila slug lama sudah dibagikan.

---

## 8. Arsitektur Template & Renderer

### 8.1 Konsep

```
Template  =  Manifest (JSON)  +  Tema (token CSS)  +  Varian bagian (komponen Vue)  +  Ornamen (SVG)
Undangan  =  Template  +  Konten (JSON)  +  Override tema  +  Konfigurasi bagian  +  Aset
```

Sepuluh template **tidak** ditulis sebagai 10 aplikasi terpisah. Bagian-bagian (cover, mempelai, acara, galeri, RSVP, dst.) adalah **komponen bersama** dengan beberapa **varian** per bagian; tiap template memilih varian + tema + ornamen sendiri. Cara ini membuat 10 template mungkin dikerjakan tanpa duplikasi dan memudahkan perawatan.

### 8.2 Struktur folder

```
resources/js/invitation/
├── main.ts                        # entry ringan untuk halaman publik
├── InvitationApp.vue              # memuat template, musik, cover gate, navigasi
├── core/
│   ├── useTheme.ts                # token -> CSS variables
│   ├── useReveal.ts               # animasi scroll (hormati reduced-motion)
│   ├── useMusic.ts                # kontrol musik (mulai setelah ketukan pengguna)
│   ├── contrast.ts                # hitung rasio kontras
│   └── formatters.ts              # tanggal id-ID, zona waktu, Rupiah
├── sections/                      # komponen bersama dengan varian
│   ├── Cover/{SplitVertical,ArchWindow,FramedPhoto,FullBleedDarkHero,StripeBand,CloudWave,OrganicArch}.vue
│   ├── Opening.vue  Couple.vue  Events.vue  Countdown.vue
│   ├── Story.vue  Gallery.vue  Gift.vue  Rsvp.vue  Wishes.vue  Closing.vue
│   └── AdatNote.vue               # prosesi adat opsional
├── ornaments/                     # SVG per template (pola, bingkai, daun, dll.)
├── templates/
│   ├── index.ts                   # peta slug -> import dinamis (lazy)
│   └── {slug}/{theme.css, index.ts}
└── components/                    # tombol salin, bottom nav undangan, ikon
resources/views/invitation/show.blade.php   # meta OG + data JSON + vite entry
```

### 8.3 Token tema (CSS variables)

```
--c-bg --c-surface --c-text --c-muted --c-primary --c-on-primary --c-accent
--f-heading --f-script --f-body --f-arabic
--radius --space-section --ornament-opacity
```

Warna dari manifest/palet/override dikonversi menjadi variabel pada elemen akar undangan, jadi semua komponen memakai variabel yang sama.

### 8.4 Penjaga kontras (wajib)
- Teks utama terhadap `bg` dan `surface`: **≥ 7:1**. Teks `muted` dan teks tombol (`on-primary` vs `primary`), serta `primary` terhadap `bg` (untuk judul/tautan): **≥ 4.5:1**.
- **`accent` hanya untuk dekorasi** (garis, ornamen, ikon besar), **tidak pernah untuk teks**.
- Warna kustom yang gagal ditolak di UI dengan pesan jelas dan saran otomatis (gelapkan/terangkan sampai lolos). Palet bawaan pada manifest **sudah lolos pengecekan**.

### 8.5 Font
- Pakai paket `@fontsource/*` (**host sendiri**, tanpa permintaan ke Google saat tamu membuka; lebih cepat dan ramah privasi) ⚠️ verifikasi tiap keluarga font tersedia dan pilih subset `latin` saja (+ `arabic` untuk Amiri bila memakai teks Arab).
- Maksimal **3 keluarga font** per template dan hanya bobot yang dipakai.
- Teks Arab memakai atribut `lang="ar" dir="rtl"` dan font Arab (mis. Amiri).
- `font-display: swap` dan fallback system font yang serasi.

### 8.6 Preview real-time
Preview memakai **iframe** ke `/guests/invitation/preview` (halaman yang sama dengan publik, tetapi membaca **draf**) agar identik 100% dengan hasil akhir dan CSS terisolasi. Perubahan konten/tema dikirim lewat `postMessage` (instan, tanpa reload); autosave berjalan terpisah dengan debounce.

---

## 9. Halaman Undangan Publik (Sisi Tamu)

### 9.1 Urutan pengalaman
1. **Cover**: foto, nama mempelai, tanggal, "Kepada Yth. **{Nama Tamu}**", tombol **Buka Undangan**. Mengetuk tombol ini juga **memulai musik** (browser memblokir autoplay tanpa interaksi pengguna).
2. Gulir vertikal: Pembukaan → Mempelai → Acara (peta, kalender) → Hitung mundur → Cerita → Galeri → Hadiah → RSVP → Ucapan → Penutup.
3. **Navigasi bawah** mengambang (ikon + label): Beranda, Mempelai, Acara, Galeri, Ucapan, dengan tombol musik terpisah.

### 9.2 Fitur wajib

| Fitur | Perilaku |
|---|---|
| **Nama tamu** | Dari link personal; fallback `?to=`; fallback "Tamu Undangan". Selalu di-escape |
| **Musik** | Dimulai setelah "Buka Undangan"; tombol jeda/putar yang jelas; **tidak** autoplay sebelum interaksi; berhenti saat tab disembunyikan |
| **Hitung mundur** | Ke acara pertama, memakai zona waktu acara; setelah lewat tampil "Alhamdulillah / Terima kasih atas kehadirannya" (teks netral sesuai agama) |
| **Acara** | Kartu per acara: tanggal lengkap (hari, tanggal bulan tahun), jam + zona (WIB/WITA/WIT), tempat, alamat, tombol **Buka Peta** (membuka tautan peta pengguna), tombol **Simpan ke Kalender** (.ics) |
| **Galeri** | Grid/slider, buka layar penuh dengan geser, gambar dimuat malas (lazy) |
| **Hadiah (amplop digital)** | Kartu rekening/e-wallet, tombol **Salin nomor** dengan umpan balik "Tersalin"; alamat kirim kado bila diisi |
| **RSVP** | Hadir / Tidak hadir / Ragu; jumlah orang (dibatasi sesuai undangan tamu, atau `max_pax_public` untuk link umum); pesan opsional; batas waktu; bisa diubah selama belum lewat tenggat |
| **Ucapan** | Form nama + pesan (≤ 300), daftar terbaru dengan "muat lebih banyak"; anti-spam (rate limit, honeypot); moderasi sesuai pengaturan |
| **Tiket QR** | Bila tamu berstatus RSVP hadir dan fitur check-in aktif, tampil tombol **Lihat tiket QR** (tautan `/t/{qr_token}`) |
| **Bagikan** | Tombol bagikan (Web Share API bila ada, atau salin tautan) |
| **Footer** | "Dibuat dengan Bismillah Wedding Planner" + tautan **Laporkan** |

### 9.3 Meta untuk WhatsApp/sosial
- `og:title`: "The Wedding of {Mempelai 1} & {Mempelai 2}"; `og:description`: "Kami mengundang Anda ... {tanggal}"; `og:image` 1200×630 (dari foto cover, dipotong ke rasio itu, cache panjang); `og:url`, `twitter:card`.
- Judul/deskripsi **tidak** menyertakan nama tamu (link personal membagikan metadata yang sama).
- `<meta name="robots" content="noindex, nofollow">` secara default (undangan bersifat semi-privat).

### 9.4 Status khusus
- Belum terbit / dinonaktifkan: halaman ramah "Undangan belum tersedia" (HTTP 404 untuk slug tak dikenal; 200 dengan pesan untuk dinonaktifkan).
- `suspended`: pesan netral, tanpa detail.
- Setelah tanggal acara: tetap tampil, bagian RSVP dan hitung mundur menyesuaikan.

---

## 10. Spesifikasi 10 Template

Ringkasan: 7 bernuansa budaya/adat atau islami, 3 modern umum. Seluruh motif adat adalah **terinspirasi dan dibuat abstrak/dekoratif** (bukan replika motif sakral atau ritual). Lihat bagian 11.4 untuk panduan etika.

Data mesin-terbaca ada di `templates.manifest.json`; tabel di bawah dihasilkan dari data yang sama.

### 10.1 Palet utama (semua lolos pengecekan kontras)

| # | Template | Palet utama | bg | surface | text | muted | primary | onPrimary | accent (dekor) |
|---|---|---|---|---|---|---|---|---|---|
| 1 | **Sage Minimalis** | Utama | `#F7F5EF` | `#FFFFFF` | `#2B2F2A` | `#5F6A5C` | `#44603F` | `#FFFFFF` | `#B08D4A` |
| 2 | **Emerald Arabesque** | Utama | `#0F2E2A` | `#164039` | `#F3EBD3` | `#B8C9C0` | `#D4B15F` | `#0F2E2A` | `#D4B15F` |
| 3 | **Batik Kawung Modern** | Utama | `#F4EBDD` | `#FBF6EC` | `#2A1D14` | `#6A5646` | `#5B3A24` | `#FBF6EC` | `#9A6F1E` |
| 4 | **Songket Minang Emas** | Utama | `#FBF3E4` | `#FFF9EE` | `#3A0E14` | `#6B4A45` | `#7A1424` | `#FBF3E4` | `#B98A22` |
| 5 | **Ulos Kontemporer** | Utama | `#F5F1EA` | `#FFFFFF` | `#1B1B1B` | `#5A5650` | `#A4161A` | `#FFFFFF` | `#A67C1B` |
| 6 | **Mega Mendung** | Utama | `#F2F7FB` | `#FFFFFF` | `#14263A` | `#4F6377` | `#1E4F82` | `#FFFFFF` | `#C0392B` |
| 7 | **Bali Frangipani** | Utama | `#FFFDF7` | `#FFFFFF` | `#23312B` | `#5B6B62` | `#2F6B4F` | `#FFFFFF` | `#A47E1F` |
| 8 | **Pucuk Rebung Melayu** | Utama | `#FFF9E6` | `#FFFFFF` | `#1E2B22` | `#566358` | `#0F5B3A` | `#FFFFFF` | `#9C7508` |
| 9 | **Boho Terracotta** | Utama | `#FAF3EA` | `#FFFFFF` | `#3A2A22` | `#745F52` | `#A94E33` | `#FFFFFF` | `#6F8159` |
| 10 | **Midnight Gold** | Utama | `#0E1626` | `#16213A` | `#F4F1EA` | `#AEB7C7` | `#C8A55A` | `#0E1626` | `#C8A55A` |


### 10.2 Font (host sendiri via `@fontsource/*`) ⚠️ verifikasi ketersediaan

| # | Template | Heading | Script (judul/nama) | Body |
|---|---|---|---|---|
| 1 | Sage Minimalis | Cormorant Garamond | Pinyon Script | Jost |
| 2 | Emerald Arabesque | Marcellus | Great Vibes | Montserrat |
| 3 | Batik Kawung Modern | Playfair Display | Allura | Lora |
| 4 | Songket Minang Emas | Cinzel | Pinyon Script | Nunito Sans |
| 5 | Ulos Kontemporer | Sora | Sacramento | Inter |
| 6 | Mega Mendung | DM Serif Display | Sacramento | DM Sans |
| 7 | Bali Frangipani | Cormorant Garamond | Sacramento | Mulish |
| 8 | Pucuk Rebung Melayu | Libre Baskerville | Dancing Script | Poppins |
| 9 | Boho Terracotta | Fraunces | Sacramento | DM Sans |
| 10 | Midnight Gold | Bodoni Moda | Pinyon Script | Montserrat |


### 10.3 Varian palet bawaan (pilihan di langkah "Tampilan")

| Template | Varian 2 | Varian 3 |
|---|---|---|
| Sage Minimalis | **Dusty Blue** (bg `#F4F6F8`, primary `#3F5F7F`) | **Blush** (bg `#FBF4F2`, primary `#8A4B5A`) |
| Emerald Arabesque | **Ivory Emerald** (bg `#FBF7EC`, primary `#0F5C50`) | **Navy Emerald** (bg `#0C2430`, primary `#D4B15F`) |
| Batik Kawung Modern | **Indigo Soga** (bg `#EEF0F5`, primary `#1F2A44`) | **Hijau Zaitun** (bg `#F1F0E4`, primary `#4A5A2A`) |
| Songket Minang Emas | **Emas Hitam** (bg `#14110D`, primary `#D8A93C`) | **Hijau Zamrud** (bg `#F6F2E6`, primary `#0E5A3F`) |
| Ulos Kontemporer | **Hitam Putih** (bg `#FFFFFF`, primary `#111111`) | **Biru Tua** (bg `#F3F2EE`, primary `#1B2A5A`) |
| Mega Mendung | **Merah Cirebon** (bg `#FFF6F3`, primary `#A52A2A`) | **Biru Langit** (bg `#EFF8FC`, primary `#1B6E97`) |
| Bali Frangipani | **Putih Emas** (bg `#FFFFFF`, primary `#7A5C12`) | **Hijau Lumut** (bg `#F4F8F1`, primary `#3F7A4D`) |
| Pucuk Rebung Melayu | **Kuning Maroon** (bg `#FFF6D8`, primary `#7A1F2B`) | **Hijau Daun** (bg `#F3F8EE`, primary `#1F6B3A`) |
| Boho Terracotta | **Sage Boho** (bg `#F6F5EE`, primary `#566F49`) | **Mauve** (bg `#F8F1F1`, primary `#8C4F63`) |
| Midnight Gold | **Hitam Emas** (bg `#0B0B0C`, primary `#D1AE5B`) | **Burgundy Gold** (bg `#2A0E16`, primary `#D9B35F`) |


Nilai lengkap setiap varian (surface, text, muted, dll.) ada di `templates.manifest.json`.

### 10.4 Varian layout bagian

| Bagian | Varian yang tersedia |
|---|---|
| **Cover** | `split-vertical`, `arch-window`, `framed-photo`, `full-bleed-dark-hero`, `stripe-band`, `cloud-wave`, `organic-arch` |
| **Mempelai** | `side-by-side` (HP: bertumpuk), `portrait-cards`, `centered-ampersand` |
| **Acara** | `cards`, `timeline-vertical`, `ticket` |
| **Galeri** | `masonry`, `slider`, `grid-3` |
| **Cerita** | `timeline`, `cards` |
| **Hadiah** | `cards`, `accordion` |

Tiap template memilih satu varian per bagian di manifest (`cover_variant` sudah ada; varian lain ditentukan AI secara konsisten dengan karakter template lalu ditulis ke manifest).

### 10.5 Detail per template

### 1. Sage Minimalis (`sage-minimalis`)
*Bersih, lapang, dan menenangkan*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Umum / Modern · Minimalis, Modern, Netral |
| Cocok untuk | Semua pasangan; paling aman dan serbaguna (selaras tema aplikasi) |
| Layout cover | `split-vertical` |
| Ornamen | garis tipis + ranting daun sage (SVG sederhana) |
| Animasi | fade-up halus |
| Suasana musik (untuk pilihan perpustakaan) | piano / akustik lembut |
| Font | Cormorant Garamond / Pinyon Script / Jost |
| Palet utama | bg `#F7F5EF`, text `#2B2F2A`, primary `#44603F`, accent `#B08D4A` |

### 2. Emerald Arabesque (`emerald-arabesque`)
*Mewah islami dengan pola geometris*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Islami modern · Islami, Elegan, Gelap |
| Cocok untuk | Pasangan yang ingin nuansa islami elegan; akad di masjid atau gedung |
| Layout cover | `arch-window` |
| Ornamen | pola arabesque/geometri islami tipis, siluet lengkung kubah pada cover |
| Animasi | fade + reveal lengkung |
| Suasana musik (untuk pilihan perpustakaan) | nasyid instrumental / gambus lembut |
| Font | Marcellus / Great Vibes / Montserrat |
| Palet utama | bg `#0F2E2A`, text `#F3EBD3`, primary `#D4B15F`, accent `#D4B15F` |

### 3. Batik Kawung Modern (`batik-kawung`)
*Hangat, anggun, terinspirasi batik Jawa*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Jawa · Adat, Jawa, Klasik modern |
| Cocok untuk | Pasangan Jawa (Solo/Yogya/Jawa Tengah-Timur); mendukung bagian prosesi adat |
| Layout cover | `framed-photo` |
| Ornamen | pola kawung halus sebagai watermark latar + garis emas; siluet gunungan opsional (dekoratif) |
| Animasi | fade + slide lembut |
| Suasana musik (untuk pilihan perpustakaan) | gamelan modern / instrumental kendang lembut |
| Font | Playfair Display / Allura / Lora |
| Palet utama | bg `#F4EBDD`, text `#2A1D14`, primary `#5B3A24`, accent `#9A6F1E` |

### 4. Songket Minang Emas (`songket-minang`)
*Marun dan emas yang megah*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Minangkabau · Adat, Minang, Megah |
| Cocok untuk | Pasangan Minang atau yang menyukai nuansa marun-emas |
| Layout cover | `full-bleed-dark-hero` |
| Ornamen | pita tepi bermotif songket (pola geometris berulang berwarna emas); siluet atap bergonjong (dekoratif) |
| Animasi | fade + garis emas menjalar |
| Suasana musik (untuk pilihan perpustakaan) | saluang / talempong versi instrumental modern |
| Font | Cinzel / Pinyon Script / Nunito Sans |
| Palet utama | bg `#FBF3E4`, text `#3A0E14`, primary `#7A1424`, accent `#B98A22` |

### 5. Ulos Kontemporer (`ulos-kontemporer`)
*Garis tegas merah-hitam-putih yang berkarakter*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Batak · Adat, Batak, Geometris |
| Cocok untuk | Pasangan Batak atau yang menyukai desain grafis tegas |
| Layout cover | `stripe-band` |
| Ornamen | pita garis-garis geometris terinspirasi tenun (abstrak, BUKAN replika motif sakral) |
| Animasi | slide dari tepi, cepat dan tegas |
| Suasana musik (untuk pilihan perpustakaan) | gondang versi modern / akustik gitar |
| Font | Sora / Sacramento / Inter |
| Palet utama | bg `#F5F1EA`, text `#1B1B1B`, primary `#A4161A`, accent `#A67C1B` |

### 6. Mega Mendung (`mega-mendung`)
*Awan bergradasi yang tenang dan modern*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Cirebon / Jawa Barat · Adat, Cirebon, Biru |
| Cocok untuk | Pasangan Cirebon/Jawa Barat atau pecinta palet biru-merah |
| Layout cover | `cloud-wave` |
| Ornamen | lapisan awan bergelombang bergradasi (SVG), garis lengkung mengalir |
| Animasi | parallax awan pelan (hormati reduced-motion) |
| Suasana musik (untuk pilihan perpustakaan) | suling / kecapi modern |
| Font | DM Serif Display / Sacramento / DM Sans |
| Palet utama | bg `#F2F7FB`, text `#14263A`, primary `#1E4F82`, accent `#C0392B` |

### 7. Bali Frangipani (`bali-frangipani`)
*Tropis, segar, dan hangat*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Bali / Tropis · Tropis, Bali, Taman |
| Cocok untuk | Pernikahan taman/pantai atau pasangan yang menyukai nuansa tropis |
| Layout cover | `arch-window` |
| Ornamen | bunga kamboja (frangipani), daun palem, garis emas. HINDARI simbol sakral/persembahan |
| Animasi | fade + daun bergoyang sangat halus |
| Suasana musik (untuk pilihan perpustakaan) | akustik tropis / kecapi bali lembut |
| Font | Cormorant Garamond / Sacramento / Mulish |
| Palet utama | bg `#FFFDF7`, text `#23312B`, primary `#2F6B4F`, accent `#A47E1F` |

### 8. Pucuk Rebung Melayu (`pucuk-rebung`)
*Kuning-hijau khas Melayu yang cerah*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Melayu · Adat, Melayu, Cerah |
| Cocok untuk | Pasangan Melayu (Riau, Kepri, Jambi, Sumut pesisir, Kalbar) atau pecinta palet kuning-hijau |
| Layout cover | `framed-photo` |
| Ornamen | deretan segitiga pucuk rebung sebagai pita tepi; sulur daun |
| Animasi | fade + pita bergeser |
| Suasana musik (untuk pilihan perpustakaan) | gambus / rebana modern instrumental |
| Font | Libre Baskerville / Dancing Script / Poppins |
| Palet utama | bg `#FFF9E6`, text `#1E2B22`, primary `#0F5B3A`, accent `#9C7508` |

### 9. Boho Terracotta (`boho-terracotta`)
*Hangat, organik, cocok untuk garden party*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Modern / Outdoor · Boho, Taman, Hangat |
| Cocok untuk | Pernikahan outdoor/intimate; pasangan yang menyukai gaya rustic-boho |
| Layout cover | `organic-arch` |
| Ornamen | bentuk organik (blob), pampas grass dan bunga kering (SVG garis) |
| Animasi | fade + sedikit skala |
| Suasana musik (untuk pilihan perpustakaan) | akustik folk / ukulele |
| Font | Fraunces / Sacramento / DM Sans |
| Palet utama | bg `#FAF3EA`, text `#3A2A22`, primary `#A94E33`, accent `#6F8159` |

### 10. Midnight Gold (`midnight-gold`)
*Formal, dramatis, dan berkelas*

| Aspek | Spesifikasi |
|---|---|
| Nuansa | Umum / Formal · Formal, Elegan, Gelap |
| Cocok untuk | Resepsi gedung malam hari atau pasangan yang menyukai gaya klasik-mewah |
| Layout cover | `full-bleed-dark-hero` |
| Ornamen | garis emas tipis, bintang/titik halus, bingkai sudut (corner frame) |
| Animasi | fade lambat + kilau emas halus pada judul |
| Suasana musik (untuk pilihan perpustakaan) | orkestra lembut / piano jazz |
| Font | Bodoni Moda / Pinyon Script / Montserrat |
| Palet utama | bg `#0E1626`, text `#F4F1EA`, primary `#C8A55A`, accent `#C8A55A` |


### 10.6 Aturan umum desain semua template

- Mobile-first, dirancang pertama untuk lebar **360-430 px**; tampilan desktop berupa kolom tengah (maks. ~480 px) dengan latar dekoratif, agar tetap terasa seperti undangan.
- Tinggi layar penuh memakai `100svh`/`dvh` (bukan `100vh`) agar cover tidak terpotong bilah alamat HP; hormati **safe area** iOS.
- Ornamen berupa **SVG** (ringan, tajam, bisa diwarnai variabel tema). Tidak memakai gambar raster besar untuk dekorasi.
- Animasi hanya `opacity` dan `transform`; durasi 300-700 ms; **mati** bila `prefers-reduced-motion` atau pengguna memilih "mati".
- Setiap template punya **data contoh** untuk demo dan tangkapan layar katalog.
- Tidak ada hak cipta pihak ketiga: ornamen dibuat sendiri (SVG prosedural/geometris), font berlisensi terbuka (SIL OFL/Apache).

---

## 11. Konten & Budaya Indonesia

### 11.1 Salam pembuka per preferensi (dapat diedit pengguna)

| Pilihan | Salam bawaan |
|---|---|
| Islam | Assalamu'alaikum Warahmatullahi Wabarakatuh |
| Kristen / Katolik | Shalom / Salam sejahtera dalam kasih Tuhan Yesus Kristus |
| Hindu | Om Swastiastu |
| Buddha | Namo Buddhaya |
| Konghucu | Salam Kebajikan |
| Umum | Salam sejahtera |

### 11.2 Kutipan/ayat
- Sediakan **preset referensi** per pilihan (contoh: Islam QS. Ar-Rum: 21; Kristen 1 Korintus 13:4-7; Katolik Markus 10:9), tetapi **teks kutipan harus diisi dari sumber terverifikasi manusia** (terjemahan resmi/Alkitab/dsb.), bukan dikarang AI. Jika teks belum diverifikasi, biarkan kolom kosong dan tampilkan hanya kolom isian untuk pengguna.
- Pengguna bebas mengganti dengan kutipan sendiri atau menghilangkan bagian ini.

### 11.3 Format dan istilah
- Nama: nama panggilan (judul) + nama lengkap dengan gelar (opsional). Urutan nama: pilihan **pria dulu / wanita dulu** (sesuai kebiasaan keluarga).
- Orang tua: "Putra/Putri {pertama/kedua/...} dari Bapak ... & Ibu ...", opsi **Alm./Almh.**, opsi orang tua tunggal, opsi menyembunyikan seluruh bagian orang tua.
- Tanggal: "Sabtu, 15 Mei 2027" (bahasa Indonesia), jam "08.00 WIB" (pemisah titik sesuai kebiasaan), tanpa memaksa 24 jam.
- Acara bawaan yang bisa ditambah: Akad Nikah / Pemberkatan, Resepsi, Ngunduh Mantu, Tasyakuran, Syukuran Keluarga, Pengajian; untuk adat: Siraman, Midodareni (Jawa), dsb. (judul bebas diedit).
- Frasa umum: "Turut Mengundang", "Kami yang berbahagia", "Wassalamu'alaikum" (hanya muncul bila pilihan Islam).
- Dress code dan catatan acara sebagai teks bebas pendek.

### 11.4 Etika motif budaya
- Gunakan motif sebagai **inspirasi dekoratif yang abstrak** dan beri nama template dengan hormat (mis. "terinspirasi batik kawung").
- Jangan menggambar simbol sakral, ritual, atau sesaji, serta hindari mencampuradukkan motif adat berbeda dalam satu template.
- Jangan mengklaim keaslian/kesesuaian adat; bagian **AdatNote** adalah teks yang diisi pengguna sendiri (mis. urutan prosesi), bukan konten adat yang ditulis aplikasi.
- Tinjau tiap template dengan perwakilan budaya terkait sebelum dipromosikan (disarankan, di luar kode).

---

## 12. Media, Musik & Penyimpanan

### 12.1 Unggah foto

| Aturan | Nilai |
|---|---|
| Tipe | JPEG, PNG, WebP (⚠️ HEIC dari iPhone hanya bila server mendukung konversi; kalau tidak, tampilkan pesan agar mengubah ke JPG) |
| Ukuran mentah | ≤ 8 MB per file |
| Validasi | Cek **MIME sebenarnya** (bukan ekstensi), tolak file ganda berbahaya; nama file acak |
| Pemrosesan | Koreksi orientasi, **hapus metadata EXIF (termasuk lokasi GPS)**, ubah ke **WebP**, buat varian 480/960/1600 px, buang file asli setelah diproses |
| Kuota (MVP) | Cover 1, mempelai 2, cerita 4, galeri 12; **total ≤ 20 file dan ≈ 15 MB** setelah diproses per undangan |
| Eksekusi | Lewat **queue** (jangan di request); tampilkan status "Memproses…" |
| UI | Seret-lepas + tombol pilih; progres unggah; **titik fokus** (klik pada foto) untuk pemotongan aman di HP/desktop; teks alternatif opsional |

⚠️ Pustaka gambar (Intervention Image, atau Imagick/GD): verifikasi dukungan WebP/HEIC pada server.

### 12.2 Penyimpanan
- VPS Anda berkapasitas **40 GB**: 15 MB × 1.000 undangan ≈ 15 GB, jadi kuota di atas wajib ditegakkan.
- Simpan lewat **Storage disk** Laravel agar mudah pindah ke object storage (S3-compatible, mis. Cloudflare R2) saat berkembang. Pantau pemakaian disk.
- Hapus aset yatim (tidak terpakai) secara terjadwal; hapus semua aset saat undangan/akun dihapus.

### 12.3 Musik
- **MVP: perpustakaan musik bawaan** (5-10 trek instrumental) + opsi **tanpa musik**. File dimiliki/berlisensi dan lisensinya dicatat di `license_note`.
- **Dilarang** memakai lagu komersial (hak cipta). Unggah musik sendiri oleh pengguna ditunda ke fase 2 (perlu pernyataan hak dan batas ukuran).
- Trek ≤ ~3 MB (MP3/AAC ~128 kbps), diputar berulang, volume wajar, dimuat setelah interaksi "Buka Undangan".
- AI **tidak dapat** menyediakan berkas audio: pemilik produk menyiapkan trek berlisensi dan memasukkannya lewat seeder.

---

## 13. Keamanan, Privasi & Moderasi

| Risiko | Mitigasi |
|---|---|
| XSS lewat konten pengguna | Semua teks di-escape dan dirender sebagai teks; tanpa `v-html`; JSON di `<script>` memakai `Js::from()`; CSP dasar |
| Unggah berbahaya | Validasi MIME, ubah ulang gambar lewat pustaka (menghapus muatan tersembunyi), nama acak, simpan di luar direktori yang bisa mengeksekusi kode |
| Spam RSVP/ucapan | Rate limit per IP dan per tamu, honeypot, batas panjang, opsi moderasi, penolakan tautan pada ucapan |
| Penyalahgunaan nama tamu (`?to=`) | Disanitasi, teks biasa, panjang terbatas |
| Enumerasi undangan/tamu | `invite_token` acak 32 karakter; respons seragam untuk token salah; rate limit |
| Kebocoran privasi | Foto: hapus EXIF/GPS. Halaman publik tidak memuat nomor HP tamu. Ucapan menampilkan nama yang diketik pengguna; beri peringatan di form |
| Pengindeksan mesin pencari | `noindex` default |
| Data pribadi (UU PDP) | Persetujuan singkat saat menerbitkan (bahwa nama, foto, dan data acara akan terlihat publik), halaman privasi, hapus data saat undangan dihapus |
| Rekening di undangan | Diingatkan: hanya cantumkan rekening yang ingin dibagikan; tidak ada pengiriman uang melalui aplikasi |
| Konten melanggar | Tombol **Laporkan**; status `suspended` oleh admin; log tindakan |
| IDOR | Semua endpoint pemilik memakai global scope + Policy; uji lintas-wedding |
| Penyalahgunaan layanan gratis | Satu undangan aktif per wedding, kuota media, rate limit pembuatan |

Moderasi ucapan: mode **sesudah** (tampil langsung, bisa disembunyikan) atau **sebelum** (menunggu persetujuan); filter kata kasar sederhana bersifat opsional dan dapat dikonfigurasi.

---

## 14. Gratis Sekarang, Siap Berbayar Nanti

Fase ini **tidak ada pembayaran**. Namun agar tidak perlu menulis ulang kelak:

| Hal | Persiapan sekarang |
|---|---|
| Harga template | Kolom `invitation_templates.price_idr` = 0 |
| Paket | `invitations.plan` = `free` |
| Pengecekan hak | **Satu pintu**: `InvitationEntitlements` (`canPublish`, `canRemoveBranding`, `maxAssets`, `maxInvitations`, `canUseTemplate`). Sekarang mengembalikan nilai gratis (selalu izin) dan dipanggil dari semua tempat relevan |
| Branding | `settings.show_branding = true` (footer kecil) |
| Masa aktif | `expires_at` nullable; belum dipakai |
| Tampilan harga | Komponen `PriceTag` menampilkan **"Gratis selama peluncuran"**. Angka memakai `lining-nums` |
| Pesanan | **Belum ada** tabel/alur pesanan. Tambahkan kelak (`invitation_orders`) bersama gateway pembayaran |

Jangan menulis kode pembayaran, tombol beli yang tidak berfungsi, atau tabel transaksi pada fase ini.

---

## 15. Performa & Aksesibilitas

### Performa (target)
- LCP < 2,5 detik pada 4G untuk halaman undangan; gambar cover ≤ ~150 KB pada varian yang dikirim.
- JS awal halaman publik sekecil mungkin (entry terpisah, template dimuat malas); tanpa pustaka berat yang tidak perlu.
- Gambar: `srcset`/`sizes` dari varian, `loading="lazy"` untuk galeri, `decoding="async"`, dimensi eksplisit (hindari lonjakan layout).
- Cache: snapshot terbit di-cache (`Cache::rememberForever`, di-invalidate saat terbit/nonaktif); header cache panjang untuk aset ber-hash dan gambar.
- Hitungan kunjungan lewat antrean/agregasi agar tidak membebani database (VPS 1 core).

### Aksesibilitas
- Kontras sesuai bagian 8.4; `lang="id"` pada `<html>`, `lang="ar"` pada teks Arab.
- Semua gambar bermakna punya `alt`; tombol punya label; fokus terlihat; dapat dioperasikan keyboard.
- Hormati `prefers-reduced-motion`; tombol musik jelas dan tidak memutar otomatis sebelum interaksi.
- Target sentuh ≥ 44 px; teks tidak lebih kecil dari ~14 px.

---

## 16. Pengujian

| Level | Cakupan |
|---|---|
| **Feature (PHP)** | Buat undangan dari template; autosave parsial + validasi; terbit membuat snapshot; edit draf tidak mengubah publik; ganti template mempertahankan konten; slug (format, terlarang, unik); RSVP (link personal vs umum, batas pax, tenggat, update guest); ucapan (rate limit, moderasi); ICS benar (zona waktu); token salah → respons seragam; otorisasi lintas-wedding; kuota unggah; EXIF terhapus |
| **Unit** | `contrast.ts` (rasio, penyesuaian otomatis), formatter tanggal/zona waktu, sanitasi teks, pembuat slug |
| **Komponen (Vitest)** | Tiap bagian dirender dengan data minimal (tanpa foto, tanpa cerita) tanpa error; bagian kosong tidak muncul |
| **Visual** | Tangkapan layar tiap template pada 360 px dan 1280 px (Playwright); cek **teks tidak terpotong** untuk nama sangat panjang (uji data ekstrem: nama 80 karakter, gelar panjang, 12 foto, 1 foto, tanpa foto) |
| **E2E** | Pilih template → isi 5 langkah → terbitkan → buka link personal → RSVP → status tamu berubah |
| **Manual HP** | Musik mulai setelah "Buka Undangan" (iOS Safari dan Android Chrome); safe area; pratinjau link di WhatsApp menampilkan judul + gambar; salin rekening; peta terbuka; ICS terbuka di kalender |

---

## 17. Masalah Umum, Pertanyaan Terbuka & Roadmap

### 17.1 Masalah umum

| Gejala | Penyebab | Solusi |
|---|---|---|
| Pratinjau WhatsApp kosong | Meta OG dirender klien atau gambar terlalu besar/bukan HTTPS | Render OG di Blade; gambar 1200×630, < ~300 KB, HTTPS; WhatsApp meng-cache, uji dengan link baru |
| Musik tidak mau jalan | Autoplay diblokir | Mulai dari tombol "Buka Undangan" (aksi pengguna) |
| Cover terpotong di HP | `100vh` | Gunakan `100svh`/`dvh` + safe area |
| Nama panjang merusak layout | Tidak ada batas/penyesuaian | Batas panjang, `text-wrap: balance`, ukuran fluid (`clamp`), uji data ekstrem |
| Foto terlihat memotong wajah | Pemotongan tengah | Titik fokus per foto (`object-position`) |
| Warna kustom jelek/tidak terbaca | Tanpa penjaga | Penjaga kontras (bagian 8.4) |
| Halaman lambat | Gambar besar/JS dashboard ikut | Varian WebP, entry terpisah, lazy template |
| Undangan lama berubah sendiri | Publik membaca draf | Publik hanya membaca `published_snapshot` |
| RSVP ganda | Tamu mengirim berulang | Satu RSVP aktif per `guest_id` (update), rate limit untuk link umum |
| Angka "Rp0" terbaca "Rpo" | Font serif angka gaya lama | `lining-nums` |

### 17.2 Pertanyaan terbuka

| # | Pertanyaan | Dampak |
|---|---|---|
| 1 | Satu undangan per wedding cukup, atau perlu beberapa (mis. akad & resepsi terpisah, sisi keluarga berbeda)? | Batas `maxInvitations`, UI daftar undangan |
| 2 | Pengguna yang membeli template harus punya akun perencana, atau boleh langsung membuat undangan tanpa modul lain? | Alur pendaftaran dan data awal |
| 3 | Siapa yang menyediakan trek musik berlisensi? | Isi perpustakaan musik |
| 4 | Apakah alamat undangan memakai path `/u/{slug}` atau subdomain/domain kustom? | Infrastruktur DNS/SSL |
| 5 | Perlu bahasa Inggris/Arab di MVP? | Struktur i18n label |
| 6 | Apakah Wedding Organizer (B2B) akan mengelola banyak undangan klien? | Kebijakan kuota dan peran |
| 7 | Siapa yang meninjau kesesuaian motif adat? | Jadwal rilis template adat |

### 17.3 Roadmap

| Fase | Isi |
|---|---|
| **MVP** | Tab, katalog + demo, wizard, unggah foto, kustomisasi terbatas, preview, terbit, link personal, RSVP, ucapan, ICS, bagikan WhatsApp, statistik dasar, 10 template |
| **v1.1** | Moderasi lanjutan, panel admin sederhana (laporan/suspend), kartu cetak berisi QR, ekspor RSVP, tautan balasan otomatis |
| **v2** | Pembayaran dan paket, template premium, unggah musik sendiri, domain kustom, i18n penuh, permintaan desain khusus, template adat tambahan (Bugis, Betawi, Toraja, Dayak, dll.) |

---

## 18. Prompt AI untuk Implementasi

Jalankan **satu prompt per sesi**; review dan commit tiap tahap. Selalu minta rencana file terlebih dahulu pada T1, T4, dan T6.

### Prompt T0: Aturan tambahan (tambahkan ke `CLAUDE.md`)
```text
## Fitur Undangan Digital
Acuan: docs/FITUR_UNDANGAN_DIGITAL.md dan docs/templates.manifest.json.
- FASE INI GRATIS: dilarang membuat kode pembayaran, tombol beli, atau tabel transaksi. Semua pengecekan hak lewat InvitationEntitlements (saat ini selalu mengizinkan).
- Halaman publik /u/{slug} = Blade (meta OG di server) + entry Vue terpisah yang ringan. DILARANG memuat bundel dashboard Inertia di halaman publik.
- Template = manifest + token tema + komponen bagian bersama (varian) + ornamen SVG. DILARANG membuat 10 aplikasi terpisah atau menyalin komponen per template.
- Pelanggan tidak boleh memasukkan HTML/CSS/JS. Semua teks di-escape dan dirender sebagai teks. DILARANG v-html untuk konten pengguna.
- Publik hanya membaca published_snapshot, bukan draf.
- Warna: teks >= 7:1, muted/tombol/primary >= 4.5:1; accent hanya dekorasi. Warna kustom wajib lolos penjaga kontras.
- Foto: validasi MIME sebenarnya, hapus EXIF/GPS, ubah ke WebP, varian 480/960/1600, proses lewat queue, patuhi kuota.
- Musik hanya dari perpustakaan berlisensi dan dimulai setelah ketukan "Buka Undangan". Dilarang menyertakan lagu komersial.
- Font host sendiri via @fontsource (verifikasi paketnya); maks. 3 keluarga per template.
- Angka harga/jumlah memakai lining-nums.
- Frontend: Vue 3 + Inertia v3 untuk dashboard (baca dokumentasi v3 dahulu). Dilarang vanilla JS/Alpine. Logika bisnis di Services PHP.
- Motif budaya: abstrak dan dekoratif, tanpa simbol sakral. Teks kutipan/ayat tidak boleh dikarang; kosongkan bila belum terverifikasi.
- Setiap tahap wajib ada test (feature + komponen) dan lolos pint, vue-tsc, build.
```

### Prompt T1: Database, model, katalog template
```text
Baca docs/FITUR_UNDANGAN_DIGITAL.md bagian 2, 5, 6, 14 dan docs/templates.manifest.json.
TAHAP T1: FONDASI DATA. Tampilkan rencana file dulu.
1. Migrasi + model + factory untuk invitation_templates, invitations, invitation_assets, invitation_rsvps, invitation_wishes, invitation_daily_stats, invitation_music_tracks; tambah invite_token, invite_sent_at, invite_opened_at ke guests (+ perintah backfill yang aman diulang).
2. Seeder yang membaca docs/templates.manifest.json (jangan menyalin data secara manual). Jadikan manifest sumber tunggal.
3. Enum/Value object untuk status, kind aset, status RSVP. Cast JSON bertipe untuk content/theme/section_config.
4. Service: InvitationEntitlements (semua izin = true), SlugService (aturan bagian 7.3), ContentSanitizer (strip HTML, batas panjang, URL https).
5. FormRequest/JSON Schema untuk content sesuai bagian 5.
6. Global scope wedding_id + Policy. Test: otorisasi lintas-wedding, slug, sanitasi, seeder (10 template, palet lolos kontras).
Tanpa UI.
```

### Prompt T2: Tab baru + katalog + demo
```text
TAHAP T2: TAB DAN KATALOG. Rujuk bagian 4.1, 4.2, 4.6 dan 10.
1. Komponen GuestsTabs.vue pada halaman /guests: Daftar Tamu | Undangan Digital, tiap tab URL sendiri (/guests, /guests/invitation), badge status. Tidak mengubah fungsi Daftar Tamu yang sudah ada.
2. Halaman /guests/invitation (Inertia): bila belum ada undangan -> katalog 10 template (grid responsif, filter gaya/adat/warna, pencarian, badge "Gratis selama peluncuran" memakai PriceTag + lining-nums).
3. Demo template: halaman layar penuh (bingkai HP di desktop) memakai data contoh fiktif; tombol "Pakai template ini" menempel di bawah. Sementara renderer belum ada, buat placeholder yang jelas dan tandai TODO untuk T4.
4. POST /guests/invitation membuat undangan dari template dan menyalin data awal dari wedding (nama mempelai, tanggal).
5. Test feature + komponen. Gunakan komponen reusable yang sudah ada.
```

### Prompt T3: Wizard, autosave, unggah foto
```text
TAHAP T3: WIZARD. Rujuk bagian 4.3, 4.4, 5, 12.
1. Wizard 5 langkah (komponen per langkah), layout dua kolom desktop dan penuh di HP dengan tombol "Lihat preview". Autosave parsial (debounce) lewat PATCH /guests/invitation/content dengan penanganan error dan indikator "Tersimpan".
2. Prefill dari data wedding/acara yang sudah ada.
3. Unggah foto: seret-lepas, progres, validasi (bagian 12.1), pemrosesan lewat queue (orientasi, hapus EXIF/GPS, WebP, varian 480/960/1600, buang asli), status "Memproses", kuota, titik fokus (klik pada foto), alt text. Verifikasi dukungan WebP/HEIC pada pustaka gambar dan laporkan.
4. Preset salam per agama (bagian 11.1). Preset kutipan hanya berisi REFERENSI; teks dibiarkan kosong untuk diisi pengguna.
5. Test: validasi, sanitasi, kuota, EXIF terhapus, autosave parsial tidak menimpa field lain.
Belum membuat renderer template.
```

### Prompt T4: Renderer + 3 template pertama + preview
```text
TAHAP T4: RENDERER. Rujuk bagian 8, 9.2, 10. Tampilkan rencana file dulu.
1. Entry ringan resources/js/invitation/main.ts + InvitationApp.vue; template dimuat dinamis; token tema -> CSS variables; useReveal (hormati prefers-reduced-motion); useMusic (mulai setelah ketukan).
2. Komponen bagian bersama dengan varian (Cover, Opening, Couple, Events, Countdown, Story, Gallery, Gift, Rsvp, Wishes, Closing). Bagian kosong tidak dirender. Teks panjang tidak merusak layout (clamp, text-wrap: balance).
3. contrast.ts + penjaga kontras pada langkah 5 wizard (warna kustom otomatis disarankan bila gagal).
4. Implementasikan 3 template dahulu: sage-minimalis, emerald-arabesque, batik-kawung, lengkap dengan ornamen SVG, font @fontsource, dan semua varian palet dari manifest.
5. Preview real-time: iframe ke /guests/invitation/preview (membaca draf) + postMessage untuk pembaruan instan.
6. Tangkapan layar katalog otomatis (Playwright) 360 px untuk tiap template, disimpan sebagai preview_path.
7. Test komponen dengan data minimal dan data ekstrem (nama 80 karakter, tanpa foto, 12 foto).
```

### Prompt T5: 7 template sisanya
```text
TAHAP T5: TEMPLATE SISA. Rujuk bagian 10 dan 11.4.
Implementasikan: songket-minang, ulos-kontemporer, mega-mendung, bali-frangipani, pucuk-rebung, boho-terracotta, midnight-gold, memakai komponen bagian bersama + varian + ornamen SVG baru. DILARANG menyalin komponen per template. Ornamen dibuat sendiri (SVG prosedural/geometris), abstrak dan dekoratif, tanpa simbol sakral. Setiap template: semua 3 varian palet, lolos kontras, uji data ekstrem, tangkapan layar katalog. Laporkan ukuran bundel per template.
```

### Prompt T6: Halaman publik, OG, link personal, RSVP, ucapan
```text
TAHAP T6: HALAMAN PUBLIK. Rujuk bagian 2.2, 2.5, 2.6, 9, 13. Tampilkan rencana file dulu.
1. Route /u/{slug} dan /u/{slug}/{token}: view Blade dengan meta OG (judul/deskripsi/gambar 1200x630), noindex, data JSON aman (Js::from) dan vite entry ringan. Hanya membaca published_snapshot (cache + invalidasi saat terbit/nonaktif). Respons seragam untuk token salah.
2. Cover "Buka Undangan" + musik, navigasi bawah, hitung mundur zona waktu acara, acara (tombol peta, .ics benar TZID), galeri, amplop digital (salin), bagikan.
3. RSVP (link personal vs umum, batas pax, tenggat, update guests.rsvp_status) dan ucapan (rate limit, honeypot, moderasi, tolak tautan, muat lebih banyak). Tombol tiket QR bila tamu hadir dan fitur check-in aktif.
4. Publish/unpublish/suspend, halaman status ramah, tombol Laporkan.
5. Hitung kunjungan harian tanpa IP mentah.
6. Test feature lengkap (bagian 16) dan uji manual WhatsApp preview + musik di iOS/Android dilaporkan sebagai checklist.
```

### Prompt T7: Dashboard undangan & pembagian ke tamu
```text
TAHAP T7: DASHBOARD. Rujuk bagian 4.5.
1. Dashboard tab Undangan Digital: status, tautan (salin/buka), Terbitkan/Perbarui/Nonaktifkan dengan konfirmasi dan ringkasan kelengkapan, ubah alamat (peringatan link lama mati), ganti template (konten tetap), peringatan data belum lengkap.
2. Halaman "Bagikan ke tamu": daftar tamu + link personal + tombol Kirim via WhatsApp (wa.me, nomor +62 dinormalisasi, teks pesan siap), penanda terkirim, filter belum dikirim, salin link.
3. Statistik ringan (kunjungan/hari, RSVP hadir/tidak/ragu/belum, ucapan) dengan partial reload; kelola ucapan (sembunyikan/hapus).
4. Tampilkan status RSVP di tab Daftar Tamu (kolom/filter) tanpa merusak fitur yang ada.
5. Test dan uji lintas-wedding.
```

### Prompt T8: Pengerasan & rilis
```text
TAHAP T8. Audit keamanan fitur (XSS, unggah, IDOR, rate limit, enumerasi token, CSP). Audit performa halaman publik (LCP, ukuran JS awal, ukuran gambar, N+1, cache) pada throttling 4G dan CPU lambat; laporkan angka. Uji aksesibilitas (kontras, keyboard, reduced-motion). Pastikan job antrean berjalan di VPS 1 core (batasi konkurensi pemrosesan gambar). Hapus aset yatim terjadwal. Tulis panduan operasional singkat (kuota disk, pemantauan, cara men-suspend undangan). Jalankan semua test, pint, vue-tsc, build. Keluarkan checklist siap rilis dan daftar risiko tersisa.
```

### Prompt Perbaikan Cepat
```text
Masalah pada fitur Undangan Digital: [gejala + perangkat/browser + langkah memicu]. Rujuk bagian 17.1 docs/FITUR_UNDANGAN_DIGITAL.md. Cari akar masalah, ubah seminimal mungkin, tambahkan test pembuktian, jangan ubah aturan keamanan/kontras tanpa konfirmasi.
```

---

*Dokumen ini hidup: perbarui bagian 17.2 setelah keputusan dibuat dan bagian 10 bila manifest berubah (manifest tetap sumber kebenaran).*