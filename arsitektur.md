# Dokumentasi Lengkap — Wedding Planner (Bismillah Nikah)

> **Dokumen tunggal (single source of truth).** Berisi arsitektur kode aktual + seluruh dokumentasi produk, bisnis, vendor, landing page, dan panduan migrasi. Disusun Desember 2026.
>
> **Lokasi proyek:** folder `apps/` (Laravel). Dokumen ini ada di `apps/arsitektur.md`.

## Daftar Bagian

1. **Bagian I — Arsitektur Kode (Kondisi Aktual)** — sumber utama untuk memahami kode.
2. **Bagian II — README Produk** — ringkasan produk, BRD, aturan bisnis (BRL), spesifikasi modul, NFR.
3. **Bagian III — Panduan Migrasi Laravel + Vue 3 + Inertia** — strategi & langkah migrasi.
4. **Bagian IV — Prompt Implementasi** — prompt tahapan implementasi.
5. **Bagian V — Spesifikasi Direktori Vendor** — kategori, schema field, alur vendor.
6. **Bagian VI — Spesifikasi Landing Page** — struktur & konten landing publik.
7. **Bagian VII — Catatan Migrasi** — catatan tambahan proses migrasi.
8. **Bagian VIII — README Laravel (default)** — catatan setup bawaan + gambar katalog vendor.

> Jika ada konflik antar bagian: **kode aktual + Bagian I menang**. Bagian lain adalah referensi produk/rencana.

---

# Bagian I — Arsitektur Kode (Kondisi Aktual)

> **Snapshot:** Desember 2026. Menjelaskan **kondisi kode yang sebenarnya** (bukan rencana), supaya model AI / developer baru bisa langsung bekerja tanpa menebak.

---

## 0. CARA PAKAI DOKUMEN INI (WAJIB DIBACA AI BARU)

Sebelum menulis/mengubah kode:

1. Baca dokumen ini sampai bagian **12. Konvensi & Gotchas**.
2. Cek status migrasi di bagian **2** — jangan menganggap semua halaman sudah Vue.
3. Untuk setiap perubahan, ikuti pola halaman yang **sudah ada** (lihat recipe di bagian **13**).
4. Sebelum selesai, jalankan gate di bagian **11**.

**Aturan non-negosiasi (ringkas):**

- Halaman aplikasi = Inertia + Vue 3 `<script setup lang="ts">`. **Jangan** menambah Alpine.js di halaman Vue.
- Controller halaman = `Inertia::render('Folder/Nama', $props)`. Props harus berupa array/scalar yang aman diserialisasi, **jangan kirim model Eloquent mentah** ke halaman planner/admin.
- Nama file page harus **sama persis huruf besar/kecil** dengan string `Inertia::render`. Server Linux case-sensitive.
- Navigasi internal ke route Inertia pakai `<Link>`. Ke route yang **masih Blade**, file unduhan, atau URL eksternal pakai `<a href>` biasa. Kalau salah, Inertia menampilkan error *"All Inertia requests must receive a valid Inertia response"*.
- Form pakai `useForm`. Request JSON non-navigasi pakai `router.get`/fetch ke route JSON yang sudah ada.
- Styling memakai kelas semantik di `public/css/wedding-planner.css`. **Tidak ada Tailwind** di proyek ini. `resources/css/app.css` kosong.
- Jangan menyentuh logika bisnis (service, policy, perhitungan uang) tanpa alasan jelas. Uang selalu **integer Rupiah**.

---

## 1. Gambaran Besar

Aplikasi ini **hybrid**:

| Area | Teknologi | Status |
|---|---|---|
| Landing publik `/` | Inertia + Vue (`Landing/Index`) dengan root view `landing-app.blade.php` untuk SEO | Vue |
| Auth (login, register, OTP, reset password, verifikasi email, onboarding) | Inertia + Vue | Vue |
| 11 modul planner (dashboard, timeline, scenarios, budget, savings, gifts, documents, vendors, guests, rundown, playlist) | Inertia + Vue | Vue, **kecuali Timeline mode Gantt** (masih Blade) |
| Timeline Gantt (`/timeline?view=gantt`) | Blade (`planner/pages/timeline.blade.php` + `layouts/planner.blade.php`) | Blade |
| Admin: dashboard, master-data **kota**, master-data **vendor** | Inertia + Vue | Vue |
| Admin: settings, users, master-data vendor-categories/gift-templates/budget-scenarios | Blade | Blade |
| Akun: perangkat login, ubah kata sandi | Blade | Blade |
| Akun: Ajak Pasangan (kolaborasi pasangan) | Inertia + Vue (`Account/Partner`) | Vue |
| Undangan pasangan publik (`/invite/{token}`) | Inertia + Vue (`Invite/Show`) | Vue |
| Email & sitemap | Blade | Blade |

Backend Laravel tetap sumber kebenaran: routing, auth, validasi, policy, hitung budget/tabungan, dan multi-tenancy per wedding. Inertia hanya mengganti lapisan tampilan.

---

## 2. Stack & Versi

- Laravel `^12.0`, PHP 8.2+ (lokal 8.4)
- `inertiajs/inertia-laravel ^3.0`
- `@inertiajs/vue3 ^3.11`, Vue `^3.5`
- Vite **8** + `laravel-vite-plugin 3` + `@vitejs/plugin-vue 6` + `@inertiajs/vite 3`
- TypeScript + `vue-tsc`
- `laravel/socialite` (Google OAuth)
- Storage R2/S3 (`league/flysystem-aws-s3-v3`) untuk gambar vendor
- Database MySQL 8 (lokal `.env`), SQLite tersedia, test MySQL `wedding_planner_test`
- **Tidak ada** Tailwind/lucide/chart.js/vuedraggable/date-fns di `package.json` (meski disebut di dokumen migrasi lama)
- Ikon = inline SVG / karakter unicode

---

## 3. Struktur Folder Inti

```
apps/
├─ app/
│  ├─ Console/Commands/SyncVendorImagesToR2.php
│  ├─ Contracts/OtpSender.php
│  ├─ Enums/{EventEnum,SideEnum,StatusEnum}.php
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  ├─ Controller.php
│  │  │  ├─ PlannerController.php              # render 11 halaman planner via Inertia
│  │  │  ├─ PlannerResourceController.php      # CRUD web planner (redirect-back)
│  │  │  ├─ PlaylistSearchController.php       # JSON search (web route)
│  │  │  ├─ WeddingAgentController.php         # AI agent preview/execute
│  │  │  ├─ Account/{DeviceSession,Password}Controller.php
│  │  │  ├─ PartnerInvitationController.php    # Ajak Pasangan: undangan, terima, keluarkan partner
│  │  │  ├─ Admin/AdminController.php          # admin dashboard/master-data/users/settings
│  │  │  ├─ Api/                               # /api/v1 (paralel)
│  │  │  │  ├─ WeddingResourceController.php
│  │  │  │  ├─ WeddingController.php
│  │  │  │  ├─ DashboardController.php
│  │  │  │  ├─ CityController.php
│  │  │  │  └─ BudgetScenarioController.php
│  │  │  └─ Auth/AuthController.php
│  │  ├─ Middleware/ (lihat bagian 6)
│  │  ├─ Requests/{StoreWeddingRequest,UpdateWeddingRequest,WeddingResourceRequest}.php
│  │  └─ Resources/WeddingDataResource.php
│  ├─ Jobs/SendOtp.php
│  ├─ Mail/PasswordResetOtpMail.php
│  ├─ Models/ (lihat bagian 7)
│  ├─ Policies/WeddingPolicy.php
│  ├─ Providers/AppServiceProvider.php
│  └─ Services/{BudgetCalculator,SavingsCalculator,TimelineGenerator,GiftTemplateApplicator,WeddingAgentService,HttpOtpSender,LogOtpSender}.php
├─ bootstrap/app.php                            # middleware & routing config (Laravel 11+)
├─ config/{app,auth,cache,database,donation,filesystems,logging,mail,queue,services,session,superadmin,vendor_categories}.php
├─ database/
│  ├─ migrations/                               # ~31 tabel
│  └─ seeders/{BudgetScenarioSeeder,CityCoordinateSeeder,GiftItemTemplateSeeder,SuperAdminSeeder,VendorCategorySeeder}.php
├─ public/
│  ├─ css/wedding-planner.css                   # CSS utama (~108 KB)
│  ├─ css/toast-alerts.css
│  ├─ js/{ad-tracking,ai-assistant,table-search,purchase-links-editor,rupiah-input,form-loading,toast-alerts}.js
│  └─ build/                                    # hasil Vite
├─ resources/
│  ├─ css/app.css                               # KOSONG
│  ├─ js/
│  │  ├─ app.ts
│  │  ├─ inertiaPageCache.ts
│  │  ├─ currencyInput.ts
│  │  ├─ vite-env.d.ts
│  │  ├─ Layouts/{AppLayout,AuthLayout,AdminLayout}.vue
│  │  ├─ Components/Auth/{GoogleSignIn,PasswordInput}.vue
│  │  └─ Pages/
│  │     ├─ Account/Partner.vue
│  │     ├─ Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,Onboarding}.vue
│  │     ├─ Invite/Show.vue
│  │     ├─ Landing/Index.vue
│  │     ├─ Planner/{Dashboard,Timeline,Scenarios,Budget,Savings,Gifts,Documents,Vendors,Guests,Rundown,Playlist}/Index.vue
│  │     ├─ Admin/Dashboard/Index.vue
│  │     ├─ Admin/MasterData/Cities/Index.vue
│  │     ├─ Admin/MasterData/Vendors/Index.vue
│  │     └─ Test.vue
│  └─ views/
│     ├─ app.blade.php                          # root Inertia utama
│     ├─ landing-app.blade.php                  # root Inertia untuk halaman `/`
│     ├─ layouts/{admin,auth,planner}.blade.php
│     ├─ admin/{dashboard,settings,users/index,master-data/index}.blade.php
│     ├─ planner/pages/timeline.blade.php       # gantt
│     ├─ planner/partials/{resource-form,resource-edit-dialog}.blade.php
│     ├─ components/*.blade.php
│     ├─ account/password.blade.php
│     ├─ devices.blade.php
│     ├─ emails/auth/password-reset-otp.blade.php
│     └─ sitemap.blade.php
├─ routes/{web.php,console.php}
├─ tests/{Feature,Unit}
├─ composer.json, package.json, vite.config.js, tsconfig.json, phpunit.xml
└─ arsitektur.md                                # dokumen ini
```

---

## 4. Alur Request

### Halaman Inertia (contoh `/budget`)
```
GET /budget
 → routes/web.php (middleware auth, absolute.session, verified.contact, password.change)
 → PlannerController::show(page=budget)
 → Inertia::render('Planner/Budget/Index', [items, stats, filters, wedding, navigation, ...])
 → resources/js/Pages/Planner/Budget/Index.vue
 → dibungkus <AppLayout> (persistent sidebar/bottom-nav)
```
- Jika request punya header `X-Inertia`, server membalas JSON page object (tanpa HTML penuh).
- Jika kunjungan normal, `app.blade.php` merender `@inertia` + props di `data-page`, lalu Vue mount.

### Root view
`app/Http/Middleware/HandleInertiaRequests::rootView()`:
- route `home` (`/`) → `landing-app`
- selain itu → `app`

### Halaman Blade (contoh `/admin/settings`)
```
GET /admin/settings → AdminController::settings() → view('admin.settings')
 → layouts/admin.blade.php (sidebar, toast, script JS publik)
```

### API JSON `/api/v1/*`
Dipakai untuk kebutuhan data khusus (kota, dashboard summary, wedding, agent, dsb.). **Bukan** kebutuhan render halaman planner. Ada duplikasi sebagian dengan controller web (lihat bagian 14).

---

## 5. Routing

Semua route di `routes/web.php` (routing API juga di file ini, tanpa `api.php`).

### Web (auth)
| Path | Handler | Nama |
|---|---|---|
| `/` | closure `Inertia::render('Landing/Index')` (guest) / redirect dashboard (auth) | `home` |
| `/login`, `/register`, `/forgot-password`, `/reset-password` | `AuthController` | `login*`, `register*`, `password.*` |
| `/auth/phone/request-otp`, `/auth/phone/verify` | `AuthController` | `otp.*` |
| `/auth/google/redirect`, `/auth/google/callback` | `AuthController` | `google.*` |
| `/email/verify`, dll | closure + `EmailVerificationRequest` | `verification.*` |
| `/onboarding` | `AdminController::onboarding` (Inertia `Auth/Onboarding`) / `WeddingController::store` | `onboarding*` |
| `/dashboard` | `PlannerController::show(page=dashboard)` | `dashboard` |
| `/timeline`, `/scenarios`, `/budget`, `/savings`, `/gifts`, `/documents`, `/vendors`, `/guests`, `/rundown`, `/playlist` | `PlannerController::show` dengan `defaults('page', ...)` | `planner.{page}` |
| `/account/devices` (`GET`,`DELETE /{sessionId}`) | `DeviceSessionController` | `devices.*` |
| `/account/password` (`GET`,`PUT`) | `PasswordController` | `account.password.*` |
| `/account/partner` | `PartnerInvitationController::index` | `partner.index` |
| `POST /account/partner/invitations`, `DELETE /account/partner/invitations/{id}` | `PartnerInvitationController::store` / `destroy` (owner) | `partner.invitations.*` |
| `DELETE /account/partner/member` | `PartnerInvitationController::removePartner` (owner) | `partner.member.destroy` |
| `GET /invite/{token}` | `PartnerInvitationController::show` (publik, throttle 60/menit) | `invite.show` |
| `POST /invite/{token}/accept` | `PartnerInvitationController::accept` (login + `verified.contact`, tanpa `wedding`, throttle 20/menit) | `invite.accept` |
| POST `/planner/{resource}` / PATCH `/planner/{resource}/{id}` / DELETE | `PlannerResourceController` | `planner.resources.*` |
| POST `/planner/budget-items/{id}/payments` | `PlannerResourceController::addPayment` | `planner.payments.store` |
| POST `/planner/budget-scenarios/{scenario}` | `BudgetScenarioController::apply` | `planner.scenarios.apply` |
| POST `/planner/guests/import` | `WeddingResourceController::importGuests` | `planner.guests.import` |
| PATCH `/planner/wedding` | `PlannerResourceController::updateWedding` | `planner.wedding.update` |
| POST `/planner/timeline/reschedule` | `PlannerResourceController::rescheduleTimeline` | `planner.timeline.reschedule` |
| POST `/planner/vendor-recommendations/{vendorCatalogId}` | `PlannerResourceController::addRecommendedVendor` | `planner.vendor-recommendations.store` |
| GET `/planner/playlist/search` | `PlaylistSearchController` (JSON) | `planner.playlist.search` |
| POST `/planner/agent/preview`, `/execute` | `WeddingAgentController` | `planner.agent.*` |
| `/admin/*` | `AdminController` (lihat bagian 9) | `admin.*` |

### `/api/v1` (session auth, JSON)
- `/auth/*` (register, login, otp, google, logout)
- `/cities`
- `/wedding` (GET/POST/PATCH)
- `/dashboard/summary`
- `/budget-scenarios` (+ apply)
- `/devices`
- `/agent/preview`, `/agent/execute`
- Resource CRUD generik: `timeline-tasks`, `budget-items`, `savings-entries`, `gift-items`, `admin-documents`, `vendors`, `guests`, `rundown-items`, `playlist-songs`
- `budget-items/{id}/payments`, `guests/import`, `guests/export`, `{resource}/reorder`

> **Catatan:** ada dua lapisan CRUD: web (`PlannerResourceController`, redirect + flash) dan API (`Api\WeddingResourceController`, JSON). Halaman Vue planner memakai yang **web**.

---

## 6. Middleware, Auth & Sesi

`bootstrap/app.php`:
- global append: `App\Http\Middleware\SecurityHeaders`
- grup `web` append: `HandleInertiaRequests`
- alias:
  - `absolute.session` → `EnforceAbsoluteSessionLifetime`
  - `verified.contact` → `EnsureVerifiedContact`
  - `wedding` → `EnsureWeddingExists`
  - `admin` → `EnsureAdmin`
  - `password.change` → `RequirePasswordChange`

### Auth
- Auth buatan sendiri (bukan Breeze/Jetstream).
- Jalur: email+password, OTP HP, Google OAuth (Socialite).
- Model identitas: `auth_identities` (provider email/google/phone).
- `User implements MustVerifyEmail`, punya `phone_verified_at`, `role` (`customer`/`admin`), `must_change_password`.
- `EnforceAbsoluteSessionLifetime`: cek `session('auth_absolute_expires_at')`; jika lewat → logout + redirect login (atau 401 JSON).
- `SESSION_SECONDS` di `AuthController` = `604800` (**7 hari absolute**). `.env` `SESSION_LIFETIME=43200` (30 hari idle). Jadi klaim "sesi 30 hari" tidak sepenuhnya benar: absolute-nya 7 hari.
- Google OAuth: tombol harus `<a href>` biasa (full redirect), jangan `<Link>`.
- OTP: driver `log` (local/testing) atau `http` (`config/services.php` → `OtpSender` binding di `AppServiceProvider`).

### Kolaborasi pasangan
- Satu wedding maksimal satu `owner` dan satu `partner` (pivot `wedding_members.role`). Partner bisa membaca/mengubah seluruh data planner; hanya owner yang boleh membuat/mencabut undangan, mengeluarkan partner, dan menghapus wedding.
- Undangan disimpan di `wedding_invitations`: token acak 64 karakter, hanya hash SHA-256 (`token_hash`) yang disimpan; berlaku 7 hari, sekali pakai; link baru otomatis mencabut link lama; link asli hanya ditampilkan sekali lewat flash session `invitation_url`.
- Terima undangan (`invite.accept`) berjalan dalam transaksi `lockForUpdate` dan mengecek ulang: belum dipakai, belum dicabut, belum kedaluwarsa, belum ada partner, dan user belum punya wedding (KP-05). Setelah diterima, partner langsung masuk dashboard (melewati onboarding).
- Tamu yang membuka `/invite/{token}` disimpan di `url.intended`; alur daftar + verifikasi email, login email, OTP (`redirect_to` pada respons JSON `verifyOtp`), dan Google mengembalikan ke halaman undangan. Verifikasi email memakai `redirect()->intended(route('onboarding'))`.
- Halaman undangan publik hanya menampilkan nama mempelai, nama pengundang, dan masa berlaku; `GET` tidak mengubah data; `Referrer-Policy: no-referrer` untuk route `invite.*`; tanpa script iklan/analitik.
- Mengeluarkan partner menghapus keanggotaan pivot tanpa menghapus data wedding. Request web partner berikutnya diarahkan ke `onboarding`; request API dengan middleware `wedding` mendapat `409 onboarding_required`.
- **Gerbang Pro (Fase 5) tidak diimplementasikan** (dilewati): belum ada config `features.partner_invite_requires_pro`; `WeddingPolicy::invitePartner` saat ini hanya mengecek owner.

### Admin
- `role === 'admin'`; customer yang akses `/admin` → 403.
- `must_change_password` memaksa ke `/account/password` dulu (`RequirePasswordChange`).

---

## 7. Model, Enums & Multi-Tenancy

### Multi-tenancy per wedding
- `App\Models\WeddingOwnedModel` (abstract): `HasUuids` + trait `BelongsToWedding`, `$guarded = ['id','wedding_id']`.
- Trait `BelongsToWedding`:
  - **global scope** otomatis `where('wedding_id', user->currentWedding()->id)`; bila tidak ada wedding → `whereRaw('1 = 0')`.
  - hook `creating` mengisi `wedding_id` otomatis.
- Model planner turunan `WeddingOwnedModel`: `TimelineTask`, `BudgetItem`, `SavingsEntry`, `GiftItem`, `AdminDocument`, `Vendor`, `Guest`, `RundownItem`, `PlaylistSong`.
- `Payment` adalah model biasa (`HasUuids`) yang terhubung ke `BudgetItem`; tidak punya global scope wedding sendiri (keamanan mengikuti `BudgetItem`).
- Saat butuh lintas wedding / seed / test, pakai `withoutGlobalScopes()`.
- Sebagian model memakai `SoftDeletes` (mis. `BudgetItem`, `Vendor`, `Guest`); test memakai `assertSoftDeleted`.
- UUID dipakai di `User`, `Wedding`, `City`, `VendorCatalog`, `VendorCategory`, dan model planner (`HasUuids`).
- `User::currentWedding()` = `weddings()->with('venueCity')->first()`.

### Model & tabel utama
| Model | Tabel | Catatan |
|---|---|---|
| `User` | `users` | UUID, MustVerifyEmail, role |
| `AuthIdentity` | `auth_identities` | provider email/google/phone |
| `OtpCode` | `otp_codes` | hash kode, expiry, attempts |
| `PasswordResetOtp` | `password_reset_otps` | |
| `Wedding` | `weddings` | tanggal, total_budget, savings_target, venue_city_id |
| `WeddingMember` | `wedding_members` | pivot role owner/partner |
| `WeddingInvitation` | `wedding_invitations` | undangan pasangan: `token_hash`, `expires_at`, `accepted_by`, `accepted_at`, `revoked_at` |
| `City` | `cities` | latitude/longitude |
| `VendorCategory` | `vendor_categories` | `field_schema` JSON |
| `VendorCatalog` | `vendor_catalog` | katalog rekomendasi, `attributes`, image |
| `BudgetScenario` / item | `budget_scenarios`, `budget_scenario_items` | tabel tanpa model, diakses DB |
| `TimelineTask` | `timeline_tasks` | |
| `BudgetItem` | `budget_items` | soft delete |
| `Payment` | `payments` | relasi ke budget item |
| `SavingsEntry` | `savings_entries` | |
| `GiftItem` | `gift_items` | `purchase_urls` JSON + `HasPurchaseLinks` |
| `GiftItemTemplate` | `gift_item_templates` | |
| `AdminDocument` | `admin_documents` | |
| `Vendor` | `vendors` | vendor pribadi customer, soft delete |
| `Guest` | `guests` | soft delete, pax, rsvp |
| `RundownItem` | `rundown_items` | |
| `PlaylistSong` | `playlist_songs` | |
| `AppSetting`/settings | `app_settings` | key-value (donasi, ads, AI, batas akhir promo gratis, kontak Wedding Organizer) |
| `AgentAction` | `agent_actions` | audit AI assistant |

### Enum
- `EventEnum`: `lamaran`, `akad`, `resepsi`
- `SideEnum`: `groom`, `bride`
- `StatusEnum`: `todo`, `in_progress`, `done` (+ `label()`)

---

## 8. Service (Logika Bisnis)

| Service | Tanggung jawab |
|---|---|
| `BudgetCalculator::summarize(Collection $items, int $target)` | total due/paid/remaining/overpaid, breakdown per event |
| `SavingsCalculator::summarize(entries, target, weddingDate)` | saved/remaining/progress/monthly_required |
| `TimelineGenerator::generate()` / `rescheduleUnfinished()` | sebar tugas merata antar tanggal |
| `GiftTemplateApplicator::apply(Wedding)` | isi `gift_items` dari template sekali (idempotent) |
| `WeddingAgentService` | pencocokan pesan natural ke timeline/budget (AI assistant lokal) |
| `LogOtpSender` / `HttpOtpSender` | kirim OTP (log vs HTTP) |

**Aturan:** uang = integer Rupiah; jangan pakai float untuk nominal. Jangan ubah rumus tanpa test.

---

## 9. Admin Panel

`AdminController` (`app/Http/Controllers/Admin/AdminController.php`):

| Method | Route | Teknologi |
|---|---|---|
| `dashboard()` | `GET /admin` | **Vue** `Admin/Dashboard/Index` |
| `masterData('cities')` | `GET /admin/master-data/cities` | **Vue** `Admin/MasterData/Cities/Index` |
| `masterData('vendors')` | `GET /admin/master-data/vendors` | **Vue** `Admin/MasterData/Vendors/Index` |
| `masterData('vendor-categories'|'gift-templates'|'budget-scenarios')` | `GET /admin/master-data/{section}` | Blade `admin.master-data.index` |
| `users()` | `GET /admin/users` | Blade |
| `settings()` | `GET /admin/settings` | Blade |
| `onboarding()` | `GET /onboarding` | **Vue** `Auth/Onboarding` |
| store/update/destroy master-data, users, settings | POST/PUT/DELETE | redirect-back + flash |

Pengaturan situs menyimpan batas akhir promo gratis (`promotion_ends_at`) di `app_settings`. Landing membaca nilai ini untuk countdown; setelah batas waktu, klaim gratis dan nominal Rp0 tidak lagi ditampilkan. Admin mengatur batas waktunya dari halaman `/admin/settings`. Di bagian tujuan donasi, admin juga dapat mengaktifkan atau menonaktifkan modal ajakan donasi untuk dashboard customer melalui `donation_prompt_enabled`; default tetap aktif jika pengaturan belum pernah disimpan.

Bagian pengaturan Wedding Organizer (`/admin/settings`) menyimpan nama penanda tangan, email kontak/Reply-To, nomor WhatsApp opsional, dan email notifikasi internal pada `app_settings`. Landing (`Landing/Index.vue`) menampilkan form jika nama dan email kontak sudah tersedia; tombol WhatsApp hanya muncul jika nomor diisi. Permintaan dibatasi 5 kali per menit, wajib mendapat persetujuan penggunaan data dan token Google reCAPTCHA v2; token diverifikasi server-side menggunakan `RECAPTCHA_SECRET_KEY`, sementara site key publik berasal dari `RECAPTCHA_SITE_KEY`. Kedua kunci dikonfigurasi di `.env`, bukan database. Prospek yang tervalidasi dicatat di `wedding_organizer_inquiries` dengan waktu persetujuan, lalu mengirim notifikasi internal dan balasan konfirmasi melalui Laravel Mail. Administrator melihat dan mencari prospek melalui menu **Prospek Wedding Organizer**. Token CAPTCHA dan IP pengunjung tidak disimpan. SMTP/from domain juga harus dikonfigurasi melalui `.env` server. Notifikasi internal memakai email notifikasi atau fallback ke email kontak.

Pola halaman admin Vue:
- props umum: `sections` (`key`,`label`,`url`), `urls` (`dashboard`,`users`,`settings`,`password`,`logout` + `store`,`updateBase`,`destroyBase`), `userName`.
- layout: `<AdminLayout active-page="..." page-title="...">`.
- helper controller: `adminSections()`, `adminUrls()` (dipakai bersama).
- navigasi: `AdminLayout` memakai `<Link>` **hanya untuk halaman yang sudah Inertia** (`dashboard`, `cities`, `vendors`); sisanya `<a>` sampai dimigrasi.

---

## 10. Frontend (Inertia + Vue)

### Bootstrap
`resources/js/app.ts`:
```ts
createInertiaApp({
  resolve: (name) => pages[`./Pages/${name}.vue`],
  setup({ el, App, props, plugin }) { ... installInertiaPageCache(props.initialPage) ... },
})
```
- Semua page di-import eager via `import.meta.glob('./Pages/**/*.vue')`.
- Nama page = path relatif tanpa `.vue` (contoh `Planner/Budget/Index`).

### Shared props (`HandleInertiaRequests`)
- `auth.user` (`id`, `name`), `flash.status`, `organizerContact`, `adsense`, dan `weddingHasMultipleMembers` (boolean: `true` bila wedding user saat ini punya ≥ 2 anggota; `false` untuk guest/tanpa wedding/satu anggota).

### Layout
- `Layouts/AppLayout.vue` — shell planner: sidebar desktop (grup WORKSPACE/KEUANGAN/PERSIAPAN/HARI-H/KOLABORASI), bottom-nav mobile, toast dari `flash.status`, menu aktif via prop `activePage`. Memakai `usePage()` untuk auth/flash. Menu "Ajak Pasangan" (`/account/partner`) ada di grup KOLABORASI, daftar akun sidebar, dan panel "lebih" mobile; submit logout memanggil `clearInertiaPageCache()`.
- `Layouts/AuthLayout.vue` — panel login/daftar, style inline scoped.
- `Layouts/AdminLayout.vue` — shell admin (`admin-shell`, sidebar, topbar, toast, slot). `activePage`, `pageTitle`, `sections`, `urls`, `userName`.

### Pola data & interaksi
| Kebutuhan | Pola |
|---|---|
| Baca props | `defineProps<{...}>()` dengan tipe TS eksplisit |
| Form create/edit | `useForm<...>({...})` → `.post()`, `.put()`, `.delete()`; error `form.errors.field` |
| Filter/pagination | `router.get(url, params, { preserveState: true/preserveScroll })` |
| List panjang | `Inertia::scroll()` di controller + `<InfiniteScroll>` di Vue |
| Hapus | dialog konfirmasi (native `<dialog>`) + `router.delete()` |
| Autocomplete/cari cepat | route JSON (mis. playlist search) |
| Navigasi internal | `<Link>` |
| Unduhan/OAuth/eksternal | `<a href>` / `Inertia::location()` |

### Utilitas
- `currencyInput.ts`: `formatCurrency()` (titik ribuan) dan `handleCurrencyInput()` menjaga posisi kursor.
- `inertiaPageCache.ts`: cache kustom untuk page yang diawali `Planner/` (maks 12 halaman) + restore scroll. **Tidak** mencakup `Admin/` atau `Auth/`. Cache dinonaktifkan dan dibersihkan bila shared prop `weddingHasMultipleMembers` bernilai `true` (wedding ≥ 2 anggota), serta dibersihkan saat request non-GET, pergantian akun (`auth.user.id`), dan logout (`clearInertiaPageCache()`). Hati-hati data basi.
- `Components/` baru berisi `Auth/GoogleSignIn.vue` dan `Auth/PasswordInput.vue`. **Belum ada** folder `Components/domain`, `Composables`, `Types`, `Utils` walau disebut di dokumen migrasi.

### Styling
- CSS utama: `public/css/wedding-planner.css`, dimuat di `app.blade.php` & `landing-app.blade.php` (dengan cache-bust `?v=filemtime`).
- `resources/css/app.css` **kosong** (tetap diinput Vite).
- Kelas penting: `app-shell`, `sidebar`, `mobile-nav`, `page-heading`, `card`, `data-list`, `table-wrap`, `responsive-table`, `status-badge`, `scenario-*`, `compare-*`, `admin-*`, `admin-tabs`, `admin-form-card`, `dialog`, dll.
- Tambah style baru di `public/css/wedding-planner.css` memakai kelas semantik. **Jangan** mengandalkan utility Tailwind.

### Root views
- `app.blade.php`: meta, `@vite(['resources/css/app.css','resources/js/app.ts'])`, `@inertiaHead`, `@inertia`, include ad-tracking (dikecualikan untuk route `password.request`, `password.reset`, dan `invite.*`). `meta csrf-token` tersedia (dipakai layout admin untuk logout form). `SecurityHeaders` mengatur `Referrer-Policy: no-referrer` untuk route `invite.*`, selain itu `strict-origin-when-cross-origin`.
- `landing-app.blade.php`: HTML/SEO lengkap untuk `/` lalu `@inertia`.

---

## 11. Testing & Perintah

### Perintah
```bash
composer install
npm install
php artisan migrate --seed          # atau migrate:fresh --seed saat dev
npm run dev                         # Vite dev server (port 5173, host 0.0.0.0)
php artisan serve                   # http://127.0.0.1:8000

npm run typecheck                   # vue-tsc --noEmit
npm run build                       # vite build (produksi)
php artisan test                    # PHPUnit
vendor/bin/pint                     # format PHP
```

### Gate sebelum dianggap selesai
1. `php artisan test` (relevan hijau)
2. `npm run typecheck`
3. `npm run build`
4. `vendor/bin/pint --test`
5. Uji manual halaman (desktop + 360px)

### Test setup
- `phpunit.xml` + `.env.testing` → MySQL `wedding_planner_test` (host 127.0.0.1, user root, tanpa password), `SESSION_DRIVER=array`, `MAIL_MAILER=array`.
- Test penting: `AdminPanelTest`, `PlannerPagesTest`, `WeddingApiTest`, `InertiaSetupTest`, `AuthPasswordVisibilityTest`, `GoogleAuthButtonTest`, `PasswordResetOtpTest`, `PlaylistSearchTest`, `SyncVendorImagesToR2Test`; unit `BudgetCalculatorTest`, `SavingsCalculatorTest`.
- Kolaborasi pasangan: `WeddingCollaborationTest`, `WeddingCollaborationInvitationTest`, `WeddingCollaborationRemovalTest`, `WeddingCollaborationFreshDataTest`.
- Saat migrasi halaman ke Inertia, assertion `assertSee` HTML Blade **harus** diganti `assertInertia(...)`.

### Known baseline issues
- `tests/Feature/ExampleTest.php` mengharap `/` redirect ke login, padahal `/` menampilkan landing 200 → test ini kemungkinan gagal (baseline lama).
- Menjalankan seluruh suite sekaligus kadang gagal karena **DDL race/deadlock MySQL** pada migrasi test DB (`migrations doesn't exist` / `already exists`). Jalankan per-filter untuk memastikan; ini infrastruktur, bukan kode.

---

## 12. Konvensi & Gotchas (PENTING)

1. **Case-sensitive page name.** `Inertia::render('Admin/MasterData/Cities/Index')` harus cocok persis dengan `resources/js/Pages/Admin/MasterData/Cities/Index.vue`.
2. **`Inertia::render` != `view`.** Halaman Inertia tidak boleh punya Blade-nya (kecuali root view). Jangan campur.
3. **Props jangan kirim model mentah.** Planner saat ini memetakan manual di controller ke array (bukan API Resource). API `/api/v1` memakai `WeddingDataResource`. Ikuti pola yang ada di area yang diedit.
4. **`<Link>` vs `<a>`.** `<Link>` hanya untuk route Inertia. Untuk Blade/unduhan/OAuth/eksternal pakai `<a>`. Ini penyebab reload pada navigasi admin saat ini.
5. **Satu halaman = satu sistem reaktivitas.** Jangan tambah Alpine di halaman Vue.
6. **Flash toast.** `HandleInertiaRequests` membagikan `flash.status`; `AppLayout` & `AdminLayout` menampilkannya. Redirect + `with('status', ...)` akan muncul sebagai toast.
7. **Validasi form.** Gunakan `useForm`; setelah error, nilai form tidak hilang. Laravel `ConvertEmptyStringsToNull` juga berlaku untuk JSON.
8. **Sesi.** Idle 30 hari (`.env`) tetapi absolute 7 hari (`AuthController`). Jika mengubah, sesuaikan keduanya + `EnforceAbsoluteSessionLifetime`.
9. **Uang integer Rupiah.** Format di sisi klien (`formatCurrency` / `Intl.NumberFormat('id-ID')`).
10. **Global scope wedding.** Query model planner otomatis terfilter per wedding. Gunakan `withoutGlobalScopes()` hanya bila memang perlu (seed/test/service lintas data).
11. **Jangan edit `public/build/`** manual; hasil `npm run build`. `public/hot` menandakan dev server.
12. **CSS cache.** `app.blade.php` memakai `?v=filemtime(...)`; setelah ubah `wedding-planner.css` cukup refresh (hard reload).
13. **Lazy loading dilarang di non-produksi** (`Model::preventLazyLoading`). Eager-load relasi yang dipakai.
14. **Admin navigation partial.** Hanya `dashboard`, `cities`, `vendors` yang aman pakai `<Link>`. Halaman admin Blade lain wajib `<a>` sampai dimigrasi.
15. **`inertiaPageCache` hanya untuk Planner.** Jangan asumsikan cache berlaku di Admin/Auth.
16. **Jangan hapus Blade** halaman sebelum pengganti Vue lulus test & dicek manual.

---

## 13. Recipe: Menambah / Migrasi Halaman ke Inertia

Contoh menambah halaman admin baru `X`:

1. **Controller** (di method yang sesuai):
   ```php
   return Inertia::render('Admin/X/Index', [
       'sections' => $this->adminSections(),
       'items' => $items->map(fn ($item): array => [
           'id' => $item->id,
           'name' => $item->name,
       ])->values(),
       'urls' => [
           ...$this->adminUrls(),
           'store' => route('admin.x.store'),
           'updateBase' => route('admin.x.index').'/',
           'destroyBase' => route('admin.x.index').'/',
       ],
       'userName' => auth()->user()?->name ?? '',
   ]);
   ```
2. **Vue page** `resources/js/Pages/Admin/X/Index.vue`:
   ```vue
   <script setup lang="ts">
   import { Head, Link, router, useForm } from '@inertiajs/vue3'
   import { computed, nextTick, ref } from 'vue'
   import AdminLayout from '../../../../Layouts/AdminLayout.vue'

   const props = defineProps<{ /* tipe props */ }>()
   const form = useForm({ name: '' })
   function submit() {
     form.post(props.urls.store, { preserveScroll: true, onSuccess: () => form.reset() })
   }
   </script>

   <template>
     <Head title="X — Admin Bismillah Nikah" />
     <AdminLayout :sections="props.sections" :user-name="props.userName" :urls="props.urls" active-page="x" page-title="X">
       <header class="page-heading">...</header>
       <section class="card card-pad admin-form-card">...</section>
       <div class="card data-list"><div class="table-wrap"><table class="responsive-table">...</table></div></div>
     </AdminLayout>
   </template>
   ```
3. **Tambah `x` ke set halaman Inertia** di `AdminLayout.vue` (`inertiaPages`) agar link-nya `<Link>`, dan tab admin terkait.
4. **Update test**: ganti `assertSee` menjadi `assertInertia(...)`.
5. **Hapus Blade lama** hanya setelah gate lulus.

### Checklist halaman baru
- [ ] Controller `Inertia::render` + props aman (tanpa model mentah)
- [ ] Page name cocok huruf besar/kecil
- [ ] Pakai layout + kelas CSS yang ada
- [ ] Form `useForm`, error per field
- [ ] Empty state + loading/disabled state
- [ ] Responsif 360px & desktop
- [ ] Navigasi: `<Link>` untuk Inertia, `<a>` untuk Blade/eksternal
- [ ] Test `assertInertia` + otorisasi (lintas wedding bila relevan)
- [ ] `php artisan test`, `vue-tsc`, `npm run build`, `pint` bersih

---

## 14. Technical Debt & Langkah Selanjutnya

1. **Admin belum semua Inertia:** `settings`, `users`, `vendor-categories`, `gift-templates`, `budget-scenarios`, `account/password`, `devices` masih Blade. Setelah semua jadi Vue, ubah `AdminLayout`/tab sepenuhnya ke `<Link>` agar panel admin tanpa reload.
2. **Timeline Gantt masih Blade** (`planner/pages/timeline.blade.php` + `layouts/planner.blade.php`).
3. **Dua backend CRUD** (`PlannerResourceController` web vs `Api\WeddingResourceController` JSON) menduplikasi logika; risiko bug ganda.
4. **Komponen reusable belum dipecah:** banyak markup berulang di page besar (mis. `Vendors/Index.vue` ~56 KB, `Admin MasterData Vendors` ~56 KB). Belum ada `Components/domain`.
5. **Tidak ada Tailwind/lucide/chart.js** meski dokumen migrasi lama menyebutnya. Jangan menambah dependensi tanpa diskusi.
6. **Durasi sesi tidak konsisten** (idle 30 hari vs absolute 7 hari).
7. **`ExampleTest`** bertentangan dengan perilaku `/` saat ini.
8. **`welcome.blade.php`, `layouts/auth.blade.php`, dan blok `cities` di `admin/master-data/index.blade.php`** kemungkinan sudah tidak terpakai.
9. **Bundle besar** (single chunk > 500 KB) karena eager import semua Pages; bisa dipertimbangkan code-splitting nanti.

---

## 15. Dokumen Referensi Lain

Di root repo (di luar `apps/`):
- `MIGRASI LARAVEL VUE INERTIA.md` — panduan migrasi bertahap (sebagian sudah dijalankan).
- `readme.md` — BRD, aturan bisnis (BRL-01..10), spesifikasi modul, NFR.
- `tech.md` — prompt implementasi awal.
- `vendor.md` — spesifikasi direktori vendor, kategori & schema field.
- `landingpage.md`, `migrasi-info.md`.

Dokumen ini (`apps/arsitektur.md`) adalah **sumber utama untuk memahami kode aktual**. Jika dokumen lama bertentangan dengan dokumen ini, ikuti **kode + arsitektur.md** dan perbarui dokumen lama.


---

# Bagian II — README Produk: BRD, Aturan Bisnis, Spesifikasi Modul

# 💍 Wedding Planner — Bismillah Nikah

Aplikasi web publik untuk membantu calon pengantin merencanakan pernikahan: anggaran, tabungan, timeline, seserahan, administrasi, vendor, tamu, rundown, dan playlist, dalam satu tempat.

> **Status dokumen:** Draft v0.1 — BRD + analisa proses bisnis dari spreadsheet `Wedding Planner (Bismillah Nikah)` + rancangan teknis + rekomendasi UI/UX.

---

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [BRD (Business Requirements)](#2-brd-business-requirements)
3. [Analisa Proses Bisnis dari Spreadsheet](#3-analisa-proses-bisnis-dari-spreadsheet)
4. [Spesifikasi Fungsional per Modul](#4-spesifikasi-fungsional-per-modul)
5. [Autentikasi & Manajemen Sesi](#5-autentikasi--manajemen-sesi)
6. [Arsitektur & Tech Stack](#6-arsitektur--tech-stack)
7. [Desain Database](#7-desain-database-mysql)
8. [Desain API & Format JSON](#8-desain-api--format-json)
9. [Komponen UI Reusable](#9-komponen-ui-reusable-blade-components)
10. [Rekomendasi UI/UX](#10-rekomendasi-uiux)
11. [Alur Pengguna (Flow)](#11-alur-pengguna-flow)
12. [Non-Functional Requirements](#12-non-functional-requirements)
13. [Roadmap](#13-roadmap)
14. [Asumsi & Pertanyaan Terbuka](#14-asumsi--pertanyaan-terbuka)
15. [Setup Development](#15-setup-development)

---

## 1. Ringkasan Produk

| Item | Keterangan |
|---|---|
| **Masalah** | Calon pengantin merencanakan pernikahan lewat spreadsheet yang rapuh: rumus mudah rusak, tidak nyaman di HP, tidak bisa dikerjakan berdua secara rapi, dan tidak ada pengingat. |
| **Solusi** | Aplikasi web responsif (mobile-first) dengan 11 modul terintegrasi, data tersimpan per akun, bisa dibuka dari mana saja. |
| **Target pengguna** | Calon pengantin (CPP/CPW) di Indonesia, termasuk pasangan dengan budget kecil (skenario mulai Rp10 juta) hingga besar (Rp100 juta). |
| **Nilai utama** | Satu sumber data, ringkasan otomatis di Dashboard, dan kontrol anggaran yang jelas. |

### Menu Utama

| # | Menu | Fungsi singkat |
|---|---|---|
| 1 | Dashboard | Ringkasan: hitung mundur, progres tugas, budget, tabungan |
| 2 | Timeline | Checklist persiapan dengan jadwal dan status |
| 3 | Skenario Budget | Template alokasi budget (10/20/30/50/75/100 jt) |
| 4 | Anggaran Pernikahan | Pencatatan tagihan dan pembayaran per acara |
| 5 | Target Tabungan | Tabungan bulanan kedua calon vs target |
| 6 | List Seserahan | Daftar barang, harga, link beli, status |
| 7 | List Administrasi | Checklist dokumen KUA dan catatan syarat |
| 8 | Kontak Vendor | Rencana vendor dan vendor fix |
| 9 | List Tamu | Tamu per sisi mempelai dan kategori |
| 10 | Rundown Acara | Susunan acara lamaran dan akad/resepsi |
| 11 | Playlist Pernikahan | Daftar lagu per momen acara |

---

## 2. BRD (Business Requirements)

### 2.1 Tujuan Bisnis

- Menyediakan alat perencanaan pernikahan yang **mudah dipakai di HP** oleh pasangan awam.
- Mengurangi risiko **over-budget** lewat visibilitas tagihan, pembayaran, dan sisa tagihan.
- Menyediakan **jalur onboarding rendah hambatan** (nomor HP, Google, email).
- Menjadi dasar produk yang bisa dikembangkan (kolaborasi pasangan, template, monetisasi).

### 2.2 Ruang Lingkup

**In scope (MVP):** registrasi dan login 3 jalur, 11 modul di atas, satu pernikahan per akun, ekspor dasar (PDF/CSV), responsif mobile.

**Out of scope (MVP):** pembayaran online, marketplace vendor, undangan digital, RSVP publik, aplikasi native.

### 2.3 Persona

| Persona | Kebutuhan | Perangkat |
|---|---|---|
| **Calon pengantin (pemilik)** | Membuat dan mengelola seluruh rencana | HP (dominan), laptop |
| **Pasangan (kolaborator)** | Ikut melihat dan mengedit data bersama | HP |
| **Keluarga/WO (fase 2)** | Hanya melihat rundown atau list tamu | HP |

### 2.4 Kebutuhan Bisnis Utama

| ID | Kebutuhan | Prioritas |
|---|---|---|
| BR-01 | Aplikasi berjalan publik; pengguna wajib registrasi dan login | Must |
| BR-02 | Registrasi via **nomor HP**, **Google**, dan **email + password** | Must |
| BR-03 | Sesi login berlaku **1 bulan**, setelah itu login ulang (konsep refresh token) | Must |
| BR-04 | 11 menu utama tersedia sesuai tabel di atas | Must |
| BR-05 | Data milik user terisolasi (user lain tidak bisa melihat) | Must |
| BR-06 | Responsif dan nyaman di layar HP | Must |
| BR-07 | Pasangan bisa berbagi satu rencana pernikahan | Should |
| BR-08 | Pengingat tugas mendekati deadline (WhatsApp/email) | Could |

---

## 3. Analisa Proses Bisnis dari Spreadsheet

Hasil pembacaan file `Copy of New Wedding Planner (Bismillah Nikah).xlsx` (11 sheet).

### 3.1 Peta Hubungan Antar Modul

```mermaid
flowchart LR
    SB[Skenario Budget] -->|pilih template| AP[Anggaran Pernikahan]
    TT[Target Tabungan] -->|terkumpul vs target| D[Dashboard]
    AP -->|total tagihan, dibayar, sisa| D
    TL[Timeline] -->|progres tugas, H-minus| D
    SS[List Seserahan] -->|estimasi biaya| AP
    AD[List Administrasi] -->|status dokumen| TL
    VK[Kontak Vendor] -->|vendor fix| AP
    LT[List Tamu] -->|jumlah tamu| AP
    LT --> RA[Rundown Acara]
    PL[Playlist] --> RA
```

**Temuan penting:** di Excel, modul tampak berdiri sendiri. Di aplikasi, keterkaitan di atas harus **otomatis** (misalnya total seserahan mengalir ke anggaran, vendor yang di-FIX muncul sebagai baris anggaran).

### 3.2 Analisa per Sheet

| Sheet | Struktur data di Excel | Logika bisnis yang ditemukan |
|---|---|---|
| **Dashboard** | Nama pasangan, tanggal pernikahan, hitung mundur ("-35 Days"), catatan | Hitung mundur = tanggal nikah − hari ini |
| **Timeline** | 44 tugas: nama, start, end, durasi (hari), status (`Selesai`/`Proses`), checkbox; Gantt 8 minggu dengan kolom harian | Tugas dijadwalkan antara tanggal rencana dibuat dan tanggal pernikahan; perubahan tanggal pernikahan menawarkan penjadwalan ulang tugas yang belum selesai |
| **Skenario Budget** | 6 template (10/20/30/50/75/100 jt), masing-masing 10 pos | Total tiap template harus sama dengan nominalnya; pos berubah sesuai level (mis. 10 jt: rias sendiri, pengisi acara keluarga = Rp0) |
| **Anggaran Pernikahan** | 3 tabel: Lamaran, Akad, Resepsi. Kolom: Tagihan Awal, DP/Lunas, Termin 1, Termin 2, Total Dibayar, Sisa | Sisa = Tagihan − Total Dibayar; ringkasan per acara dan grafik |
| **Target Tabungan** | Per bulan, per mempelai (pria/wanita); target dan terkumpul | Terkumpul = Σ setoran kedua pihak; progres = terkumpul / target |
| **List Seserahan** | Kebutuhan, link beli, harga, kategori, status | Estimasi biaya = Σ harga; dikelompokkan per kategori |
| **List Administrasi** | 15 dokumen + status (`Selesai`/`Belum`) + panduan syarat nikah | Checklist; kolom nominal, detail, jumlah tersedia tapi kosong |
| **Kontak Vendor** | Rencana vendor (kategori, nama, telp, PIC, action) dan tabel "Fix Kerjasama" | Tabel Fix = baris dengan Action `FIX` (data turunan) |
| **List Tamu** | Dua sisi (pria/wanita) × 6 kategori (Teman, Kolega, Keluarga, Tetangga, Teman Orang Tua, VIP) | Hanya counter per kategori; belum ada daftar nama |
| **Rundown Acara** | 2 rundown: Lamaran (11 item), Akad+Resepsi (22 item). Kolom: waktu, acara, PIC, keterangan, highlights, checkbox | Urutan berdasarkan waktu; ada checkbox selesai |
| **List Lagu** | No, judul, penyanyi (8 lagu) | Lagu dipetakan ke momen (Akad, dll.) |

### 3.3 Masalah Data & Rumus di Excel yang Harus Diperbaiki di Aplikasi

Ini bagian penting karena bila disalin mentah ke aplikasi, bug akan ikut terbawa.

| # | Temuan | Dampak | Solusi di aplikasi |
|---|---|---|---|
| 1 | **"Subtotal Kategori"** di Anggaran bernilai Rp19.050.000 (Lamaran) dan Rp161.000.000 (Resepsi), padahal total tagihan tabelnya Rp7.150.000 dan Rp66.400.000. Angka itu tampaknya menjumlahkan **semua kolom** (tagihan + DP + termin + dibayar + sisa) | Total anggaran **menggelembung** (Rp181,85 jt vs seharusnya Rp74,15 jt) | Hitung dari satu sumber: `tagihan`, `dibayar` (Σ pembayaran), `sisa = tagihan − dibayar` |
| 2 | **Target Tabungan:** ada baris sampah `9000 / 9000` dan `9000 / 90000`. Terkumpul Rp47.617.000 = Rp47.500.000 setoran + Rp117.000 data salah | Progres tabungan tidak akurat | Validasi input (nominal wajib bermakna, min Rp1.000) dan tabel transaksi, bukan sel bebas |
| 3 | **Mahar** (Rp3.000.000) tercatat di anggaran **Resepsi**, padahal secara proses termasuk **Akad** | Laporan per acara salah | Kategori anggaran wajib terhubung ke acara; sediakan default kategori per acara |
| 4 | Status tidak konsisten: `Selesai`, `Proses`, `On Proses`, `Belum`, `FIX` | Sulit difilter dan dihitung | Gunakan **enum** baku: `todo`, `in_progress`, `done` (tampilan: Belum, Proses, Selesai) |
| 5 | Nama pasangan tidak konsisten: Dashboard "Naura & Naufal", Timeline "Sinta & Arif" | Data ganda | Nama sekali input di profil pernikahan |
| 6 | Kontak Vendor berisi data dummy (telepon `123`, PIC `sdvscv`); tabel "Fix" menduplikasi tabel rencana | Data ganda dan tidak valid | Satu tabel vendor + status; tampilan "Fix" adalah filter. Validasi format nomor telepon |
| 7 | Estimasi seserahan Rp4.578.500 dihitung dari semua barang, tidak membedakan sudah dibeli atau belum | Kurang berguna untuk kontrol | Tampilkan dua angka: **total estimasi** dan **sudah dibeli** |
| 8 | Skenario budget tidak punya nilai "pakai skenario ini" | Skenario tidak mengalir ke anggaran | Tombol **"Terapkan ke Anggaran"** yang membuat baris anggaran dari template |
| 9 | Timeline: tugas bertanggal sama/tumpang tindih, tidak ada penanggung jawab dan pengingat | Tidak ada akuntabilitas | Tambah `assignee` (CPP/CPW/keluarga), `due_date`, pengingat |
| 10 | List Tamu hanya counter, tanpa nama, kontak, RSVP | Tidak bisa dipakai nyata | Ubah menjadi daftar tamu per orang; counter dihitung otomatis |
| 11 | Pas foto 2x3 / 3x4 / 4x6 tercatat sebagai item terpisah; catatan syarat nikah berupa satu paragraf panjang | Sulit dibaca | Simpan sebagai checklist bertingkat dan panduan yang bisa dilipat |
| 12 | Kolom Highlights di Rundown berisi poin dengan tanda `-` dalam satu sel | Sulit diedit | Simpan sebagai array JSON (`highlights: []`) |

### 3.4 Aturan Bisnis (Business Rules)

| ID | Aturan |
|---|---|
| BRL-01 | Satu akun memiliki minimal satu `wedding`; MVP dibatasi satu. |
| BRL-02 | Semua nominal disimpan sebagai **integer Rupiah** (tanpa desimal). |
| BRL-03 | `sisa_tagihan = tagihan_awal − Σ pembayaran` dan tidak boleh negatif tanpa peringatan. |
| BRL-04 | `total_dibayar = Σ pembayaran` (DP/Lunas, Termin 1, Termin 2, dst.). Termin dibuat sebagai baris pembayaran, **tidak dibatasi 2**. |
| BRL-05 | Progres tabungan = `Σ setoran / target × 100`, maksimal ditampilkan 100% (kelebihan ditampilkan terpisah). |
| BRL-06 | Hitung mundur = `tanggal_pernikahan − hari ini`; bernilai negatif tampilkan "Sudah berlalu". |
| BRL-07 | Total skenario budget wajib sama dengan nominal skenarionya (validasi seeding). |
| BRL-08 | Vendor berstatus `fix` otomatis ditawarkan menjadi item anggaran. |
| BRL-09 | Tamu dihitung per sisi mempelai dan kategori; total tamu dipakai sebagai acuan catering. |
| BRL-10 | Data hanya bisa diakses oleh anggota `wedding` terkait (otorisasi per baris). |

---

## 4. Spesifikasi Fungsional per Modul

### 4.1 Dashboard
- Kartu: **hitung mundur H-xx**, progres timeline (%), budget (total / dibayar / sisa), tabungan (terkumpul / target), seserahan (selesai / total), administrasi (selesai / total).
- Daftar **"Tugas berikutnya"** (3-5 tugas terdekat) dan **"Tagihan jatuh tempo"**.
- Semua angka dihitung dari modul lain (tidak diinput manual).

### 4.2 Timeline
- CRUD tugas: nama, tanggal mulai, tanggal selesai, status, penanggung jawab, catatan.
- Dua tampilan: **Daftar** (default di HP) dan **Gantt mingguan** dengan rentang 8 minggu, header tanggal/hari, highlight hari ini, serta bar tugas berwarna sesuai status; kalender dapat digeser horizontal di HP.
- Gantt menampilkan tanggal mulai/selesai, durasi, status, dan checkbox selesai; perubahan status tidak memuat ulang halaman.
- Cari berdasarkan nama atau catatan tugas; pencarian dan filter status berlaku di kedua tampilan.
- Template bawaan 44 tugas dijadwalkan dari tanggal pembuatan rencana (default hari ini) hingga hari pernikahan; tanggal pembuatan anggaran tidak digunakan sebagai acuan.
- Jika tanggal pernikahan berubah, pengguna dapat memilih untuk menjadwalkan ulang tugas yang belum selesai; tugas yang sudah selesai tidak diubah.
- Filter status: semua, belum, proses, selesai.

### 4.3 Skenario Budget
- Pilih skenario (10, 20, 30, 50, 75, 100 jt) dan lihat rincian 10 pos.
- **Bandingkan** dua skenario berdampingan.
- Aksi **Terapkan ke Anggaran**.
- Data template read-only (seed); user boleh menyalin lalu mengubah.

### 4.4 Anggaran Pernikahan
- Tiga acara: **Lamaran, Akad, Resepsi** (dapat ditambah acara lain, mis. siraman).
- Item anggaran: kategori, nama, tagihan awal, vendor (opsional).
- **Pembayaran** per item: tanggal, jenis (DP/Lunas/Termin), nominal, catatan, bukti (fase 2).
- Ringkasan per acara dan keseluruhan + grafik (donat per kategori, batang dibayar vs sisa).
- Peringatan bila total anggaran melewati target budget.

### 4.5 Target Tabungan
- Target total dan periode (bulan mulai - bulan akhir).
- Setoran per bulan per mempelai (transaksi).
- Grafik progres, serta estimasi **"perlu menabung Rp X per bulan"** untuk sisa waktu.

### 4.6 List Seserahan
- Item: nama, link pembelian, harga, kategori, status (belum/proses/selesai), catatan.
- Kelompok kategori (alat salat, make up & skin care, peralatan mandi, pakaian dalam, pakaian luar, kebutuhan lain).
- Total estimasi, total sudah dibeli, dan progres.
- Tempel link marketplace: tampilkan nama domain dan ikon, buka di tab baru.
- Master template berisi 37 barang dari tab `List Seserahan` di workbook, dengan estimasi awal Rp4.578.500.
- Saat skenario anggaran pertama kali diterapkan, salin template ke daftar seserahan rencana tersebut dengan status `Belum`; penerapan skenario berikutnya tidak menimpa atau menggandakan daftar yang sudah ada.

### 4.7 List Administrasi
- Checklist dokumen dengan status, catatan, dan nominal biaya (opsional).
- Template 15 dokumen; **panduan syarat nikah** sebagai panel yang bisa dilipat.
- Indikator "x dari y dokumen siap".

### 4.8 Kontak Vendor
- Vendor: kategori (venue, dekorasi, WO, MUA, catering, fotografi, attire, hand bouquet, MC, entertainment), nama, telepon, PIC, status (`kandidat`, `negosiasi`, `fix`), catatan.
- Tombol **telepon** dan **WhatsApp** (`tel:` dan `wa.me`).
- Tab **Kandidat** dan **Fix Kerjasama** (filter dari tabel yang sama).

### 4.9 List Tamu
- Tamu: nama, sisi (pria/wanita), kategori (teman, kolega, keluarga, tetangga, teman orang tua, VIP), nomor HP, jumlah orang, status RSVP (fase 2), catatan.
- Ringkasan otomatis per sisi × kategori.
- Impor CSV dan ekspor.

### 4.10 Rundown Acara
- Dua rundown: **Lamaran** dan **Akad & Resepsi** (struktur yang sama, field `event_type`).
- Item: urutan, jam mulai - selesai, acara, PIC, keterangan, highlights (array), status selesai.
- Urut ulang dengan drag-and-drop; peringatan bila jam tumpang tindih.
- Mode **Hari-H** (tampilan besar, fokus ke acara berjalan dan berikutnya).

### 4.11 Playlist Pernikahan
- Lagu: judul, penyanyi, momen (akad, masuk, makan, penutup), link (opsional).
- Form tambah lagu dapat mencari video melalui YouTube Data API v3; hasil dan lagu tersimpan menampilkan thumbnail. Setelah memilih hasil, judul, channel/artis, dan URL YouTube terisi otomatis. Momen acara tetap dipilih sebelum menyimpan.
- Urut ulang dan kelompokkan per momen.

---

## 5. Autentikasi & Manajemen Sesi

### 5.1 Jalur Registrasi / Login

| Jalur | Mekanisme | Catatan |
|---|---|---|
| **Nomor HP** | OTP 6 digit via WhatsApp/SMS, berlaku 5 menit, maksimal 5 percobaan | Normalisasi ke format `+62…`; rate limit per nomor dan per IP |
| **Google** | OAuth 2.0 via Laravel Socialite | Akun digabung bila email sudah ada |
| **Website (email + password)** | Form daftar dan login, verifikasi email | Password minimal 8 karakter, hash Argon2id/bcrypt |

Satu pengguna dapat menautkan lebih dari satu metode (tabel `auth_identities`), sehingga tidak terbentuk akun ganda.

### 5.2 Sesi 1 Bulan dengan Refresh Token

Kebutuhan awal: *"login di-reset 1 bulan sekali, konsep refresh token."* Rancangan yang disarankan:

| Komponen | Nilai | Keterangan |
|---|---|---|
| Access token / sesi aktif | 15-60 menit | Diperbarui otomatis |
| Refresh token | **30 hari** (absolute expiry) | Disimpan **hash** di DB, dikirim lewat cookie `HttpOnly; Secure; SameSite=Lax` |
| Rotasi | Setiap refresh menghasilkan token baru, token lama dicabut | Bila token lama dipakai ulang, seluruh keluarga token dicabut (deteksi pencurian) |
| Setelah 30 hari | Wajib login ulang | Refresh token tidak diperpanjang melewati batas absolut |

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as Laravel App
    participant DB as MySQL
    B->>A: Login (HP/Google/Email)
    A->>DB: Simpan refresh_token (hash, exp = +30 hari)
    A-->>B: Access token/session + cookie refresh (HttpOnly)
    B->>A: Request (access token kedaluwarsa)
    A-->>B: 401
    B->>A: POST /auth/refresh (cookie)
    A->>DB: Validasi, rotasi token baru, cabut yang lama
    A-->>B: Access token baru + refresh baru
    Note over B,A: Setelah 30 hari sejak login → refresh ditolak → login ulang
```

> **Catatan keputusan:** bila aplikasi murni Blade (server-rendered), cara paling sederhana dan aman adalah **session cookie Laravel dengan lifetime 30 hari**. Skema access/refresh token di atas baru perlu bila ada klien JS/mobile yang memakai API. Lihat [Pertanyaan Terbuka](#14-asumsi--pertanyaan-terbuka).

### 5.3 Keamanan

- Rate limiting (`throttle`) untuk login, OTP, dan refresh.
- Proteksi CSRF, XSS (escape Blade), SQL injection (Eloquent/binding).
- Otorisasi memakai **Policy** dan global scope `wedding_id`.
- Audit log login (waktu, IP, perangkat) dan halaman "Perangkat yang login" untuk mencabut sesi.

---

## 6. Arsitektur & Tech Stack

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Backend | **Laravel 11+** (PHP 8.3) | Sesuai kebutuhan; ekosistem auth dan queue matang |
| Database | **MySQL 8.0** (InnoDB, `utf8mb4`) | Umum tersedia di hosting, dukungan tipe `JSON`, transaksi dan foreign key lewat InnoDB |
| Frontend | **Blade + Tailwind CSS** + **Alpine.js** | Ringan, mobile-friendly, tanpa build SPA berat |
| Interaktivitas data | `fetch` ke endpoint JSON (Alpine) atau **Livewire** | Lihat catatan di bawah |
| Auth | Laravel **Socialite** (Google), paket OTP kustom, **Sanctum** bila perlu token | |
| Queue | Redis + Laravel Queue/Horizon | Kirim OTP, email, pengingat |
| Penyimpanan file | S3-compatible (fase 2) | Bukti bayar |
| Deploy | Docker, Nginx, PHP-FPM, CI GitHub Actions | |

### 6.1 Arsitektur Aplikasi

```mermaid
flowchart TB
    U[Browser / HP] --> N[Nginx]
    N --> L[Laravel App]
    L --> P[(MySQL)]
    L --> R[(Redis: cache, queue, rate limit)]
    L --> G[Google OAuth]
    L --> W[Gateway WhatsApp/SMS OTP]
    L --> Q[Queue Worker: OTP, email, reminder]
```

### 6.2 Struktur Folder (usulan)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/            # PhoneAuth, GoogleAuth, EmailAuth, TokenRefresh
│   │   └── Wedding/         # Dashboard, Timeline, Budget, ...
│   ├── Requests/            # FormRequest validasi per modul
│   └── Resources/           # JSON Resource (format list)
├── Models/
├── Policies/
├── Services/                # BudgetCalculator, SavingsCalculator, TimelineGenerator
└── Support/Money.php        # format Rupiah
resources/views/
├── components/              # komponen Blade reusable
├── layouts/
└── pages/                   # satu folder per modul
database/
├── migrations/
└── seeders/                 # template timeline, skenario budget, administrasi, rundown
routes/
├── web.php
└── api.php
```

### 6.3 Prinsip Desain

- **Controller tipis**, logika hitung di `Services` (mudah di-unit-test).
- **Form Request** untuk semua validasi; **API Resource** untuk keluaran JSON konsisten.
- **Seeder template** (timeline, skenario, administrasi, rundown) agar akun baru langsung berisi contoh yang bisa diubah.
- Setiap tabel data user memiliki `wedding_id`; semua query dibatasi global scope.

---

## 7. Desain Database (MySQL)

### 7.1 ERD

```mermaid
erDiagram
    users ||--o{ auth_identities : has
    users ||--o{ refresh_tokens : has
    users ||--o{ wedding_members : joins
    weddings ||--o{ wedding_members : has
    weddings ||--o{ timeline_tasks : has
    weddings ||--o{ budget_items : has
    budget_items ||--o{ payments : has
    weddings ||--o{ savings_entries : has
    weddings ||--o{ gift_items : has
    weddings ||--o{ admin_documents : has
    weddings ||--o{ vendors : has
    vendors ||--o{ budget_items : "optional"
    weddings ||--o{ guests : has
    weddings ||--o{ rundown_items : has
    weddings ||--o{ playlist_songs : has
    budget_scenarios ||--o{ budget_scenario_items : has
```

### 7.2 Tabel Utama

| Tabel | Kolom penting |
|---|---|
| `users` | `id`, `name`, `email` (nullable, unique), `phone` (nullable, unique), `email_verified_at`, `phone_verified_at`, `password` (nullable) |
| `auth_identities` | `user_id`, `provider` (`phone`/`google`/`email`), `provider_uid`, unique(`provider`,`provider_uid`) |
| `refresh_tokens` | `user_id`, `token_hash`, `family_id`, `expires_at`, `revoked_at`, `replaced_by`, `ip`, `user_agent` |
| `otp_codes` | `phone`, `code_hash`, `expires_at`, `attempts`, `consumed_at` |
| `weddings` | `id`, `owner_id`, `groom_name`, `bride_name`, `wedding_date`, `total_budget`, `savings_target`, `timeline_start_date` |
| `wedding_members` | `wedding_id`, `user_id`, `role` (`owner`/`partner`/`viewer`) |
| `timeline_tasks` | `wedding_id`, `title`, `start_date`, `end_date`, `status`, `assignee`, `notes`, `sort_order` |
| `budget_scenarios` | `id`, `amount` (10jt…100jt), `name` |
| `budget_scenario_items` | `scenario_id`, `label`, `amount`, `sort_order` |
| `budget_items` | `wedding_id`, `event` (`lamaran`/`akad`/`resepsi`), `category`, `name`, `amount_due` (bigint), `vendor_id` (nullable) |
| `payments` | `budget_item_id`, `type` (`dp`/`lunas`/`termin`), `amount`, `paid_at`, `note` |
| `savings_entries` | `wedding_id`, `owner_side` (`groom`/`bride`), `month` (date), `amount` |
| `gift_items` | `wedding_id`, `name`, `purchase_url`, `price`, `category`, `status`, `note` |
| `admin_documents` | `wedding_id`, `name`, `status`, `amount` (nullable), `note` |
| `vendors` | `wedding_id`, `category`, `name`, `phone`, `pic`, `status`, `note` |
| `guests` | `wedding_id`, `name`, `side` (`groom`/`bride`), `category`, `phone`, `pax`, `rsvp_status`, `note` |
| `rundown_items` | `wedding_id`, `event_type` (`lamaran`/`akad_resepsi`), `sort_order`, `start_time`, `end_time`, `title`, `pic`, `description`, `highlights` (**json**), `is_done` |
| `playlist_songs` | `wedding_id`, `title`, `artist`, `moment`, `url`, `sort_order` |

### 7.3 Catatan Desain

- **Engine & charset:** InnoDB, `utf8mb4` / `utf8mb4_unicode_ci` (aman untuk emoji dan nama non-Latin).
- **Uang:** `unsignedBigInteger` Rupiah. Hindari `float`/`double`.
- **Enum:** gunakan `string` + cast Enum PHP (lebih mudah diubah lewat migrasi daripada kolom `ENUM` native MySQL).
- **Kolom `JSON`:** hanya untuk data yang memang berstruktur lentur (mis. `highlights`); jangan dipakai menggantikan relasi.
- **Indeks:** `(wedding_id, status)`, `(wedding_id, event)`, `(wedding_id, side, category)`.
- **Soft delete** pada tabel yang sering salah hapus (tamu, vendor, anggaran).
- **Nilai turunan** (total, sisa, progres) dihitung lewat query/service, bukan disimpan, supaya selalu sinkron.

---

## 8. Desain API & Format JSON

Kebutuhan: *"list data menggunakan JSON data."* Semua daftar diambil lewat endpoint JSON dengan format seragam, sehingga komponen tabel/kartu bisa dipakai ulang.

### 8.1 Konvensi

- Prefix: `/api/v1`, autentikasi sesi/token, semua data otomatis dibatasi `wedding` milik user.
- Paginasi, filter, dan urutan lewat query string: `?page=1&per_page=20&status=done&sort=-start_date&q=catering`.

### 8.2 Contoh Respons List

```json
{
  "data": [
    {
      "id": 12,
      "name": "Catering",
      "event": "resepsi",
      "amount_due": 25000000,
      "total_paid": 15000000,
      "remaining": 10000000,
      "payments": [
        { "id": 1, "type": "dp", "amount": 5000000, "paid_at": "2026-03-10" },
        { "id": 2, "type": "termin", "amount": 10000000, "paid_at": "2026-05-02" }
      ]
    }
  ],
  "meta": { "page": 1, "per_page": 20, "total": 8 },
  "summary": { "amount_due": 66400000, "total_paid": 28200000, "remaining": 38200000 }
}
```

### 8.3 Contoh Respons Error

```json
{
  "message": "Data tidak valid.",
  "errors": { "amount_due": ["Nominal harus lebih dari 0."] }
}
```

### 8.4 Endpoint Utama

| Modul | Endpoint |
|---|---|
| Auth | `POST /auth/phone/request-otp`, `POST /auth/phone/verify`, `GET /auth/google/redirect`, `GET /auth/google/callback`, `POST /auth/register`, `POST /auth/login`, `POST /auth/refresh`, `POST /auth/logout` |
| Dashboard | `GET /dashboard/summary` |
| Timeline | `GET/POST /timeline-tasks`, `PATCH/DELETE /timeline-tasks/{id}` |
| Skenario | `GET /budget-scenarios`, `GET /budget-scenarios/{id}`, `POST /budget-scenarios/{id}/apply` |
| Anggaran | `GET/POST /budget-items`, `PATCH/DELETE /budget-items/{id}`, `POST /budget-items/{id}/payments` |
| Tabungan | `GET/POST /savings-entries`, `PATCH/DELETE /savings-entries/{id}` |
| Seserahan | `GET/POST /gift-items`, `PATCH/DELETE /gift-items/{id}` |
| Administrasi | `GET/POST /admin-documents`, `PATCH /admin-documents/{id}` |
| Vendor | `GET/POST /vendors`, `PATCH/DELETE /vendors/{id}` |
| Tamu | `GET/POST /guests`, `POST /guests/import`, `PATCH/DELETE /guests/{id}` |
| Rundown | `GET/POST /rundown-items`, `PATCH/DELETE /rundown-items/{id}`, `POST /rundown-items/reorder` |
| Playlist | `GET/POST /playlist-songs`, `PATCH/DELETE /playlist-songs/{id}`, `POST /playlist-songs/reorder` |

---

## 9. Komponen UI Reusable (Blade Components)

Kebutuhan: *"buat komponen untuk tampilan yang berulang."* Spreadsheet menunjukkan pola yang sama berulang di hampir semua menu, sehingga cukup beberapa komponen:

| Komponen | Dipakai di | Props utama |
|---|---|---|
| `<x-layout.app>` | Semua halaman | `title`, sidebar + bottom nav |
| `<x-nav.sidebar>` / `<x-nav.bottom-bar>` | Layout | daftar menu aktif |
| `<x-page-header>` | Semua modul | `title`, `subtitle`, slot aksi |
| `<x-stat-card>` | Dashboard, ringkasan | `label`, `value`, `hint`, `icon` |
| `<x-progress-bar>` | Tabungan, timeline, seserahan | `value`, `max`, `tone` |
| `<x-data-list>` | Semua daftar | `endpoint`, `columns`, `filters`; tampil **tabel di desktop, kartu di HP** |
| `<x-status-badge>` | Timeline, seserahan, dokumen, vendor | `status` (warna & label baku) |
| `<x-money>` | Anggaran, tabungan, seserahan | `amount` → "Rp25.000.000" |
| `<x-form.input>` / `select` / `money-input` / `date` | Semua form | `label`, `name`, `error` |
| `<x-modal>` / `<x-bottom-sheet>` | Form tambah/ubah | modal di desktop, sheet dari bawah di HP |
| `<x-empty-state>` | Daftar kosong | `title`, `cta` |
| `<x-checklist-item>` | Administrasi, timeline, rundown | `checked`, `label` |
| `<x-confirm-dialog>` | Hapus data | pesan konsekuensi |
| `<x-toast>` | Notifikasi simpan/gagal | `type`, `message` |
| `<x-chart>` | Dashboard, anggaran, tabungan | `type`, `data` |
| `<x-payment-timeline>` | Anggaran | daftar pembayaran per item |

**Aturan:** tidak ada HTML tabel/form yang ditulis ulang di halaman; semua melewati komponen di atas. Warna dan label status didefinisikan **satu tempat** (`StatusEnum` + `x-status-badge`).

---

## 10. Rekomendasi UI/UX

### 10.1 Prinsip Utama

1. **Mobile-first.** Mayoritas pengguna membuka dari HP; spreadsheet aslinya bahkan memperingatkan bahwa fiturnya hanya optimal di laptop. Ini peluang terbesar aplikasi.
2. **Satu layar, satu tujuan.** Hindari tabel lebar. Di HP, ubah baris tabel menjadi **kartu**.
3. **Isi cepat, bukan isi lengkap.** Form minimal (nama + nominal), detail menyusul.
4. **Selalu tampilkan "sisa" dan "berikutnya"**, karena itu yang membantu keputusan.
5. **Tenang dan hangat.** Pernikahan sudah penuh tekanan; UI tidak boleh terasa seperti laporan keuangan.

### 10.2 Navigasi

| Perangkat | Pola |
|---|---|
| **HP** | **Bottom navigation** 4 menu + "Lainnya": Beranda, Timeline, Anggaran, Tabungan, Lainnya. Sisa 7 menu masuk ke halaman *Lainnya* (grid ikon). |
| **Tablet/desktop** | Sidebar kiri berisi 11 menu, mengikuti urutan spreadsheet |

11 menu terlalu banyak untuk bottom bar, jadi kelompokkan:

| Grup | Menu |
|---|---|
| **Keuangan** | Skenario Budget, Anggaran, Target Tabungan |
| **Persiapan** | Timeline, Administrasi, Seserahan, Vendor |
| **Hari-H** | Tamu, Rundown, Playlist |

### 10.3 Dashboard

- **Hero** hitung mundur ("**35 hari lagi**") dengan nama pasangan; ini elemen emosional yang paling kuat.
- Empat kartu ringkas: Budget, Tabungan, Tugas, Dokumen, masing-masing dengan progress bar dan angka sisa.
- **"Yang perlu dikerjakan sekarang"**: 3 tugas dan tagihan terdekat, bisa langsung dicentang.
- Hindari memuat semua grafik di layar pertama di HP; gunakan grafik kecil dan "Lihat detail".

### 10.4 Pola Interaksi per Modul

| Modul | Rekomendasi |
|---|---|
| **Timeline** | Default tampilan **daftar dengan checkbox besar**, dikelompokkan "Minggu ini / Berikutnya / Selesai". Gantt hanya di desktop. Tugas lewat batas ditandai merah lembut. |
| **Skenario Budget** | Pilihan skenario berupa **chip/segmented control** (10 jt … 100 jt). Tampilkan batang proporsi per pos. Tombol utama: **"Pakai skenario ini"**. |
| **Anggaran** | Tab **Lamaran / Akad / Resepsi**. Tiap item satu kartu dengan **bar bertingkat** (dibayar vs sisa). Tombol "+ Catat pembayaran" langsung di kartu. Total tetap terlihat di header (sticky). |
| **Tabungan** | Gauge/progress besar, "Kurang Rp27 jt, perlu Rp3,4 jt per bulan". Setoran dicatat lewat tombol cepat "+ Setor". Warna berbeda untuk pria dan wanita, tapi jangan bergantung pada warna saja. |
| **Seserahan** | Filter chip per kategori; kartu dengan harga dan ikon link. Centang "sudah dibeli" menghitung ulang total otomatis. |
| **Administrasi** | Checklist sederhana; panduan syarat nikah dalam **accordion**, bukan paragraf panjang. |
| **Vendor** | Kartu dengan tombol **Telepon** dan **WhatsApp** besar; badge status (Kandidat, Negosiasi, Fix). |
| **Tamu** | Pencarian cepat, filter sisi dan kategori, ringkasan sticky ("128 tamu: 70 pria / 58 wanita"). Impor kontak/CSV. |
| **Rundown** | Linimasa vertikal dengan jam di kiri; seret untuk urut ulang. **Mode Hari-H** dengan huruf besar dan sorotan acara berjalan. |
| **Playlist** | Daftar sederhana dikelompokkan per momen; seret untuk urut. |

### 10.5 Form & Input

- **Input Rupiah** dengan pemisah ribuan otomatis, keyboard numerik di HP (`inputmode="numeric"`).
- Tanggal memakai picker bawaan perangkat.
- **Bottom sheet** untuk tambah/ubah di HP, jangan pindah halaman penuh.
- Simpan otomatis atau tombol "Simpan" yang selalu terlihat; hindari kehilangan data.
- Validasi langsung dengan pesan manusiawi ("Nominal harus lebih dari Rp0"), bukan kode error.

### 10.6 Onboarding (penting untuk pengguna baru)

1. Pilih cara daftar (HP / Google / Email).
2. **Wizard 3 langkah**: nama pasangan → tanggal pernikahan → budget (pilih skenario atau isi sendiri).
3. Aplikasi membuat timeline, anggaran awal, dan checklist administrasi dari template.
4. Dashboard tidak pernah kosong; selalu ada langkah berikutnya.

Tampilkan **empty state yang ramah** dengan satu tombol aksi ("Belum ada vendor, tambahkan yang pertama").

### 10.7 Visual & Aksesibilitas

- Palet lembut (mis. sage/hijau lembut, krem, aksen emas atau rose), dengan **kontras teks minimal 4.5:1**.
- Ukuran sentuh minimal **44×44 px**; jarak antar tombol cukup.
- Jangan membedakan status hanya dengan warna: pakai **ikon + label** (✓ Selesai, ◔ Proses, ○ Belum).
- Mendukung **dark mode** (`prefers-color-scheme`) dan ukuran font yang bisa membesar.
- Bahasa Indonesia yang santai tapi sopan; format Rupiah dan tanggal Indonesia ("5 Des 2026").
- Pertimbangkan nuansa **Islami** sesuai konteks "Bismillah Nikah" (salam, tema) sebagai pilihan tema, bukan keharusan.

### 10.8 Performa & Kenyamanan

- Skeleton loading, bukan spinner kosong.
- Pembaruan optimistis saat centang tugas (UI langsung berubah, sinkron di latar).
- Paginasi atau *infinite scroll* untuk daftar panjang (tamu).
- Gambar dan ikon ringan (SVG).
- Konfirmasi sebelum menghapus + opsi **Urungkan** (undo) lewat toast.

### 10.9 Fitur Pembeda (usulan)

| Fitur | Manfaat |
|---|---|
| **Undang pasangan** (tautan/WhatsApp) | Satu rencana, dua orang; menghilangkan pemisahan data pria/wanita yang kaku |
| **Pengingat** WhatsApp/email untuk tugas dan tagihan | Menggantikan kebiasaan membuka spreadsheet |
| **Ekspor PDF** rundown dan ringkasan budget | Dibagikan ke keluarga/WO |
| **Mode baca-saja** (tautan bagikan) | Keluarga atau WO melihat rundown tanpa akun |

---

## 11. Alur Pengguna (Flow)

> Catatan: file `data/flow-weding-plan.xlsx` yang dirujuk di BRD **tidak tersedia**; alur di bawah disusun dari spreadsheet yang diunggah. Sesuaikan bila flow aslinya berbeda.

### 11.1 Alur Utama

```mermaid
flowchart TD
    A[Buka aplikasi] --> B{Sudah punya akun?}
    B -- Belum --> C[Daftar: HP / Google / Email]
    B -- Sudah --> D[Login]
    C --> E[Wizard: nama pasangan, tanggal, budget]
    E --> F[Generate template: timeline, administrasi, anggaran]
    D --> G[Dashboard]
    F --> G
    G --> H[Pilih skenario budget]
    H --> I[Anggaran: Lamaran, Akad, Resepsi]
    I --> J[Catat pembayaran vendor]
    G --> K[Timeline & Administrasi]
    G --> L[Target Tabungan]
    G --> M[Seserahan / Vendor / Tamu]
    M --> N[Rundown & Playlist]
    N --> O[Hari-H: mode rundown]
```

### 11.2 Alur Perencanaan Anggaran

```mermaid
flowchart LR
    A[Tentukan total budget] --> B[Pilih/bandingkan skenario]
    B --> C[Terapkan ke anggaran]
    C --> D[Pilih vendor & nominal tagihan]
    D --> E[Catat DP / termin / pelunasan]
    E --> F{Sisa tagihan = 0?}
    F -- Tidak --> E
    F -- Ya --> G[Item lunas]
    G --> H[Dashboard terbarui]
    D -.-> I[Cek vs tabungan terkumpul]
```

### 11.3 Alur Persiapan (Urutan Tugas dari Spreadsheet)

| Fase | Contoh tugas |
|---|---|
| **Lamaran** | Pertemuan keluarga → pilih tanggal → tetapkan anggaran → draf tamu → book vendor → cincin & kebaya → **Lamaran** |
| **Penentuan nikah** | Tentukan tanggal → daftar KUA → list seserahan → anggaran pernikahan → draf tamu |
| **Persiapan** | Book vendor → list administrasi → finalisasi seserahan → fix budget → fix tamu → moodboard → undangan → souvenir → photobooth |
| **Mendekati hari-H** | Visit venue → meeting WO (1-3) → berkas KUA → lock vendor → prewedding → fitting (final H-7) → kirim undangan → finalisasi pembayaran |

---

## 12. Non-Functional Requirements

| Kategori | Target |
|---|---|
| **Performa** | Halaman utama < 2 detik pada 4G; respons API p95 < 300 ms |
| **Ketersediaan** | 99,5% |
| **Keamanan** | HTTPS wajib, hash password/token/OTP, rate limit, kepatuhan UU PDP (persetujuan, hapus akun) |
| **Responsif** | Lebar 360 px hingga desktop; diuji di Chrome Android dan Safari iOS |
| **Aksesibilitas** | WCAG 2.1 AA untuk kontras dan target sentuh |
| **Observabilitas** | Log terstruktur, Sentry/Bugsnag, health check |
| **Backup** | Backup MySQL harian (`mysqldump`/snapshot), retensi 14-30 hari |
| **Privasi** | Data tamu dan kontak hanya bisa diakses anggota wedding; fitur ekspor/hapus data |
| **Pengujian** | Unit test untuk service hitung (anggaran, tabungan), feature test untuk otorisasi |

---

## 13. Roadmap

| Fase | Isi | Perkiraan |
|---|---|---|
| **0. Fondasi** | Setup Laravel + MySQL + Tailwind, layout, komponen dasar, CI | 1 minggu |
| **1. Auth** | Email, Google, OTP HP, sesi 30 hari, halaman perangkat | 1-2 minggu |
| **2. Inti keuangan** | Skenario, Anggaran + pembayaran, Tabungan, Dashboard | 2 minggu |
| **3. Persiapan** | Timeline, Administrasi, Seserahan, Vendor | 2 minggu |
| **4. Hari-H** | Tamu, Rundown, Playlist, mode Hari-H | 1-2 minggu |
| **5. Polish & rilis** | UX mobile, ekspor, uji, keamanan, deploy | 1-2 minggu |
| **6. Lanjutan** | Undang pasangan, pengingat, bagikan tautan, RSVP | Setelah MVP |

---

## 14. Asumsi & Pertanyaan Terbuka

**Asumsi yang dipakai di dokumen ini:**

1. "Ini website aplikasi" pada skema pendaftaran diartikan sebagai **registrasi email + password** lewat form website.
2. "List data menggunakan JSON" diartikan sebagai **daftar dimuat dari endpoint JSON** (dan kolom `JSON` hanya untuk field lentur seperti `highlights`).
3. Satu akun = satu pernikahan pada MVP.
4. Semua nominal dalam Rupiah.

**Perlu diputuskan:**

| # | Pertanyaan | Dampak |
|---|---|---|
| 1 | Apakah frontend murni Blade, atau akan ada klien JS/mobile yang memakai API? | Menentukan memakai **session cookie 30 hari** (sederhana) atau **access + refresh token** |
| 2 | Layanan OTP apa (WhatsApp resmi, Fonnte, Twilio, SMS)? | Biaya dan keandalan |
| 3 | "JSON data" artinya endpoint JSON, kolom `JSON`, atau file JSON statis? | Desain data dan endpoint |
| 4 | Apakah pasangan akan berbagi satu akun/rencana (kolaborasi)? | Model `wedding_members` dan izin |
| 5 | File `data/flow-weding-plan.xlsx` — bisa dikirim? | Menyelaraskan bagian Flow |
| 6 | Apakah ada monetisasi (gratis, premium)? | Pembatasan fitur dan arsitektur |
| 7 | Perlu bahasa lain selain Indonesia? | Lokalisasi sejak awal |
| 8 | Apakah acara lain (siraman, pengajian) perlu masuk anggaran? | Enum acara |

---

## 15. Setup Development

Seluruh aplikasi Laravel—halaman Blade dan backend—berada di folder `apps/` dalam repository `weding-plan-apps`. Aplikasi memakai Laravel 12, PHP 8.2+, serta MySQL 8. Pastikan PHP extension `pdo_mysql` aktif dan MySQL berjalan.

```bash
# 1. Masuk ke aplikasi dan install dependency
cd apps
composer install

# 2. Environment
# Windows PowerShell:
Copy-Item .env.example .env
# macOS/Linux: cp .env.example .env
php artisan key:generate
# Atur DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env.
# DB_CONNECTION=mysql, session database, dan sesi 30 hari sudah menjadi default.

# 3. Buat database MySQL (termasuk database khusus test)
mysql -u root -p -e "CREATE DATABASE wedding_planner CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE wedding_planner_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Migrasi, seed template, dan jalankan aplikasi
php artisan migrate --seed
php artisan serve
php artisan queue:work

# 5. Test, kompilasi template Blade, dan cek format kode
php artisan test
php artisan view:cache
php vendor/bin/pint --test
```

Untuk Windows PowerShell, jalankan `php vendor\bin\pint --test`. `wedding_planner_test` harus tersedia karena PHPUnit memakai database MySQL terpisah. Jalankan server dengan `php artisan serve`, lalu buka URL yang ditampilkan.

Login Google memerlukan `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` di `apps/.env`. Buat OAuth 2.0 Client ID bertipe Web application di Google Cloud Console, lalu daftarkan URI callback yang sama persis dengan `GOOGLE_REDIRECT_URI` (untuk server lokal default: `http://127.0.0.1:8000/auth/google/callback`). Pastikan `APP_URL` dan URI callback memakai host/port aplikasi yang sedang dibuka, lalu jalankan `php artisan config:clear`. Jangan kirim atau commit `GOOGLE_CLIENT_SECRET`. OTP memakai driver log untuk development; pengiriman sungguhan perlu konfigurasi `OTP_DRIVER`, `OTP_ENDPOINT`, dan `OTP_API_TOKEN` sesuai gateway. Jangan gunakan driver log di production.

Pencarian lagu playlist memerlukan YouTube Data API v3. Aktifkan API tersebut di Google Cloud Console, buat API key, lalu isi `YOUTUBE_API_KEY` di `apps/.env` dan jalankan `php artisan config:clear`. API key digunakan hanya oleh server dan jangan dikirim atau commit ke repository.

Antarmuka semua modul dirender dengan Blade dan memakai form Laravel; navigasi antar modul serta submit form CRUD menggunakan fetch inline pada layout Blade agar tidak perlu memuat ulang seluruh halaman. Form tetap berfungsi sebagai form HTML biasa jika JavaScript tidak aktif, dan tidak ada file `app.js` atau frontend terpisah. Data disimpan di MySQL. API tersedia di `/api/v1` untuk klien lain dan menggunakan sesi cookie serta perlindungan CSRF. Akses modul mensyaratkan akun terverifikasi dan wedding yang sudah dibuat melalui onboarding.

### Panel admin dan data master

Akun yang mendaftar melalui website otomatis mendapat peran `customer`. Untuk membuat superadmin pertama, isi `SUPERADMIN_EMAIL` dan `SUPERADMIN_PASSWORD` di file lokal `apps/.env`, lalu jalankan:

```powershell
php artisan migrate
php artisan config:clear
php artisan db:seed --class="Database\Seeders\SuperAdminSeeder"
```

Seeder membuat akun `administrator@gmail.com` jika belum ada, menandai emailnya terverifikasi, dan mewajibkan pergantian sandi saat login pertama. Jika akun tersebut sudah ada sebagai customer, seeder mempromosikannya dan menggunakan sandi dari environment. Sandi tidak disimpan di repository. Superadmin dapat membuat akun Admin/Customer lain melalui `/admin/users`.

Panel `/admin` menyediakan CRUD kota venue, kategori dan katalog vendor, template seserahan, serta skenario anggaran. Tambahkan kota dan kategori terlebih dahulu; onboarding customer mewajibkan pilihan kota, dan rekomendasi vendor hanya menampilkan data aktif dengan kota yang sama. Customer tetap dapat menambahkan vendor sendiri. Data transaksi seperti anggaran, tamu, dan vendor pilihan tetap tersimpan pada wedding masing-masing, bukan sebagai data master bersama.

**Status aplikasi:** 11 modul (Dashboard, Timeline, Skenario Budget, Anggaran, Tabungan, Seserahan, Administrasi, Vendor, Tamu, Rundown, dan Playlist) tersedia sebagai halaman Blade di dalam aplikasi Laravel yang sama. Tidak ada frontend SPA, file `app.js`, atau penyimpanan `localStorage`.

### Konvensi Tim

- **Git:** `main` (rilis), `develop`, branch fitur `feat/<modul>-<deskripsi>`, commit gaya *Conventional Commits*.
- **Kode:** PSR-12 (Laravel Pint), analisa statis (Larastan level 6+).
- **Review:** minimal satu reviewer; PR wajib lulus CI (lint, test).
- **Definition of Done:** fitur berfungsi di HP dan desktop, ada test untuk logika hitung dan otorisasi, tidak ada HTML berulang di luar komponen.

---

*Dokumen ini hidup: perbarui seiring keputusan pada bagian Pertanyaan Terbuka.*

---

# Bagian III — Panduan Migrasi Laravel + Vue 3 + Inertia

# Migrasi: Laravel + Blade → Laravel + Vue 3 + Inertia.js

Panduan migrasi aplikasi **Wedding Planner (Bismillah Nikah)** dari Blade biasa menjadi **SPA-feel** (pindah menu tanpa reload halaman, hanya data yang berganti) dengan Laravel + Vue 3 + Inertia.js, disusun agar migrasinya **bertahap, bisa di-rollback, dan minim error**.

> **Versi:** Inertia.js **v3** dirilis 26 Maret 2026 dan v2 sudah memasuki masa akhir dukungan (perbaikan bug sampai 26 Sep 2026, perbaikan keamanan sampai 26 Mar 2027). Untuk proyek ini, **langsung pakai v3**. v3 membawa perubahan besar (Axios tidak lagi wajib, output ESM-only, beberapa API diganti nama), jadi **selalu cocokkan contoh kode di dokumen ini dengan dokumentasi resmi v3 dan *upgrade guide*** sebelum menulis kode. Contoh di sini sengaja dibuat konseptual pada bagian yang rawan berubah antar versi (ditandai ⚠️).

---

## Daftar Isi

1. [Apa yang Berubah dan Mengapa Inertia](#1-apa-yang-berubah-dan-mengapa-inertia)
2. [Yang Saya Perlukan dari Anda](#2-yang-saya-perlukan-dari-anda-sebelum-mulai)
3. [Keputusan Strategi: Migrasi di Tempat vs Mulai Bersih](#3-keputusan-strategi-migrasi-di-tempat-vs-mulai-bersih)
4. [Tech Stack Baru](#4-tech-stack-baru)
5. [Instalasi Langkah demi Langkah](#5-instalasi-langkah-demi-langkah)
6. [Peta Konversi Blade → Vue/Inertia](#6-peta-konversi-blade--vueinertia)
7. [Perubahan Arsitektur (Controller, Props, API)](#7-perubahan-arsitektur-controller-props-api)
8. [Struktur Folder Baru](#8-struktur-folder-baru)
9. [Autentikasi di Inertia](#9-autentikasi-di-inertia)
10. [Library Komponen Vue](#10-library-komponen-vue)
11. [UX SPA untuk Mobile](#11-ux-spa-untuk-mobile)
12. [Daftar Error Umum dan Solusinya](#12-daftar-error-umum-dan-solusinya)
13. [Strategi Pengujian](#13-strategi-pengujian)
14. [Urutan Migrasi per Halaman & Checklist](#14-urutan-migrasi-per-halaman--checklist)
15. [Rollback & Deploy](#15-rollback--deploy)
16. [Dampak ke README.md](#16-dampak-ke-readmemd)
17. [Prompt AI untuk Migrasi](#17-prompt-ai-untuk-migrasi)

---

## 1. Apa yang Berubah dan Mengapa Inertia

**Istilah:** perilaku "pindah halaman tanpa reload, hanya data berganti" disebut **SPA (Single Page Application)**.

| | Blade biasa (sekarang) | Inertia + Vue 3 (target) |
|---|---|---|
| Pindah menu | Browser memuat ulang seluruh HTML | Hanya data (JSON) diambil; komponen Vue diganti tanpa reload |
| Routing | `routes/web.php` | **Tetap** `routes/web.php` (tidak ada router sisi klien) |
| Auth, validasi, policy | Laravel | **Tetap Laravel** |
| Tampilan | `.blade.php` + Alpine | Komponen `.vue` |
| Data ke halaman | Variabel Blade / fetch Alpine | **Props** dari controller |
| API terpisah | Direncanakan `/api/v1` | **Tidak wajib**; JSON hanya untuk kasus khusus (pencarian, autocomplete) |
| Login | Session cookie | **Tetap session cookie** (30 hari) |

**Kenapa ini pilihan aman untuk proyek ini:** aturan bisnis, database, model, service hitung (BudgetCalculator, dst.), policy, dan test Anda **tetap dipakai**. Yang diganti hanya lapisan tampilan.

### Yang tidak berubah (jangan disentuh saat migrasi)
- Migrasi database, model Eloquent, Enum, Service, Policy, FormRequest
- Aturan bisnis BRL-01 s/d BRL-10 pada `README.md`
- Session cookie 30 hari, Socialite, OTP

### Yang berubah
- `return view(...)` → `return Inertia::render(...)`
- `.blade.php` → `.vue`
- Komponen Blade → komponen Vue
- Alpine.js → reaktivitas Vue (Alpine dihapus di akhir)

---

## 2. Yang Saya Perlukan dari Anda Sebelum Mulai

Supaya dokumen dan prompt migrasi tidak salah arah, mohon jawab/kirim hal berikut:

### A. Informasi kondisi proyek saat ini
| # | Yang dibutuhkan | Kenapa penting |
|---|---|---|
| 1 | **Versi Laravel dan PHP** (`php artisan --version`, `php -v`) | Inertia v3 punya syarat versi minimum |
| 2 | **Versi Node** (`node -v`) dan manajer paket (npm/pnpm/yarn) | Vite dan plugin Vue butuh versi tertentu |
| 3 | **Struktur folder saat ini**: hasil `tree app resources routes -L 3` (atau daftar file) | Menentukan file apa yang dimigrasi |
| 4 | **Modul yang sudah jadi** (mana dari 11 menu) | Menentukan urutan migrasi |
| 5 | **Isi `routes/web.php`** dan `composer.json` + `package.json` | Cek paket yang bentrok (Livewire, Breeze, Alpine, dll.) |
| 6 | Apakah memakai **starter kit** (Breeze/Jetstream) atau auth buatan sendiri? | Auth di Inertia bisa ikut starter kit |
| 7 | Cara menjalankan lokal: Docker / Laragon / XAMPP / `artisan serve` | Mengatur Vite dev server dan CORS |
| 8 | Sudah ada data penting di database yang harus dipertahankan? | Menentukan migrasi di tempat vs mulai bersih |
| 9 | Sudah ada user nyata atau masih tahap pengembangan? | Menentukan risiko downtime |

**Hasil eksplorasi awal (8 Desember 2026):**
- Proyek Laravel berada di folder `apps/`; versi terkunci Laravel **12.75.0**, PHP lokal **8.4.23**, Node **24.2.0**, dan npm **11.3.0**.
- Tampilan masih Blade; ada 11 halaman planner, landing publik, halaman auth, dan admin. Auth dibuat sendiri dengan Laravel/Socialite; tidak ditemukan Breeze atau Jetstream.
- Database produksi, data/user nyata, cara deploy, dan keluhan UI spesifik belum dapat dipastikan dari kode yang tersedia.
- Tes baseline `php artisan test` memiliki 2 kegagalan yang sudah ada: `ExampleTest` mengharapkan redirect dari `/` (padahal landing mengembalikan 200), dan `PlannerPagesTest` mengharapkan halaman perangkat tidak memuat `<script>`. Sebelum migrasi halaman nyata, bereskan atau dokumentasikan baseline ini agar regresi baru dapat dibedakan.

### B. Informasi tentang UI yang mengganggu
Anda menyebut terganggu dengan beberapa UI. Tolong sebutkan **mana yang mengganggu**, idealnya dengan **screenshot** atau deskripsi:
- Reload layar penuh saat pindah menu? (ini yang diselesaikan Inertia)
- Kedipan sidebar/navbar tiap pindah halaman?
- Form hilang isian setelah error validasi?
- Tabel sulit dibaca di HP?
- Modal/bottom sheet kurang nyaman?
- Hal lain: ____

### C. Keputusan teknis (lihat [bagian 3](#3-keputusan-strategi-migrasi-di-tempat-vs-mulai-bersih) dan [4](#4-tech-stack-baru))
| # | Pilihan | Rekomendasi default saya |
|---|---|---|
| 1 | TypeScript atau JavaScript biasa? | TypeScript (menangkap banyak error sebelum jalan), tapi JS boleh bila belum terbiasa |
| 2 | Pakai library komponen UI (shadcn-vue/Reka UI) atau komponen buatan sendiri? | Buatan sendiri + Tailwind (sesuai kebutuhan "komponen reusable" di BRD) |
| 3 | Perlu SSR (render sisi server) untuk SEO? | **Tidak**; area aplikasi di balik login. Landing publik tetap Blade |
| 4 | Pindah total atau bertahap? | Bertahap per modul |

### D. Aset yang membantu
- Screenshot halaman yang sudah ada
- Prototipe frontend lama (`docs/prototype/`)
- `README.md` terbaru dan `PROMPT_IMPLEMENTASI_LARAVEL.md` (sudah ada)

---

## 3. Keputusan Strategi: Migrasi di Tempat vs Mulai Bersih

| | **Opsi A: Migrasi di tempat (bertahap)** | **Opsi B: Mulai bersih (scaffold baru)** |
|---|---|---|
| Cara | Pasang Inertia + Vue di proyek yang ada; Blade lama tetap jalan; halaman dipindah satu per satu | Buat proyek Laravel baru dengan starter kit Vue/Inertia; salin model, migrasi, service, policy, test |
| Cocok jika | Banyak halaman sudah jadi; ada data/user nyata | Baru sedikit halaman; auth masih sederhana |
| Risiko | Konflik dua sistem tampilan sementara (Blade + Vue) | Ada pekerjaan menyalin ulang |
| Rollback | Mudah (per halaman, per branch) | Mudah (proyek lama tidak disentuh) |
| Rekomendasi | ✅ Bila ≥ 3 modul sudah selesai | ✅ Bila baru fondasi/auth |

> ⚠️ Starter kit Laravel terbaru menyediakan varian Vue + Inertia (biasanya dengan komponen shadcn-vue). **Cek di dokumentasi starter kit resmi** versi Laravel Anda sebelum memilih Opsi B.

**Aturan emas apa pun opsinya:** kerjakan di **branch terpisah**, beri **tag git** pada versi Blade yang stabil, dan jangan menghapus file Blade lama sebelum halaman Vue penggantinya lulus checklist.

---

## 4. Tech Stack Baru

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Backend | Laravel (versi yang Anda pakai), PHP 8.3 | Tidak berubah |
| Database | MySQL 8 (InnoDB, `utf8mb4`) | Tidak berubah |
| Adapter | `inertiajs/inertia-laravel` **^3.0** | Sisi server |
| Frontend | **Vue 3** (Composition API, `<script setup>`) + `@inertiajs/vue3` **^3.0** | Hindari Options API agar konsisten |
| Bundler | **Vite 8** + `laravel-vite-plugin` 3 + `@vitejs/plugin-vue` 6 + `@inertiajs/vite` 3 | ⚠️ Inertia Vite v3 mensyaratkan Vite 7 atau 8; kombinasi di sini memakai Vite 8 |
| CSS | **Tailwind CSS** | Tidak berubah |
| Bahasa | TypeScript (disarankan) | Aktifkan bertahap |
| Ikon | `lucide-vue-next` | Ringan, tree-shakeable |
| Grafik | `chart.js` + `vue-chartjs` | Dashboard, anggaran, tabungan |
| Drag & drop | `vuedraggable` (SortableJS) | Rundown, playlist |
| Tanggal | Input native + `date-fns` | Ringan |
| Route di JS | **Laravel Wayfinder** atau **Ziggy** | Pilih salah satu; ⚠️ cek dokumentasi masing-masing |
| Test | Pest/PHPUnit (`assertInertia`), Vitest, Playwright | Lihat [bagian 13](#13-strategi-pengujian) |
| Alpine.js | **Dihapus** di akhir migrasi | Hindari dua sistem reaktivitas di halaman sama |

---

## 5. Instalasi Langkah demi Langkah

> Kerjakan di branch baru: `git checkout -b feat/inertia-vue`. Beri tag versi stabil dulu: `git tag blade-stable`.

### 5.1 Prasyarat
```bash
php -v && composer -V && node -v && npm -v
git status          # pastikan bersih
php artisan test    # pastikan test lama HIJAU sebelum migrasi
```
Jangan mulai migrasi halaman nyata bila test lama masih merah; Anda tidak akan bisa membedakan bug lama dan bug migrasi. Selesaikan atau catat kegagalan baseline terlebih dahulu.

Gunakan Node **20.19+ atau 22.12+** untuk Vite 8; Node 24 direkomendasikan.

### 5.2 Paket server dan klien
```bash
composer require inertiajs/inertia-laravel:^3.0

npm install vue@^3 @inertiajs/vue3@^3
npm install -D @inertiajs/vite@^3 @vitejs/plugin-vue@^6 laravel-vite-plugin@^3 vite@^8 typescript vue-tsc
npm install lucide-vue-next chart.js vue-chartjs vuedraggable@next date-fns
```

Jangan mempertahankan Vite 5 bersama `@inertiajs/vite` v3: peer dependency plugin tersebut membutuhkan Vite 7 atau 8. `@inertiajs/vue3` v3 juga tidak lagi mewajibkan Axios untuk navigasi Inertia.

### 5.3 Middleware dan root view
```bash
php artisan inertia:middleware     # ⚠️ buat HandleInertiaRequests; verifikasi nama perintah di docs v3
```
Daftarkan middleware pada grup `web` (di `bootstrap/app.php` pada Laravel 11+):
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \App\Http\Middleware\HandleInertiaRequests::class,
    ]);
})
```

Root view `resources/views/app.blade.php` (satu-satunya Blade utama yang tersisa untuk area aplikasi):
```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body class="antialiased">
    @inertia
</body>
</html>
```

### 5.4 Konfigurasi Vite
```js
// vite.config.js  ⚠️ cocokkan dengan docs v3 (plugin @inertiajs/vite)
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import inertia from '@inertiajs/vite'

export default defineConfig({
  plugins: [
    laravel({ input: ['resources/css/app.css', 'resources/js/app.ts'], refresh: true }),
    inertia(),
    vue(),
  ],
})
```

### 5.5 Entry point klien
```ts
// resources/js/app.ts
import { createInertiaApp } from '@inertiajs/vue3'
import { createApp, h } from 'vue'

createInertiaApp({
  resolve: (name) => {
    const pages = import.meta.glob('./Pages/**/*.vue', { eager: true, import: 'default' })
    const page = pages[`./Pages/${name}.vue`]
    if (!page) throw new Error(`Inertia page "${name}" was not found.`)
    return page
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).mount(el)
  },
})
```

### 5.6 Verifikasi "hello Inertia" sebelum lanjut
1. Buat satu route uji: `Route::get('/inertia-test', fn () => Inertia::render('Test', ['pesan' => 'Halo']));`
2. Buat `resources/js/Pages/Test.vue` yang menampilkan `pesan`.
3. Jalankan `npm run dev` + `php artisan serve`.
4. Buka halaman: harus tampil tanpa error console. Klik `<Link>` ke halaman lain: **tidak boleh ada reload penuh** (tab Network hanya menunjukkan request `XHR`/`fetch` dengan header `X-Inertia`).

Hanya setelah langkah ini sukses, mulai migrasi halaman sungguhan.

---

## 6. Peta Konversi Blade → Vue/Inertia

| Blade | Inertia + Vue |
|---|---|
| `return view('budget.index', $data)` | `return Inertia::render('Budget/Index', $props)` |
| `@extends` / `@section` / layout Blade | `Layouts/AppLayout.vue` dengan `<slot />` |
| `<x-stat-card ... />` | `<StatCard ... />` (file `Components/StatCard.vue`) |
| `{{ $var }}` | `{{ var }}` (otomatis di-escape) |
| `{!! $html !!}` | **Hindari**; bila terpaksa `v-html` hanya untuk konten tepercaya |
| `@foreach` | `v-for="item in items" :key="item.id"` (**key wajib**) |
| `@if` / `@else` | `v-if` / `v-else` |
| `@auth` / `auth()->user()` | `usePage().props.auth.user` (dari shared props) |
| `route('x.y')` | Wayfinder/Ziggy, atau string URL |
| `<a href="...">` pindah halaman internal | `<Link href="...">` |
| `<a href>` ke Google OAuth | **Tetap `<a>` biasa** (full page redirect; lihat bagian 9) |
| `@csrf` | **Tidak perlu**; Inertia mengirim token XSRF otomatis dari cookie |
| `old('field')` | `useForm({ field: '' })`; isian otomatis dipertahankan |
| `@error('field')` | `form.errors.field` |
| `session('status')` | Flash data / shared prop `flash` |
| `x-data` (Alpine) | `ref` / `reactive` / `computed` |
| `@click` Alpine / `fetch()` | `@click` Vue + `router.*`, `useForm`, atau `useHttp` |
| `@push('scripts')` | Tidak diperlukan; skrip ada di komponen |
| Form submit biasa | `form.post(url)` / `<Form>` |
| Delete dengan `<form method="POST">` + `@method('DELETE')` | `router.delete(url)` + dialog konfirmasi |

### Contoh: Blade lama → Vue

**Sebelum (Blade):**
```blade
@foreach ($items as $item)
  <x-status-badge :status="$item->status" />
  {{ $item->name }} — <x-money :amount="$item->amount_due" />
@endforeach
```

**Sesudah (Vue):**
```vue
<script setup lang="ts">
import StatusBadge from '@/Components/StatusBadge.vue'
import Money from '@/Components/Money.vue'

defineProps<{ items: Array<{ id: number; name: string; status: string; amount_due: number }> }>()
</script>

<template>
  <div v-for="item in items" :key="item.id">
    <StatusBadge :status="item.status" />
    {{ item.name }} — <Money :amount="item.amount_due" />
  </div>
</template>
```

---

## 7. Perubahan Arsitektur (Controller, Props, API)

### 7.1 Controller
```php
// SEBELUM
public function index() {
    return view('budget.index', ['items' => BudgetItem::with('payments')->get()]);
}

// SESUDAH
public function index(Request $request) {
    $items = BudgetItem::with('payments')
        ->when($request->event, fn ($q, $e) => $q->where('event', $e))
        ->paginate(20)->withQueryString();

    return Inertia::render('Budget/Index', [
        'items'   => BudgetItemResource::collection($items),   // WAJIB pakai Resource
        'summary' => $this->calculator->summary($request->user()->wedding),
        'filters' => $request->only('event'),
    ]);
}
```

### 7.2 Aturan penting props
1. **Jangan kirim model Eloquent mentah.** Semua props ke klien terlihat di HTML/DevTools. Selalu lewat **API Resource** agar field sensitif (`password`, `remember_token`, id internal) tidak bocor.
2. **Kirim secukupnya.** Props yang besar memperlambat setiap kunjungan. Paginasi daftar panjang (tamu).
3. **Uang tetap integer Rupiah** (BRL-02). Aman sebagai angka JavaScript; format di komponen `Money.vue`.
4. **Enum** dikirim sebagai string `value`; label dan warna didefinisikan satu tempat di komponen `StatusBadge`.
5. **Tanggal** kirim ISO 8601; format di klien.

### 7.3 Shared props (`HandleInertiaRequests::share`)
Kirim data yang dibutuhkan semua halaman, **secukupnya**:
```php
public function share(Request $request): array
{
    return [
        ...parent::share($request),
        'auth'  => ['user' => $request->user()?->only('id', 'name')],
        'wedding' => fn () => $request->user()?->wedding
            ? ['groom_name' => ..., 'bride_name' => ..., 'days_left' => ...] : null,
        'flash' => fn () => ['status' => $request->session()->get('status')],
    ];
}
```
Gunakan **closure (lazy)** agar tidak dihitung saat tidak dipakai.

### 7.4 Pola data yang dipakai per kebutuhan

| Kebutuhan | Cara di Inertia |
|---|---|
| Daftar halaman biasa | Props dari controller |
| Filter/cari/urut/paginasi | `router.get(url, params, { preserveState: true, preserveScroll: true, replace: true })` |
| Muat sebagian saja | **Partial reload**: `router.reload({ only: ['items'] })` |
| Data berat (grafik dashboard) | **Deferred props** + skeleton, agar halaman tampil dulu |
| Centang tugas/pembayaran terasa instan | **Optimistic update** (v3) dengan rollback otomatis |
| Autocomplete/pencarian cepat tanpa pindah halaman | `useHttp` ke route yang mengembalikan `response()->json()` |
| Form tambah/ubah | `useForm` atau `<Form>`; error validasi otomatis di `form.errors` |
| Ekspor CSV/PDF | Link biasa `<a href download>` (bukan `<Link>`) |

> Dampak ke dokumen lama: **endpoint `/api/v1/*` di README bagian 8 tidak lagi wajib** untuk menampilkan halaman. Simpan hanya untuk kebutuhan nyata (mis. `useHttp`, atau bila kelak ada aplikasi mobile native).

---

## 8. Struktur Folder Baru

```
resources/
├── css/app.css
├── js/
│   ├── app.ts                    # createInertiaApp
│   ├── Layouts/
│   │   ├── AppLayout.vue         # sidebar desktop + bottom-nav HP (persistent)
│   │   └── GuestLayout.vue       # login/daftar/wizard
│   ├── Pages/
│   │   ├── Auth/                 # Login, Register, OtpVerify, Devices
│   │   ├── Onboarding/Wizard.vue
│   │   ├── Dashboard/Index.vue
│   │   ├── Timeline/Index.vue
│   │   ├── Scenarios/Index.vue
│   │   ├── Budget/Index.vue
│   │   ├── Savings/Index.vue
│   │   ├── Gifts/Index.vue
│   │   ├── Documents/Index.vue
│   │   ├── Vendors/Index.vue
│   │   ├── Guests/Index.vue
│   │   ├── Rundown/Index.vue
│   │   └── Playlist/Index.vue
│   ├── Components/               # komponen reusable (bagian 10)
│   │   ├── ui/                   # Button, Input, Modal, BottomSheet, Toast, ...
│   │   └── domain/               # StatCard, PaymentTimeline, ...
│   ├── Composables/              # useMoney, useConfirm, useToast
│   ├── Types/                    # tipe TS (Wedding, BudgetItem, ...)
│   └── Utils/
└── views/
    ├── app.blade.php             # root Inertia
    └── landing.blade.php         # landing publik (tetap Blade, untuk SEO)
```

**Konvensi:** nama halaman Inertia mengikuti path di `Pages/` (`Inertia::render('Budget/Index')` → `Pages/Budget/Index.vue`). Samakan **huruf besar/kecil** persis, karena Linux (server) membedakannya meski Windows (lokal) tidak. Ini penyebab klasik "jalan di lokal, error di server".

---

## 9. Autentikasi di Inertia

Session cookie 30 hari **tetap dipakai**. Tidak perlu menulis ulang logika backend; ganti hanya tampilan.

| Kasus | Penanganan |
|---|---|
| Login/registrasi email | `useForm` → `form.post('/login')`; error muncul di `form.errors` |
| **Google OAuth** | Tombol harus `<a href="/auth/google/redirect">` biasa (full redirect). **Jangan** `<Link>` atau `router.visit`, karena Google tidak membalas dalam format Inertia |
| Callback OAuth dan redirect ke domain luar | Di controller, gunakan `Inertia::location($url)` bila redirect dipicu dari request Inertia |
| **OTP HP** | Langkah 1 (minta OTP) dan 2 (verifikasi) pakai `useForm`/`useHttp`; tampilkan hitung mundur kirim ulang |
| Logout | `router.post('/logout')` |
| **Sesi habis (30 hari)** | Request Inertia yang kena `401`/`419` harus mengarahkan ke login. Tangani di handler global (`router.on('invalid', ...)` atau exception handler Laravel) agar pengguna tidak melihat error mentah |
| Halaman "Perangkat yang login" | Props daftar sesi + `router.delete` untuk mencabut |
| Middleware `auth`/`verified` | **Tidak berubah** |

**Tes khusus:** buka aplikasi, hapus cookie sesi secara manual, klik menu → harus diarahkan ke login dengan pesan "Sesi berakhir", bukan layar putih.

---

## 10. Library Komponen Vue

Pindahkan komponen Blade dari `README.md` bagian 9 menjadi komponen Vue dengan **props/emit yang sama konsepnya**:

| Blade lama | Vue baru | Catatan |
|---|---|---|
| `<x-layout.app>` | `Layouts/AppLayout.vue` | **Persistent layout**: tidak dirender ulang saat pindah halaman |
| `<x-nav.sidebar>`, `<x-nav.bottom-bar>` | `Components/domain/Sidebar.vue`, `BottomBar.vue` | Menandai menu aktif lewat `usePage().url` |
| `<x-page-header>` | `PageHeader.vue` | |
| `<x-stat-card>` | `StatCard.vue` | |
| `<x-progress-bar>` | `ProgressBar.vue` | |
| `<x-status-badge>` | `StatusBadge.vue` | Ikon + label + warna dari satu peta status |
| `<x-money>` | `Money.vue` + `useMoney()` | `Intl.NumberFormat('id-ID')` |
| `<x-form.*>` | `FormInput.vue`, `FormSelect.vue`, `MoneyInput.vue`, `DateInput.vue` | Terima `error` dari `form.errors` |
| `<x-modal>` / `<x-bottom-sheet>` | `Modal.vue`, `BottomSheet.vue` | Sheet di HP; kelola fokus dan tombol Esc |
| `<x-empty-state>` | `EmptyState.vue` | |
| `<x-checklist-item>` | `ChecklistItem.vue` | Dukung optimistic update |
| `<x-confirm-dialog>` | `ConfirmDialog.vue` + `useConfirm()` | |
| `<x-toast>` | `Toast.vue` + `useToast()` | Terhubung ke flash data |
| `<x-chart>` | `ChartCard.vue` | Wrapper `vue-chartjs` |
| `<x-payment-timeline>` | `PaymentTimeline.vue` | |
| `<x-data-list>` | `DataList.vue` | **Disederhanakan**: menerima `items` (props) + slot kolom; tabel di desktop, kartu di HP; paginasi dan filter lewat `router.get` |

**Aturan:** tidak ada markup tabel/kartu/badge ditulis ulang di halaman; semuanya lewat komponen di atas. Satu sumber kebenaran untuk label/warna status.

---

## 11. UX SPA untuk Mobile

Hal yang membuat hasil migrasi terasa "mulus", bukan sekadar tanpa reload:

| Teknik | Manfaat | Cara |
|---|---|---|
| **Persistent layout** | Sidebar dan bottom-nav tidak berkedip | Pasang `AppLayout` sebagai layout default |
| **Prefetch link** | Menu terasa instan | `<Link prefetch>` pada menu utama (⚠️ cek opsi di docs) |
| **Progress bar** | Pengguna tahu sedang memuat | Bawaan Inertia; sesuaikan warna tema |
| **Skeleton + Deferred props** | Halaman tampil dulu, grafik menyusul | `<Deferred>` dengan slot fallback |
| **Optimistic update** | Centang tugas langsung berubah | `router.optimistic(...)` (v3); rollback otomatis bila gagal |
| **Preserve scroll/state** | Filter/paginasi tidak melompat ke atas | `preserveScroll`, `preserveState` |
| **Bottom sheet** untuk form | Ibu jari mudah menjangkau | Komponen `BottomSheet` di HP |
| **Konfirmasi + Urungkan** | Aman dari salah hapus | Toast dengan tombol Urungkan |
| **Tombol back browser tetap bekerja** | Navigasi natural | Ditangani Inertia; uji manual |
| **Safe area iOS** | Tidak tertutup notch/home bar | `viewport-fit=cover` + `env(safe-area-inset-*)` |
| **Halaman error ramah** | Tidak ada layar putih | Tangani 403/404/419/500 dengan halaman Inertia |
| **Hormati `prefers-reduced-motion`** | Aksesibilitas | Matikan transisi bila diminta |

**Status sementara proyek:** navigasi antarhalaman planner mempertahankan shell dan mengganti konten halaman tanpa indikator loading normal. Respons kontennya masih dirender oleh Blade; ini peningkatan transisi sementara, bukan pengganti konversi tiap halaman menjadi Vue/Inertia.

---

## 12. Daftar Error Umum dan Solusinya

Ini bagian "supaya tidak error" yang paling berguna.

| # | Gejala | Penyebab umum | Solusi |
|---|---|---|---|
| 1 | `Vite manifest not found` | `npm run build` belum jalan / dev server mati | Jalankan `npm run dev` (lokal) atau `npm run build` (produksi) |
| 2 | Halaman putih, console: *Cannot find module './Pages/X.vue'* | Nama/huruf besar-kecil path tidak cocok | Samakan persis dengan `Inertia::render('X')`; ingat Linux case-sensitive |
| 3 | `409 Conflict` / halaman reload penuh setelah deploy | Versi aset berubah saat pengguna masih membuka aplikasi | Normal: Inertia melakukan reload satu kali. Pastikan `version()` di middleware konsisten (hash manifest Vite) |
| 4 | `419 Page Expired` pada POST | Cookie XSRF/sesi hilang, domain/`SESSION_DOMAIN` salah, HTTP vs HTTPS | Periksa `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `APP_URL`; tangani 419 dengan redirect login |
| 5 | *"All Inertia requests must receive a valid Inertia response"* | Route yang dikunjungi lewat `router`/`<Link>` mengembalikan JSON/HTML biasa | Untuk JSON gunakan `useHttp`; untuk file/ekspor gunakan `<a href>`; untuk redirect eksternal `Inertia::location()` |
| 6 | Tombol Google login tidak bekerja | Memakai `<Link>` untuk OAuth | Ganti ke `<a href>` biasa |
| 7 | Data sensitif muncul di *View Source* | Model dikirim mentah sebagai props | Wajib API Resource; audit semua props |
| 8 | Halaman lambat setelah pindah | Props terlalu besar / N+1 query | Paginasi, `only` partial reload, eager loading, `Deferred` |
| 9 | Form kehilangan isian setelah error | Memakai `<form>` biasa atau reset state | Gunakan `useForm`/`<Form>`; jangan memuat ulang penuh |
| 10 | Error validasi tidak muncul | Respons bukan redirect Inertia atau `errors` tidak ditampilkan | Pakai FormRequest standar dan tampilkan `form.errors.field` |
| 11 | Flash/toast muncul lagi saat tombol back | Flash disimpan sebagai prop biasa | Gunakan **flash data** Inertia (data sekali pakai) |
| 12 | `Hydration mismatch` (jika SSR) | Render server ≠ klien | Tidak memakai SSR di proyek ini; abaikan atau jangan aktifkan SSR |
| 13 | HMR/hot reload tidak jalan di Docker | Host Vite tidak terjangkau | Atur `server.host = '0.0.0.0'`, `server.hmr.host`, dan port di `vite.config` |
| 14 | *Mixed content* di produksi | `APP_URL` http di belakang proxy HTTPS | Atur trusted proxies dan `APP_URL=https://...` |
| 15 | Perubahan Tailwind tidak terlihat | Path `content` tidak mencakup `.vue` | Tambahkan `./resources/js/**/*.vue` (dan `.ts`) pada konfigurasi Tailwind |
| 16 | Lintas sistem: Alpine dan Vue bentrok di halaman yang sama | Dua sistem reaktivitas | Satu halaman = satu sistem. Hapus Alpine dari halaman yang sudah Vue |
| 17 | Link aktif di menu tidak tersorot | Membandingkan URL tanpa query | Bandingkan `usePage().url` dengan path (abaikan query) |
| 18 | Angka uang tampil `NaN` | Nilai `null` dari backend / string | Pastikan Resource mengirim integer; beri default `0` |
| 19 | Upload file (fase 2) gagal | Form tidak multipart | `useForm` mengirim `FormData` otomatis; periksa `forceFormData` bila perlu |
| 20 | Tes lama gagal setelah migrasi | Assertion `assertViewIs`/`assertSee` pada Blade | Ganti ke `assertInertia` (bagian 13) |

---

## 13. Strategi Pengujian

| Level | Alat | Yang diuji |
|---|---|---|
| Unit PHP | Pest/PHPUnit | Service hitung (tidak berubah) |
| Feature PHP | `assertInertia` | Komponen yang dirender, props yang dikirim, **tidak ada field sensitif**, otorisasi lintas-wedding |
| Unit JS | Vitest + Vue Test Utils | `Money`, `StatusBadge`, `ProgressBar`, composable |
| E2E | Playwright | Login, wizard, catat pembayaran, centang tugas; viewport 360px dan 1280px |
| Manual | Chrome DevTools | Tab Network: tidak ada reload dokumen penuh saat pindah menu |

Contoh feature test:
```php
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan anggaran milik wedding sendiri', function () {
    $user = User::factory()->withWedding()->create();

    $this->actingAs($user)->get('/budget')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Budget/Index')
            ->has('items.data', 3)
            ->missing('items.data.0.wedding_id')   // pastikan field internal tidak bocor
        );
});
```

**Gerbang kualitas sebelum merge:** `php artisan test`, `vue-tsc --noEmit`, `npm run build` (tanpa error), `pint`, dan uji manual HP.

---

## 14. Urutan Migrasi per Halaman & Checklist

### 14.1 Urutan yang disarankan (dari risiko kecil ke besar)

```mermaid
flowchart LR
    A[Fondasi: Inertia + layout + komponen] --> B[Auth & wizard]
    B --> C[Dashboard]
    C --> D[Modul sederhana: Playlist, Administrasi, Seserahan, Vendor]
    D --> E[Modul keuangan: Skenario, Anggaran, Tabungan]
    E --> F[Modul kompleks: Timeline, Tamu, Rundown]
    F --> G[Bersih-bersih: hapus Blade lama + Alpine]
```

Alasannya: modul sederhana melatih pola; keuangan butuh akurasi tinggi tapi struktur jelas; Timeline/Rundown butuh drag-and-drop dan Gantt sehingga paling rawan.

### 14.2 Checklist per halaman (Definition of Done)

- [ ] Controller memakai `Inertia::render` dan **API Resource** (tidak ada model mentah)
- [ ] Halaman Vue memakai `AppLayout` dan komponen reusable (tidak ada markup berulang)
- [ ] Form memakai `useForm`; error validasi tampil per field; isian tidak hilang
- [ ] Ada loading/skeleton, empty state, dan penanganan error
- [ ] Tampilan mulus di **360px** dan desktop; target sentuh ≥ 44px
- [ ] Pindah menu **tanpa reload dokumen** (cek tab Network)
- [ ] Tombol back/forward browser bekerja
- [ ] Test feature (`assertInertia`) lulus, termasuk otorisasi lintas-wedding
- [ ] Angka keuangan sama dengan versi Blade (bandingkan sebelum/sesudah)
- [ ] File Blade halaman lama **dihapus hanya setelah** semua poin di atas terpenuhi
- [ ] Tidak ada `console.error`/warning Vue

### 14.3 Checklist penutupan migrasi
- [ ] Semua 11 modul + auth + wizard sudah Vue
- [ ] Alpine.js dan paket tak terpakai dihapus dari `package.json`
- [ ] Tidak ada `.blade.php` selain `app.blade.php`, landing, dan email
- [ ] `npm run build` bersih; ukuran bundle dicek
- [ ] `README.md` diperbarui ([bagian 16](#16-dampak-ke-readmemd))
- [ ] Uji E2E jalur utama lulus

---

## 15. Rollback & Deploy

| Situasi | Tindakan |
|---|---|
| Sebelum mulai | `git tag blade-stable`; cadangkan database |
| Halaman Vue bermasalah saat migrasi | Revert commit halaman itu; Blade lama masih ada (Opsi A) |
| Rilis bermasalah di produksi | Deploy ulang tag `blade-stable` atau rilis sebelumnya; database **tidak berubah** oleh migrasi ini, sehingga aman |
| Skema DB | Migrasi ini **tidak mengubah skema database**. Bila ada perubahan skema, pisahkan menjadi rilis sendiri |

**Langkah deploy:**
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```
Pastikan `public/build` ikut ter-deploy, atur cache header aset (hash Vite), dan jangan menjalankan `npm run dev` di produksi.

---

## 16. Dampak ke README.md

Perbarui bagian berikut pada `README.md` setelah migrasi:

| Bagian | Perubahan |
|---|---|
| 6. Arsitektur & Tech Stack | Frontend: Vue 3 + Inertia.js v3 + Vite (menggantikan Blade + Alpine) |
| 6.2 Struktur folder | Tambah `resources/js/{Pages,Layouts,Components,Composables,Types}` |
| 8. Desain API | Ubah menjadi "Props Inertia"; `/api/v1` hanya untuk JSON khusus (`useHttp`) |
| 9. Komponen UI | Nama komponen dari `<x-...>` menjadi `.vue` (lihat bagian 10 dokumen ini) |
| 12. NFR | Tambah: tanpa reload dokumen saat navigasi, uji Playwright |
| 15. Setup Development | Tambah `npm install`, `npm run dev`, `vue-tsc` |

---

## 17. Prompt AI untuk Migrasi

Jalankan **satu prompt per sesi**; commit setelah tiap tahap lulus.

### Prompt M0: Aturan tambahan di `CLAUDE.md`
```text
## Aturan Frontend (setelah migrasi)
- Frontend: Vue 3 (<script setup>, TypeScript) + Inertia.js v3 + Tailwind + Vite. Alpine dan Blade untuk halaman aplikasi dihapus bertahap.
- SEBELUM menulis kode Inertia, baca dokumentasi resmi Inertia v3 dan upgrade guide. Jangan menebak API; bila ragu, tanyakan.
- Controller: return Inertia::render('Folder/Nama', props). Props SELALU lewat API Resource. Dilarang mengirim model Eloquent mentah.
- Navigasi internal pakai <Link>. Google OAuth dan unduhan pakai <a href>. Redirect eksternal dari controller pakai Inertia::location().
- Form pakai useForm/<Form>. Request JSON non-navigasi pakai useHttp. Daftar/filter pakai router.get dengan preserveState.
- Satu halaman = satu sistem reaktivitas (Vue). Dilarang menambah Alpine di halaman Vue.
- Nama file Pages harus sama persis (huruf besar/kecil) dengan nama di Inertia::render.
- Tidak boleh menulis ulang markup tabel/kartu/badge; wajib pakai komponen di resources/js/Components.
- Sebelum selesai: php artisan test, vue-tsc --noEmit, npm run build, pint harus bersih.
```

### Prompt M1: Audit sebelum migrasi (hanya analisis, belum mengubah kode)
```text
Baca CLAUDE.md, docs/README.md, dan docs/MIGRASI_LARAVEL_VUE_INERTIA.md.

TAHAP M1: AUDIT. JANGAN mengubah kode.
1. Daftar semua route, controller, view Blade, komponen Blade, dan skrip Alpine yang ada, kelompokkan per modul.
2. Cari potensi masalah migrasi: model yang dikirim mentah ke view, logika bisnis di Blade/Alpine, view yang memanggil query langsung, paket yang bentrok (Livewire, Breeze, dll).
3. Jalankan php artisan test dan laporkan hasilnya (harus hijau).
4. Buat tabel rencana migrasi: modul, kompleksitas (rendah/sedang/tinggi), halaman Blade yang diganti, komponen yang perlu dibuat, risiko.
5. Rekomendasikan Opsi A (di tempat) atau B (mulai bersih) dengan alasan.
Keluarkan hasil sebagai laporan; tunggu persetujuan saya sebelum lanjut.
```

### Prompt M2: Instalasi Inertia v3 + Vue 3
```text
TAHAP M2: INSTALASI. Baca dokumentasi resmi Inertia v3 dan upgrade guide DULU.
1. Pasang inertia-laravel ^3.0, @inertiajs/vue3 ^3.0, @inertiajs/vite ^3.0, vue, @vitejs/plugin-vue, TypeScript, vue-tsc.
2. Buat middleware HandleInertiaRequests (shared props: auth.user minimal, wedding ringkas via closure, flash), root view app.blade.php, konfigurasi Vite, dan entry app.ts. Tambahkan path .vue/.ts pada content Tailwind.
3. Buat route uji /inertia-test + Pages/Test.vue; buktikan pindah halaman tanpa reload penuh.
4. Pastikan seluruh halaman Blade lama MASIH berfungsi dan php artisan test tetap hijau.
Berhenti setelah selesai; jangan migrasi halaman nyata.
```

### Prompt M3: Layout persisten + library komponen Vue
```text
TAHAP M3: LAYOUT DAN KOMPONEN. Rujuk docs/MIGRASI_LARAVEL_VUE_INERTIA.md bagian 8, 10, 11 dan docs/README.md bagian 9-10.
1. Buat Layouts/AppLayout.vue (sidebar desktop 11 menu terkelompok + bottom-nav HP + halaman "Lainnya") sebagai layout PERSISTEN, dan GuestLayout.vue.
2. Konversi semua komponen Blade di README bagian 9 menjadi komponen Vue (nama di tabel bagian 10), dengan props bertipe TypeScript.
3. Buat composable useMoney, useToast, useConfirm. Hubungkan toast ke flash data.
4. Buat halaman /dev/components (hanya lokal) untuk memamerkan semua komponen.
5. Uji komponen bermuatan logika dengan Vitest (Money, StatusBadge, ProgressBar).
Jangan menyentuh controller modul.
```

### Prompt M4: Migrasi auth + wizard
```text
TAHAP M4: AUTH DAN WIZARD. Rujuk bagian 9 dokumen migrasi.
Ganti tampilan login, daftar (email), OTP HP, "Perangkat yang login", dan wizard onboarding menjadi halaman Inertia. Backend (session 30 hari, Socialite, OTP, rate limit) JANGAN diubah logikanya.
- Tombol Google = <a href> biasa.
- Tangani 401/419: arahkan ke login dengan pesan "Sesi berakhir".
- Ubah test feature terkait menjadi assertInertia. Tambah test: sesi dihapus -> diarahkan ke login.
Hapus Blade auth lama HANYA setelah semua test hijau.
```

### Prompt M5: Migrasi satu modul (ulangi per modul)
```text
TAHAP M5-[NAMA MODUL]. Rujuk bagian 6, 7, 12, 14 dokumen migrasi serta spesifikasi modul di docs/README.md bagian 4.
Migrasikan HANYA modul [NAMA MODUL]:
1. Ubah controller ke Inertia::render dengan API Resource (cek: tidak ada field sensitif/internal bocor).
2. Buat Pages/[Modul]/Index.vue memakai AppLayout dan komponen reusable. Form pakai useForm. Centang/status pakai optimistic update. Filter/paginasi pakai router.get dengan preserveState.
3. Bandingkan angka dengan versi Blade lama untuk data yang sama (terutama modul keuangan) dan laporkan hasilnya.
4. Ubah/tambah test feature (assertInertia, otorisasi lintas-wedding) dan test komponen bila ada logika.
5. Terapkan checklist Definition of Done bagian 14.2. Hapus view Blade lama modul ini hanya bila semua poin terpenuhi.
Urutan modul: Dashboard -> Playlist -> Administrasi -> Seserahan -> Vendor -> Skenario -> Anggaran -> Tabungan -> Timeline -> Tamu -> Rundown.
```

### Prompt M6: Penutupan dan pembersihan
```text
TAHAP M6: PENUTUPAN.
1. Hapus Alpine.js, paket tak terpakai, dan semua Blade yang sudah digantikan (sisakan app.blade.php, landing, email).
2. Jalankan php artisan test, vue-tsc --noEmit, npm run build, pint; laporkan hasil dan ukuran bundle.
3. Tambah test E2E Playwright untuk: login, wizard, catat pembayaran, centang tugas (viewport 360px dan 1280px).
4. Perbarui docs/README.md sesuai bagian 16 dokumen migrasi dan buat CHANGELOG.
5. Keluarkan checklist siap rilis dan daftar risiko yang tersisa.
```

### Prompt Perbaikan Cepat
```text
Terjadi error: [tempel pesan error + file terkait + langkah memicunya]. 
Cari akar masalah (rujuk daftar error di bagian 12 dokumen migrasi), ubah seminimal mungkin, tambahkan test yang membuktikan perbaikan, dan jangan menyentuh modul lain. Jelaskan penyebabnya.
```

---

*Dokumen ini hidup: lengkapi bagian 2 (data kondisi proyek) lalu perbarui rekomendasi strategi dan urutan migrasi sesuai hasil audit (Prompt M1).*

---

# Bagian IV — Prompt Implementasi

# Prompt Implementasi: Prototipe Frontend → Website Laravel + MySQL

Kumpulan prompt bertahap untuk AI coding assistant (Claude Code, Cursor, dll.).
Jalankan **satu prompt per sesi/tahap**, review hasilnya, commit, baru lanjut ke tahap berikutnya.

## Persiapan sebelum mulai

1. Buat repo Laravel kosong (atau biarkan AI yang membuat di Tahap 1).
2. Taruh file konteks di repo:
   - `docs/README.md` → README rancangan (BRD, ERD, aturan bisnis, UI/UX)
   - `docs/prototype/` → seluruh file prototipe frontend lokal (HTML/JS/CSS)
   - `docs/Wedding_Planner_Excel.xlsx` → spreadsheet asli (untuk data seeder)
3. Tambahkan file `CLAUDE.md` di root (isi dari **Prompt 0**) supaya aturan selalu terbaca di setiap sesi.
4. Kerjakan di branch terpisah per tahap: `feat/tahap-1-fondasi`, dst.

> Perhatian: prototipe lama menyebut PostgreSQL. Keputusan final adalah **MySQL 8**. Prompt di bawah sudah memakai MySQL.

---

## Prompt 0: Aturan Proyek (simpan sebagai `CLAUDE.md`)

```text
# Proyek: Wedding Planner (Bismillah Nikah)

Aplikasi web publik perencanaan pernikahan. Dokumen acuan utama: docs/README.md
(BRD, aturan bisnis BRL-xx, ERD, daftar komponen, rekomendasi UI/UX).
Prototipe frontend lokal ada di docs/prototype/ sebagai REFERENSI TAMPILAN SAJA.

## Stack wajib
- Laravel 11+ (PHP 8.3), MySQL 8 (InnoDB, utf8mb4), Tailwind CSS, Blade + Alpine.js
- Data list diambil dari endpoint JSON (/api/v1/...) dan dirender lewat komponen yang bisa dipakai ulang
- Website responsif, mobile-first (lebar minimal 360px)

## Aturan kode
- Controller tipis. Logika hitung ada di app/Services (BudgetCalculator, SavingsCalculator, TimelineGenerator).
- Validasi pakai FormRequest. Output JSON pakai API Resource dengan format { data, meta, summary }.
- Otorisasi pakai Policy + global scope wedding_id. User TIDAK BOLEH bisa membaca/mengubah data wedding lain.
- Uang disimpan sebagai unsignedBigInteger Rupiah. Dilarang float/double.
- Status dan kategori pakai PHP Enum (disimpan sebagai string), bukan kolom ENUM MySQL.
- Tidak boleh menulis ulang HTML tabel/form/kartu/badge di halaman. Wajib pakai Blade component di resources/views/components.
- Kolom turunan (total, sisa, progres) dihitung via query/service, jangan disimpan.
- Teks UI dalam Bahasa Indonesia. Format Rupiah "Rp25.000.000", tanggal "5 Des 2026".
- Ikuti PSR-12 (Laravel Pint). Jalankan `./vendor/bin/pint` dan `php artisan test` sebelum menyatakan selesai.

## Cara kerja
- Kerjakan HANYA tahap yang diminta. Jangan loncat ke fitur tahap berikutnya.
- Sebelum menulis kode, tampilkan rencana singkat (file yang dibuat/diubah). Tunggu konfirmasi bila ada keputusan arsitektur yang ambigu.
- Setiap fitur wajib punya test (minimal: logika hitung dan otorisasi).
- Di akhir tahap: ringkas apa yang dibuat, cara menjalankan, dan hal yang belum selesai.
```

---

## Prompt 1: Fondasi Proyek

```text
Baca docs/README.md (terutama bagian 6, 7, 9, 12) dan CLAUDE.md.

TAHAP 1: FONDASI. Kerjakan:
1. Inisialisasi Laravel 11+ dengan MySQL 8 (DB_CONNECTION=mysql, charset utf8mb4). Siapkan .env.example, docker-compose (php-fpm, nginx, mysql, redis) bila memungkinkan.
2. Pasang Tailwind CSS + Alpine.js lewat Vite. Atur tema warna lembut (sage/krem dengan aksen emas atau rose) sebagai token di tailwind.config.
3. Buat layout utama resources/views/layouts/app.blade.php:
   - Desktop: sidebar kiri berisi 11 menu
   - HP: bottom navigation (Beranda, Timeline, Anggaran, Tabungan, Lainnya) + halaman "Lainnya" berisi grid menu sisanya
   - Menu dikelompokkan: Keuangan (Skenario Budget, Anggaran, Target Tabungan), Persiapan (Timeline, Administrasi, Seserahan, Vendor), Hari-H (Tamu, Rundown, Playlist)
4. Buat halaman placeholder untuk 11 menu (route + view kosong dengan <x-page-header>).
5. Siapkan Larastan (level 6), Laravel Pint, dan GitHub Actions CI (pint, larastan, php artisan test dengan service MySQL).
6. Buat helper Money (format Rupiah) dan Enum dasar: StatusEnum (todo, in_progress, done), EventEnum (lamaran, akad, resepsi), SideEnum (groom, bride).

Belum ada auth dan belum ada tabel data modul. Output akhir: aplikasi bisa dijalankan, layout responsif, CI hijau.
```

---

## Prompt 2: Autentikasi (3 jalur) + Sesi 30 Hari

```text
Baca docs/README.md bagian 5 (Autentikasi & Manajemen Sesi) dan BR-01 s/d BR-03.

TAHAP 2: AUTENTIKASI.
Keputusan: aplikasi server-rendered Blade, jadi pakai SESSION COOKIE Laravel dengan lifetime absolut 30 hari
(SESSION_LIFETIME=43200 menit, cookie HttpOnly, Secure, SameSite=Lax). Setelah 30 hari sejak login, wajib login ulang.
Jangan memperpanjang melewati batas absolut tersebut. Siapkan juga tabel refresh_tokens (hash, family_id, expires_at,
revoked_at, replaced_by, ip, user_agent) HANYA bila diperlukan untuk endpoint /api/v1 (Sanctum); jelaskan keputusan Anda.

Implementasikan:
1. Migrasi: users (name, email nullable unique, phone nullable unique, email_verified_at, phone_verified_at, password nullable),
   auth_identities (user_id, provider [phone|google|email], provider_uid; unique provider+provider_uid), otp_codes
   (phone, code_hash, expires_at, attempts, consumed_at).
2. Login/registrasi email + password (verifikasi email, password min 8, hash bawaan Laravel).
3. Login Google via Laravel Socialite. Bila email sudah ada, tautkan ke user yang sama (jangan buat akun ganda).
4. Login nomor HP dengan OTP 6 digit:
   - normalisasi ke +62...
   - OTP di-hash, berlaku 5 menit, maksimal 5 percobaan, sekali pakai
   - rate limit per nomor dan per IP
   - pengiriman lewat interface OtpSender dengan implementasi LogOtpSender (dev) dan satu driver nyata yang bisa diganti (isi placeholder untuk Fonnte/Twilio), dikirim via queue
5. Halaman "Perangkat yang login" (daftar sesi + tombol cabut) dan logout.
6. Middleware agar semua halaman modul hanya untuk user login. Halaman login/daftar bergaya mobile-first, dengan tiga tombol metode yang jelas.
7. Test: alur tiap metode login, OTP kedaluwarsa, OTP salah 5x, rate limit, sesi habis setelah 30 hari, penautan akun Google ke email yang sama.

Jangan kerjakan modul wedding atau dashboard.
```

---

## Prompt 3: Wedding, Onboarding, dan Seeder Template

```text
Baca docs/README.md bagian 3 (terutama 3.3 dan 3.4), 7, dan 10.6. Baca juga docs/Wedding_Planner_Excel.xlsx untuk isi seeder.

TAHAP 3: DATA WEDDING + ONBOARDING.
1. Migrasi: weddings (owner_id, groom_name, bride_name, wedding_date, total_budget, savings_target, timeline_start_date),
   wedding_members (wedding_id, user_id, role [owner|partner|viewer]).
2. Trait BelongsToWedding + global scope yang membatasi semua query ke wedding milik user yang login. Buat Policy dasar.
   Tulis test yang membuktikan user A tidak bisa mengakses data user B.
3. Wizard onboarding 3 langkah setelah registrasi: (a) nama kedua mempelai, (b) tanggal pernikahan, (c) total budget atau pilih skenario.
   Bila user belum punya wedding, semua halaman modul harus mengarahkan ke wizard.
4. Seeder template (data global, bukan per user), disalin dari Excel dan sudah dibersihkan sesuai README 3.3:
   - budget_scenarios + budget_scenario_items: 10/20/30/50/75/100 jt, validasi total tiap skenario = nominalnya (BRL-07)
   - template timeline (44 tugas), template administrasi (15 dokumen + catatan syarat nikah), template rundown (Lamaran 11 item, Akad&Resepsi 22 item)
   Gunakan tabel template_* atau seeder class yang dipanggil saat wedding dibuat. Pilih yang paling sederhana dan jelaskan.
5. Saat wedding dibuat, generate timeline dari template: tanggal disusun MUNDUR dari hari-H lewat service TimelineGenerator (ada unit test).
6. Status memakai StatusEnum baku (todo, in_progress, done). Tampilan: Belum, Proses, Selesai.

Jangan membuat UI modul selain wizard.
```

---

## Prompt 4: Library Komponen Blade

```text
Baca docs/README.md bagian 9 dan 10. Lihat docs/prototype/ hanya untuk gaya visual.

TAHAP 4: KOMPONEN UI REUSABLE.
Buat semua komponen berikut di resources/views/components (anonymous component atau class component):
page-header, stat-card, progress-bar, status-badge (satu sumber label/warna/ikon dari StatusEnum; jangan bergantung warna saja),
money, form/input, form/select, form/money-input (pemisah ribuan otomatis + inputmode numeric), form/date, modal,
bottom-sheet (modal di desktop, sheet dari bawah di HP), empty-state, checklist-item, confirm-dialog, toast, chart (Chart.js), payment-timeline,
dan data-list.

data-list wajib:
- menerima endpoint JSON, kolom, dan filter
- tampil sebagai TABEL di desktop dan KARTU di HP
- mendukung loading skeleton, empty state, paginasi, pencarian, dan filter via query string
- dibuat dengan Alpine.js (fetch ke endpoint, format respons { data, meta, summary })

Buat halaman /dev/components (hanya environment local) yang memamerkan semua komponen dengan contoh data. Ukuran target sentuh minimal 44px, kontras teks minimal 4.5:1.
Tulis test render dasar untuk komponen yang punya logika (money, status-badge, progress-bar).
```

---

## Prompt 5: Modul Keuangan (Skenario, Anggaran, Tabungan) + Dashboard

```text
Baca docs/README.md bagian 3.3, 3.4 (BRL-02 s/d BRL-08), 4.1, 4.3, 4.4, 4.5, dan 10.4. Referensi tampilan: docs/prototype/.

TAHAP 5: MODUL KEUANGAN.
Pelajari BUG di Excel yang tidak boleh terbawa (README 3.3 no. 1-3, 7, 8). Khususnya: total dihitung dari tagihan dan pembayaran, BUKAN menjumlahkan semua kolom.

1. Migrasi + model + FormRequest + API Resource + Policy + Controller untuk: budget_items, payments, savings_entries.
2. Service BudgetCalculator: amount_due, total_paid (Σ payments), remaining = amount_due - total_paid; ringkasan per acara dan keseluruhan.
   Peringatan bila remaining negatif atau total anggaran melewati total_budget. Unit test lengkap, termasuk kasus Termin ke-3 dan seterusnya (tidak dibatasi 2).
3. Service SavingsCalculator: terkumpul = Σ setoran, progres (maks tampil 100%, kelebihan terpisah), dan "perlu menabung Rp X per bulan" untuk sisa bulan menuju wedding_date.
   Validasi nominal min Rp1.000 (cegah data sampah seperti di Excel).
4. Skenario Budget: pilih skenario (chip), bandingkan dua skenario berdampingan, tombol "Terapkan ke Anggaran" yang membuat budget_items (mahar default ke acara Akad).
5. Anggaran: tab Lamaran/Akad/Resepsi, kartu per item dengan bar dibayar vs sisa, tombol "+ Catat pembayaran" (bottom sheet), ringkasan sticky.
6. Tabungan: progress besar, tombol "+ Setor", setoran per mempelai (groom/bride), grafik bulanan.
7. Dashboard (GET /api/v1/dashboard/summary): hitung mundur H-xx, progres timeline, budget (total/dibayar/sisa), tabungan, seserahan, administrasi, "tugas berikutnya" dan "tagihan terdekat". Semua angka dari service, bukan input manual.
8. Test feature: otorisasi antar-wedding, validasi, dan akurasi angka ringkasan menggunakan data contoh dari Excel (hasil harus Rp74.150.000 total tagihan, bukan Rp181.850.000).

Gunakan komponen dari Tahap 4. Jangan menulis ulang HTML tabel/kartu.
```

---

## Prompt 6: Modul Persiapan (Timeline, Administrasi, Seserahan, Vendor)

```text
Baca docs/README.md bagian 4.2, 4.6, 4.7, 4.8 dan 10.4.

TAHAP 6: MODUL PERSIAPAN.
1. Timeline: CRUD tugas (judul, start, end, status, assignee [groom|bride|family|other], catatan, sort_order). Tampilan Daftar (default HP) dikelompokkan
   "Minggu ini / Berikutnya / Selesai" dengan checkbox optimistic update; tampilan Gantt mingguan hanya di desktop. Tugas lewat batas ditandai lembut.
2. Administrasi: checklist dokumen + status + catatan + nominal opsional. Panduan syarat nikah dalam accordion. Indikator "x dari y dokumen siap".
3. Seserahan: CRUD (nama, link, harga, kategori, status). Filter chip per kategori. Tampilkan DUA angka: total estimasi dan sudah dibeli. Link tampil sebagai domain + ikon, buka tab baru (rel="noopener noreferrer"); validasi URL hanya http/https.
4. Vendor: satu tabel dengan status (candidate|negotiation|fix). Tab "Kandidat" dan "Fix Kerjasama" adalah FILTER, bukan tabel kedua. Tombol Telepon (tel:) dan WhatsApp (wa.me) setelah normalisasi nomor. Validasi format telepon.
   Vendor berstatus fix menawarkan tombol "Jadikan item anggaran" (BRL-08).
5. Test feature untuk tiap modul (CRUD, validasi, otorisasi, perhitungan total seserahan).
Semua list lewat endpoint /api/v1 dan komponen data-list.
```

---

## Prompt 7: Modul Hari-H (Tamu, Rundown, Playlist)

```text
Baca docs/README.md bagian 4.9, 4.10, 4.11 dan 10.4.

TAHAP 7: MODUL HARI-H.
1. Tamu: tabel guests per orang (nama, sisi, kategori [teman|kolega|keluarga|tetangga|teman_orang_tua|vip], phone, pax, rsvp_status, catatan), soft delete.
   Ringkasan otomatis per sisi × kategori (sticky). Pencarian dan filter. Impor CSV (validasi per baris, laporan baris gagal) dan ekspor CSV.
2. Rundown: dua jenis (lamaran, akad_resepsi). Field: urutan, start_time, end_time, title, pic, description, highlights (kolom JSON array), is_done.
   Drag-and-drop urut ulang (endpoint /reorder), peringatan bila jam tumpang tindih, ekspor PDF.
   "Mode Hari-H": layar besar yang menyorot acara berjalan dan berikutnya berdasarkan jam sekarang.
3. Playlist: lagu per momen (akad, masuk, makan, penutup), link opsional, drag-and-drop urut ulang.
4. Test: impor CSV, reorder, deteksi tumpang tindih jam, otorisasi.
```

---

## Prompt 8: Hardening, Performa, dan Deploy

```text
Baca docs/README.md bagian 5.3, 12, dan 15.

TAHAP 8: FINALISASI.
1. Audit keamanan: rate limit di semua endpoint auth/OTP, CSRF, mass assignment ($fillable), escape output, header keamanan (CSP dasar, X-Frame-Options), cek IDOR di SEMUA endpoint (test otomatis lintas-wedding untuk setiap resource).
2. Performa: eager loading (cek N+1 dengan preventLazyLoading di local), indeks (wedding_id,status), (wedding_id,event), (wedding_id,side,category), cache ringkasan dashboard singkat.
3. Fitur akun: ekspor data pribadi dan hapus akun (UU PDP), halaman privasi dan syarat.
4. UX polish: skeleton loading, empty state ramah di semua modul, toast + Urungkan setelah hapus, dark mode (prefers-color-scheme), cek di lebar 360px.
5. Observabilitas: log terstruktur, health check /up, integrasi Sentry (opsional lewat env).
6. Deploy: Dockerfile produksi, panduan .env produksi, backup MySQL harian (mysqldump), queue worker via Supervisor/Horizon, perintah `php artisan optimize`.
7. Perbarui docs/README.md agar sesuai hasil akhir dan tulis CHANGELOG.
Keluarkan checklist "siap rilis" dan daftar risiko yang masih tersisa.
```

---

## Prompt Tambahan: Mengonversi Prototipe Lama ke Blade

Pakai ini bila ingin AI **menyalin tampilan** prototipe yang sudah ada, bukan mendesain ulang.

```text
Lihat docs/prototype/. Ini prototipe frontend lokal (data masih di browser, tanpa login/API/database).
Tugas: jadikan prototipe ini referensi VISUAL untuk modul [NAMA MODUL].

Langkah:
1. Inventarisasi: daftar elemen UI berulang di prototipe (kartu, badge, tabel, form) dan petakan ke komponen di resources/views/components.
   Bila ada pola baru yang belum ada komponennya, buat komponen baru, bukan menyalin HTML.
2. Petakan state/data yang tersimpan di browser (localStorage/array JS) ke tabel dan field di database (docs/README.md bagian 7). Tulis tabel pemetaannya dulu.
3. Hapus semua penyimpanan lokal dan data dummy; ganti dengan fetch ke /api/v1.
4. Pertahankan UX yang bagus dari prototipe, tapi perbaiki yang menyalahi README (mis. status tidak baku, angka dihitung manual di JS).
5. Jangan menyalin rumus dari prototipe tanpa memeriksanya terhadap aturan bisnis BRL-xx; hitung ulang di service PHP dan buat test.
```

---

## Tips Menjalankan Prompt

| Tips | Alasan |
|---|---|
| Satu tahap per sesi, commit setelah lulus review | Menjaga perubahan kecil dan mudah di-rollback |
| Selalu minta "tampilkan rencana file dulu" untuk tahap 2, 3, 5 | Mencegah keputusan arsitektur yang salah arah |
| Jalankan `pint`, `larastan`, `php artisan test` setelah tiap tahap | Kualitas terjaga sejak awal |
| Uji manual di HP sungguhan atau DevTools 360px | Fokus produk adalah mobile-first |
| Verifikasi angka keuangan dengan data Excel | Excel punya bug subtotal; jangan sampai tertiru |
| Jangan menempelkan secret (API key Google/OTP) ke prompt | Simpan di `.env` |

## Prompt Perbaikan Cepat (dipakai saat hasil kurang tepat)

```text
Hasil tahap ini menyimpang dari docs/README.md pada hal berikut: [sebutkan]. Perbaiki hanya bagian itu.
Jelaskan akar masalahnya, ubah seminimal mungkin, tambahkan/ubah test yang membuktikan perbaikan, jangan menyentuh modul lain.
```

```text
Lakukan review kode untuk tahap ini dengan sudut pandang senior engineer. Periksa: (1) kebocoran data antar-wedding (IDOR),
(2) logika hitung uang vs BRL-xx, (3) HTML berulang yang seharusnya komponen, (4) N+1 query, (5) test yang kurang.
Beri daftar temuan berurutan berdasarkan tingkat risiko, jangan langsung mengubah kode.
```

---

# Bagian V — Spesifikasi Direktori Vendor

# Spesifikasi Aplikasi Direktori Vendor Pernikahan

Dokumen ini dipakai sebagai acuan (prompt/konteks) untuk vibe coding. Isinya: kategori vendor, input data per kategori, struktur database, dan cara data ditampilkan di aplikasi.

---

## 1. Tujuan Aplikasi

- Calon pengantin bisa **mencari, memfilter, membandingkan, dan menghubungi** vendor pernikahan.
- Vendor / admin bisa **mengisi data** sesuai kategori usahanya.
- Setiap kategori punya **field input yang berbeda**, tetapi halaman daftar dan detail dibangun dengan **satu sistem yang sama** (schema-driven), supaya mudah ditambah kategori baru.

---

## 2. Daftar Kategori (Final)

| No | Kategori (label di UI) | Slug | Ringkasan |
|---|---|---|---|
| 1 | Venue | `venue` | Gedung / tempat acara |
| 2 | Decoration | `decoration` | Dekorasi & pelaminan |
| 3 | Wedding Organizer | `wedding-organizer` | WO / wedding planner |
| 4 | MUA | `mua` | Make up artist |
| 5 | Catering | `catering` | Katering makanan |
| 6 | Photography | `photography` | Foto & video |
| 7 | Attire | `attire` | Busana pengantin & keluarga |
| 8 | Hand Bouquet | `hand-bouquet` | Buket tangan & rangkaian bunga pengantin |
| 9 | MC | `mc` | Pembawa acara |
| 10 | Entertainment | `entertainment` | Band, DJ, penyanyi, tari, dll |

Catatan: nama kategori memakai bahasa Inggris sesuai tampilan dropdown di aplikasi. Urutan di tabel ini menjadi `sort_order` di database. Jika ada kategori lain di dropdown yang belum terlihat (daftar masih bisa di-scroll), tambahkan dengan pola yang sama di Bagian 4.

---

## 3. Konsep Utama: Data Umum + Data Spesifik Kategori

Setiap vendor terdiri dari dua bagian:

1. **Field umum**: dimiliki semua vendor (nama, kota, kontak, harga mulai, dll).
2. **Field spesifik kategori**: berbeda tiap kategori (misal kapasitas tamu untuk Venue, bahasa untuk MC).

### 3.1 Field Umum (semua kategori)

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `name` | text | Ya | Nama vendor / brand |
| `slug` | text | Auto | URL ramah, dibuat dari nama |
| `category_id` | relasi | Ya | Kategori vendor |
| `tagline` | text (maks 120 huruf) | Tidak | Deskripsi singkat 1 baris |
| `description` | textarea / rich text | Ya | Deskripsi lengkap |
| `city` | select | Ya | Kota utama |
| `service_area` | multiselect | Tidak | Kota/wilayah yang dilayani |
| `address` | text | Tidak | Alamat lengkap |
| `latitude`, `longitude` | number | Tidak | Untuk peta |
| `price_min` | currency (Rp) | Ya | Harga mulai dari |
| `price_max` | currency (Rp) | Tidak | Harga sampai |
| `price_unit` | select | Ya | per paket / per pax / per jam / per hari / per item |
| `whatsapp` | text | Ya | Format 62xxx, dipakai untuk tombol chat |
| `phone` | text | Tidak | |
| `email` | text | Tidak | |
| `instagram` | text | Tidak | Username tanpa @ |
| `website` | url | Tidak | |
| `cover_image` | image | Ya | Foto utama |
| `gallery` | image[] | Tidak | Maks 20 foto |
| `video_url` | url | Tidak | YouTube/Instagram |
| `operating_hours` | text | Tidak | |
| `down_payment_percent` | number | Tidak | Persentase DP |
| `payment_terms` | textarea | Tidak | Skema pembayaran |
| `cancellation_policy` | textarea | Tidak | Kebijakan pembatalan |
| `is_verified` | boolean | Admin | Badge terverifikasi |
| `is_featured` | boolean | Admin | Tampil di rekomendasi |
| `status` | enum | Admin | draft / published / archived |

### 3.2 Paket Harga (opsional, semua kategori)

Banyak vendor punya beberapa paket. Dibuat sebagai tabel terpisah (`vendor_packages`).

| Field | Tipe | Keterangan |
|---|---|---|
| `package_name` | text | Contoh: "Paket Silver" |
| `price` | currency | |
| `description` | textarea | |
| `inclusions` | text[] | Daftar yang termasuk (bullet) |
| `exclusions` | text[] | Daftar yang tidak termasuk |
| `is_popular` | boolean | Badge "Paling Populer" |

---

## 4. Field Spesifik per Kategori

Tipe field yang dipakai:

- `text`, `textarea`, `number`, `currency`
- `select` (pilih satu), `multiselect` (pilih banyak)
- `boolean` (Ya/Tidak)
- `range` (min–max)
- `list` (daftar teks bebas, bisa tambah baris)
- `url`, `image`

### 4.1 Venue

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `venue_type` | Tipe tempat | select | Ya | Ballroom hotel, Gedung serbaguna, Outdoor/garden, Pantai, Rumah/halaman, Resto/cafe, Masjid/gereja/pura |
| `setting` | Konsep ruang | multiselect | Tidak | Indoor, Outdoor, Semi-outdoor |
| `capacity_min` | Kapasitas minimum | number | Ya | Jumlah tamu |
| `capacity_max` | Kapasitas maksimum | number | Ya | |
| `capacity_type` | Jenis kapasitas | select | Ya | Standing / Theater / Round table |
| `parking_capacity` | Kapasitas parkir | number | Tidak | Mobil |
| `has_ac` | AC | boolean | Tidak | |
| `rental_duration_hours` | Durasi sewa | number | Ya | Jam |
| `overtime_fee` | Biaya overtime per jam | currency | Tidak | |
| `facilities` | Fasilitas | multiselect | Tidak | Ruang rias, Ruang keluarga, Genset, Sound system, Panggung, Lift, Musala, Toilet VIP |
| `in_house_catering` | Wajib katering internal | boolean | Ya | |
| `outside_vendor_policy` | Kebijakan vendor luar | select | Tidak | Bebas / Dengan biaya / Tidak boleh. Tampil jika `in_house_catering` = Tidak |
| `accommodation_rooms` | Jumlah kamar menginap | number | Tidak | |
| `wedding_style` | Gaya/adat yang didukung | multiselect | Tidak | Adat Jawa, Sunda, Minang, Batak, Bali, Internasional, dll |
| `ceremony_allowed` | Bisa untuk akad/pemberkatan | boolean | Tidak | |

### 4.2 Decoration

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `decor_styles` | Gaya dekorasi | multiselect | Ya | Rustic, Modern minimalis, Klasik/Luxury, Garden, Tradisional/adat, Bohemian, Scandinavian |
| `decor_scope` | Cakupan dekorasi | multiselect | Ya | Pelaminan, Photobooth, Entrance/gate, Meja tamu, Meja akad, Aisle/jalur, Ceiling decor |
| `flower_type` | Jenis bunga | select | Tidak | Fresh / Artificial / Campuran |
| `adat_supported` | Adat yang didukung | multiselect | Tidak | Jawa, Sunda, Betawi, Minang, Bali, dll |
| `custom_design` | Bisa desain custom | boolean | Tidak | |
| `includes_setup_teardown` | Termasuk pasang & bongkar | boolean | Tidak | |
| `site_survey` | Survey lokasi | select | Tidak | Gratis / Berbayar / Tidak ada |
| `setup_time_hours` | Waktu pemasangan | number | Tidak | Jam |

### 4.3 Wedding Organizer

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `wo_service_level` | Tingkat layanan | select | Ya | Full planning, Partial planning, On the day coordinator |
| `team_size` | Jumlah tim saat hari-H | number | Ya | |
| `weddings_handled` | Pengalaman (jumlah pernikahan) | number | Tidak | |
| `years_experience` | Tahun pengalaman | number | Tidak | |
| `guest_capacity_handled` | Kapasitas tamu yang pernah ditangani | range | Tidak | Min–max |
| `services_included` | Layanan termasuk | multiselect | Ya | Konsep & desain, Pencarian vendor, Budgeting, Rundown, Technical meeting, Rehearsal, Koordinasi keluarga, Seserahan, Manajemen tamu/usher |
| `meeting_count` | Jumlah meeting | number | Tidak | |
| `rehearsal_included` | Termasuk gladi bersih | boolean | Tidak | |
| `preferred_vendor_list` | Punya daftar vendor rekanan | boolean | Tidak | |

### 4.4 MUA

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `mua_services` | Layanan | multiselect | Ya | Make up pengantin, Make up keluarga, Make up tamu/bridesmaid, Hijab do, Hairdo/hairdo adat, Pasang aksesori |
| `makeup_styles` | Gaya make up | multiselect | Tidak | Natural/flawless, Glam, Adat (Paes, Siger, dll), Korean look, Soft glam |
| `makeup_brands` | Produk/brand yang dipakai | list | Tidak | |
| `hijab_friendly` | Melayani pengantin berhijab | boolean | Tidak | |
| `adat_supported` | Adat yang dikuasai | multiselect | Tidak | Jawa, Sunda, Betawi, Minang, Bali, dll |
| `trial_makeup` | Tersedia trial | boolean | Tidak | |
| `trial_fee` | Biaya trial | currency | Tidak | Tampil jika `trial_makeup` = Ya |
| `onsite_service` | Datang ke lokasi | boolean | Tidak | |
| `team_size` | Jumlah MUA dalam tim | number | Tidak | |
| `family_makeup_price` | Harga make up keluarga | currency | Tidak | Per orang |
| `touch_up_included` | Termasuk touch up | boolean | Tidak | |
| `session_duration_hours` | Durasi layanan | number | Tidak | Jam |

### 4.5 Catering

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `service_style` | Gaya penyajian | multiselect | Ya | Buffet, Prasmanan, Plated, Food stall, Gubukan, Tumpeng/box |
| `cuisine_types` | Jenis masakan | multiselect | Ya | Indonesia, Chinese, Western, Jepang, Timur Tengah, Nusantara daerah |
| `min_pax` | Minimum porsi | number | Ya | |
| `price_per_pax_min` | Harga per pax (mulai) | currency | Ya | |
| `menu_items` | Contoh menu | list | Tidak | Satu menu per baris |
| `menu_pdf` | File menu (PDF) | url | Tidak | |
| `halal` | Halal | boolean | Ya | |
| `vegetarian_option` | Opsi vegetarian | boolean | Tidak | |
| `allergen_info` | Info alergen | textarea | Tidak | |
| `includes_staff` | Termasuk pramusaji | boolean | Tidak | |
| `includes_equipment` | Termasuk peralatan (piring, gelas, linen) | boolean | Tidak | |
| `food_tasting` | Tersedia food tasting | boolean | Tidak | |
| `tasting_fee` | Biaya tasting | currency | Tidak | Tampil jika `food_tasting` = Ya |
| `order_lead_time_days` | Pemesanan minimal H- | number | Tidak | |

### 4.6 Photography

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `service_types` | Layanan | multiselect | Ya | Foto, Video, Drone, Same day edit (SDE), Livestream, Photobooth |
| `photo_style` | Gaya foto | multiselect | Tidak | Candid, Classic, Cinematic, Dokumenter, Fine art |
| `coverage_hours` | Durasi liputan | number | Ya | Jam |
| `photographer_count` | Jumlah fotografer | number | Ya | |
| `videographer_count` | Jumlah videografer | number | Tidak | |
| `deliverables` | Hasil yang diterima | multiselect | Ya | Soft file semua foto, Foto edit terbaik, Album cetak, Magnetic album, Cetak ukuran besar, Video highlight, Video full, Teaser |
| `edited_photo_count` | Jumlah foto edit | number | Tidak | |
| `delivery_time_days` | Waktu pengerjaan | number | Ya | Hari |
| `raw_files_included` | Termasuk file RAW | boolean | Tidak | |
| `prewedding_included` | Termasuk prewedding | boolean | Tidak | |
| `travel_fee_policy` | Biaya transport luar kota | text | Tidak | |
| `extra_hour_fee` | Biaya tambahan per jam | currency | Tidak | |

### 4.7 Attire

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `attire_for` | Untuk siapa | multiselect | Ya | Pengantin wanita, Pengantin pria, Orang tua, Keluarga, Bridesmaid/groomsmen, Pagar ayu/pagar bagus |
| `attire_service` | Jenis layanan | multiselect | Ya | Sewa, Beli/ready, Jahit custom |
| `outfit_types` | Jenis busana | multiselect | Ya | Gaun (gown), Kebaya, Jas/tuxedo, Beskap, Baju adat, Busana muslim, Seragam keluarga |
| `adat_supported` | Adat / gaya | multiselect | Tidak | Jawa, Sunda, Betawi, Minang, Bali, Modern, Internasional |
| `outfit_sizes` | Ukuran tersedia | multiselect | Tidak | XS, S, M, L, XL, XXL, Custom |
| `colors_available` | Warna tersedia | list | Tidak | |
| `rental_duration_days` | Durasi sewa | number | Tidak | Hari. Tampil jika layanan mencakup Sewa |
| `rental_deposit` | Uang jaminan sewa | currency | Tidak | |
| `fitting_count` | Jumlah fitting | number | Tidak | |
| `alteration_included` | Termasuk perbaikan ukuran | boolean | Tidak | |
| `cleaning_included` | Termasuk dry clean | boolean | Tidak | |
| `custom_lead_time_weeks` | Waktu pengerjaan custom | number | Tidak | Minggu. Tampil jika layanan mencakup Jahit custom |
| `catalog_url` | Link katalog | url | Tidak | |

### 4.8 Hand Bouquet

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `bouquet_products` | Produk | multiselect | Ya | Hand bouquet pengantin, Bouquet bridesmaid, Boutonniere, Corsage, Flower crown, Bouquet toss, Petal/tabur bunga |
| `flower_type` | Jenis bunga | select | Ya | Fresh / Artificial / Preserved (dried) / Campuran |
| `bouquet_styles` | Gaya | multiselect | Tidak | Classic round, Cascade, Wild/garden, Minimalis, Korean style, Hijab/modest |
| `color_palette` | Palet warna tersedia | list | Tidak | Contoh: Putih, Blush pink, Sage green |
| `flower_list` | Bunga yang digunakan | list | Tidak | Contoh: Mawar, Peony, Baby breath |
| `bouquet_sizes` | Ukuran | multiselect | Tidak | Small, Medium, Large |
| `custom_design` | Desain custom | boolean | Tidak | |
| `preservation_service` | Layanan pengawetan bunga | boolean | Tidak | |
| `delivery_included` | Termasuk pengantaran | boolean | Tidak | |
| `delivery_areas` | Area pengantaran | multiselect | Tidak | |
| `order_lead_time_days` | Pemesanan minimal H- | number | Ya | |

### 4.9 MC

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `mc_style` | Gaya membawakan acara | multiselect | Ya | Formal, Santai/fun, Romantis, Adat, Religi/islami, Kristiani |
| `languages` | Bahasa | multiselect | Ya | Indonesia, Inggris, Jawa, Sunda, Mandarin, Arab |
| `mc_gender` | Gender | select | Tidak | Pria / Wanita / Duet |
| `wedding_events` | Jenis acara | multiselect | Ya | Akad nikah, Pemberkatan, Resepsi, Siraman, Midodareni, Sangjit, Lamaran |
| `adat_supported` | Adat yang dikuasai | multiselect | Tidak | Jawa, Sunda, Betawi, Minang, Batak, Bali, dll |
| `years_experience` | Tahun pengalaman | number | Tidak | |
| `weddings_handled` | Jumlah pernikahan ditangani | number | Tidak | |
| `duration_hours` | Durasi tugas | number | Ya | Jam |
| `briefing_included` | Termasuk briefing & rundown | boolean | Tidak | |
| `script_prepared` | Menyiapkan naskah acara | boolean | Tidak | |
| `own_sound_system` | Bawa sound sendiri | boolean | Tidak | |
| `overtime_fee` | Biaya overtime per jam | currency | Tidak | |
| `travel_fee_policy` | Biaya transport luar kota | text | Tidak | |
| `sample_video_url` | Link contoh video | url | Tidak | YouTube/Instagram |

### 4.10 Entertainment

Catatan: pembawa acara dipisah ke kategori **MC**. Kategori ini untuk hiburan di luar MC.

| Key | Label | Tipe | Wajib | Opsi / Catatan |
|---|---|---|---|---|
| `entertainment_type` | Jenis hiburan | select | Ya | Band live, Akustik, DJ, Penyanyi solo, Orkestra/string, Saxophone/violin, Tari tradisional, Musik tradisional/gamelan, Magician/performer |
| `music_genres` | Genre | multiselect | Tidak | Pop, Jazz, Dangdut, Klasik, Kroncong, Rock, Campursari, EDM |
| `performer_count` | Jumlah personel | number | Ya | |
| `performance_duration_minutes` | Durasi tampil | number | Ya | Menit |
| `sets_count` | Jumlah sesi | number | Tidak | |
| `equipment_included` | Termasuk sound system | boolean | Tidak | |
| `song_request` | Bisa request lagu | boolean | Tidak | |
| `repertoire` | Contoh daftar lagu | list | Tidak | |
| `sample_media_url` | Link contoh (YouTube/SoundCloud) | url | Tidak | |
| `overtime_fee` | Biaya overtime | currency | Tidak | |
| `travel_fee_policy` | Biaya transport luar kota | text | Tidak | |

---

## 5. Struktur Database

Disarankan memakai **PostgreSQL / Supabase** (kolom `JSONB` untuk data spesifik kategori) atau Firebase Firestore.

### 5.1 Tabel `categories`

```sql
CREATE TABLE categories (
  id           UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  slug         TEXT UNIQUE NOT NULL,          -- 'venue', 'hand-bouquet', ...
  name         TEXT NOT NULL,                 -- 'Venue', 'Hand Bouquet', ...
  icon         TEXT,                          -- nama ikon
  sort_order   INT DEFAULT 0,
  field_schema JSONB NOT NULL                 -- definisi field spesifik (lihat bagian 6)
);
```

Seed awal kategori:

```sql
INSERT INTO categories (slug, name, sort_order, field_schema) VALUES
('venue','Venue',1,'[]'),
('decoration','Decoration',2,'[]'),
('wedding-organizer','Wedding Organizer',3,'[]'),
('mua','MUA',4,'[]'),
('catering','Catering',5,'[]'),
('photography','Photography',6,'[]'),
('attire','Attire',7,'[]'),
('hand-bouquet','Hand Bouquet',8,'[]'),
('mc','MC',9,'[]'),
('entertainment','Entertainment',10,'[]');
-- field_schema diisi sesuai tabel di Bagian 4
```

### 5.2 Tabel `vendors`

```sql
CREATE TABLE vendors (
  id                   UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  category_id          UUID REFERENCES categories(id) NOT NULL,
  name                 TEXT NOT NULL,
  slug                 TEXT UNIQUE NOT NULL,
  tagline              TEXT,
  description          TEXT,
  city                 TEXT NOT NULL,
  service_area         TEXT[],
  address              TEXT,
  latitude             DOUBLE PRECISION,
  longitude            DOUBLE PRECISION,
  price_min            BIGINT NOT NULL,
  price_max            BIGINT,
  price_unit           TEXT NOT NULL,
  whatsapp             TEXT NOT NULL,
  phone                TEXT,
  email                TEXT,
  instagram            TEXT,
  website              TEXT,
  cover_image          TEXT,
  gallery              TEXT[],
  video_url            TEXT,
  down_payment_percent INT,
  payment_terms        TEXT,
  cancellation_policy  TEXT,
  attributes           JSONB DEFAULT '{}',    -- semua field spesifik kategori
  is_verified          BOOLEAN DEFAULT FALSE,
  is_featured          BOOLEAN DEFAULT FALSE,
  status               TEXT DEFAULT 'draft',
  rating_avg           NUMERIC(2,1) DEFAULT 0,
  rating_count         INT DEFAULT 0,
  created_at           TIMESTAMPTZ DEFAULT now(),
  updated_at           TIMESTAMPTZ DEFAULT now()
);

CREATE INDEX idx_vendors_category ON vendors(category_id);
CREATE INDEX idx_vendors_city ON vendors(city);
CREATE INDEX idx_vendors_attributes ON vendors USING GIN (attributes);
```

### 5.3 Tabel pendukung

```sql
CREATE TABLE vendor_packages (
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  vendor_id   UUID REFERENCES vendors(id) ON DELETE CASCADE,
  name        TEXT NOT NULL,
  price       BIGINT NOT NULL,
  description TEXT,
  inclusions  TEXT[],
  exclusions  TEXT[],
  is_popular  BOOLEAN DEFAULT FALSE,
  sort_order  INT DEFAULT 0
);

CREATE TABLE reviews (
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  vendor_id   UUID REFERENCES vendors(id) ON DELETE CASCADE,
  user_id     UUID,
  rating      INT CHECK (rating BETWEEN 1 AND 5),
  comment     TEXT,
  event_date  DATE,
  created_at  TIMESTAMPTZ DEFAULT now()
);

CREATE TABLE favorites (
  user_id    UUID,
  vendor_id  UUID REFERENCES vendors(id) ON DELETE CASCADE,
  PRIMARY KEY (user_id, vendor_id)
);

CREATE TABLE inquiries (          -- opsional: permintaan penawaran
  id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  vendor_id   UUID REFERENCES vendors(id),
  name        TEXT,
  phone       TEXT,
  event_date  DATE,
  guest_count INT,
  message     TEXT,
  created_at  TIMESTAMPTZ DEFAULT now()
);
```

---

## 6. Schema Field (Kunci Sistem Dinamis)

Setiap kategori menyimpan **definisi field** di kolom `categories.field_schema`. Form input dan halaman detail dibuat otomatis dari schema ini, sehingga tidak perlu membuat form dan halaman terpisah untuk tiap kategori.

### 6.1 Format satu definisi field

```json
{
  "key": "capacity_max",
  "label": "Kapasitas maksimum",
  "type": "number",
  "required": true,
  "unit": "tamu",
  "options": [],
  "placeholder": "Contoh: 800",
  "help": "Jumlah tamu maksimum yang muat di ruangan",
  "group": "Kapasitas",
  "show_in_card": true,
  "filterable": true,
  "display": "keyvalue",
  "visible_if": null
}
```

| Properti | Fungsi |
|---|---|
| `key` | Nama field di `attributes` JSON |
| `label` | Teks label (form dan detail) |
| `type` | text, textarea, number, currency, select, multiselect, boolean, range, list, url |
| `required` | Validasi wajib isi |
| `unit` | Satuan yang ditempel di angka ("tamu", "jam", "hari") |
| `options` | Pilihan untuk select / multiselect |
| `group` | Pengelompokan di halaman detail (bagian "Kapasitas", "Fasilitas", dst) |
| `show_in_card` | Tampil sebagai info ringkas di kartu daftar vendor |
| `filterable` | Muncul sebagai filter di halaman daftar |
| `display` | Cara tampil di detail: `keyvalue`, `chips`, `bullets`, `badge`, `yesno` |
| `visible_if` | Field hanya muncul jika kondisi terpenuhi, contoh `{"key":"food_tasting","equals":true}` |

### 6.2 Contoh schema kategori Venue (ringkas)

```json
{
  "slug": "venue",
  "name": "Venue",
  "field_schema": [
    { "key": "venue_type", "label": "Tipe tempat", "type": "select", "required": true,
      "options": ["Ballroom hotel","Gedung serbaguna","Outdoor / garden","Pantai","Rumah / halaman","Resto / cafe"],
      "group": "Informasi Venue", "show_in_card": true, "filterable": true, "display": "badge" },

    { "key": "capacity_min", "label": "Kapasitas minimum", "type": "number", "required": true,
      "unit": "tamu", "group": "Kapasitas", "display": "keyvalue" },

    { "key": "capacity_max", "label": "Kapasitas maksimum", "type": "number", "required": true,
      "unit": "tamu", "group": "Kapasitas", "show_in_card": true, "filterable": true, "display": "keyvalue" },

    { "key": "facilities", "label": "Fasilitas", "type": "multiselect",
      "options": ["Ruang rias","Genset","Sound system","Panggung","Lift","Musala","Toilet VIP"],
      "group": "Fasilitas", "filterable": true, "display": "chips" },

    { "key": "in_house_catering", "label": "Wajib katering internal", "type": "boolean",
      "required": true, "group": "Kebijakan", "display": "yesno" },

    { "key": "outside_vendor_policy", "label": "Kebijakan vendor luar", "type": "select",
      "options": ["Bebas","Dengan biaya","Tidak boleh"],
      "group": "Kebijakan", "display": "keyvalue",
      "visible_if": { "key": "in_house_catering", "equals": false } }
  ]
}
```

Schema 9 kategori lainnya dibuat dengan pola yang sama berdasarkan tabel di Bagian 4.

### 6.3 Contoh data vendor yang tersimpan (`attributes`)

```json
{
  "venue_type": "Ballroom hotel",
  "capacity_min": 300,
  "capacity_max": 800,
  "facilities": ["Ruang rias", "Genset", "Panggung", "Musala"],
  "in_house_catering": true
}
```

---

## 7. Alur Input Data (Form Vendor)

1. Admin/vendor memilih **kategori** terlebih dahulu (dropdown: Venue, Decoration, Wedding Organizer, MUA, Catering, Photography, Attire, Hand Bouquet, MC, Entertainment).
2. Aplikasi memuat `field_schema` kategori tersebut.
3. Form tampil dalam **3 bagian bertahap (stepper)**:
   - **Langkah 1: Info Umum** (field umum, Bagian 3.1)
   - **Langkah 2: Detail Kategori** (dibuat otomatis dari `field_schema`, dikelompokkan per `group`)
   - **Langkah 3: Foto, Paket & Review** (gallery, paket harga, pratinjau)
4. Setiap field dirender sesuai `type`:

| Tipe | Komponen UI |
|---|---|
| text | Input teks |
| textarea | Textarea |
| number | Input angka + satuan di sisi kanan |
| currency | Input angka dengan format Rp 1.000.000 |
| select | Dropdown / radio |
| multiselect | Checkbox grup atau chips yang bisa diklik |
| boolean | Toggle Ya/Tidak |
| range | Dua input (min dan max) |
| list | Daftar input dengan tombol "+ Tambah baris" |
| url | Input dengan validasi URL |

5. **Validasi**: field `required` wajib diisi; angka tidak boleh negatif; `capacity_min` ≤ `capacity_max`; WhatsApp harus diawali 62.
6. Field dengan `visible_if` hanya muncul jika kondisinya terpenuhi. Untuk field yang tampil bersyarat berdasarkan pilihan multiselect (misal "Durasi sewa" di Attire), gunakan kondisi `contains`.
7. Simpan sebagai **draft** dulu; admin mengubah ke **published** setelah verifikasi.
8. Data field umum disimpan ke kolom biasa, data spesifik kategori disimpan ke `attributes` (JSONB).

---

## 8. Halaman dan Alur Tampilan di Aplikasi

### 8.1 Peta Halaman

| Halaman | Route | Fungsi |
|---|---|---|
| Beranda | `/` | Hero, pencarian, kategori, vendor unggulan |
| Daftar kategori | `/vendor` | Grid 10 kategori |
| Daftar vendor per kategori | `/vendor/[kategori]` | Kartu vendor + filter |
| **Detail vendor** | `/vendor/[kategori]/[slug]` | Informasi lengkap |
| Favorit | `/favorit` | Vendor yang disimpan |
| Bandingkan | `/bandingkan` | Perbandingan 2–3 vendor |
| Form vendor (admin) | `/admin/vendor/new` | Tambah/edit vendor |

### 8.2 Halaman Daftar Vendor (`/vendor/[kategori]`)

**Kartu vendor** menampilkan:

- Foto cover, nama, badge terverifikasi
- Kota, rating (bintang + jumlah ulasan)
- Harga mulai dari ("Mulai Rp 25.000.000 / paket")
- **2–3 info ringkas dari field yang `show_in_card = true`**, contoh:

| Kategori | Contoh info ringkas di kartu |
|---|---|
| Venue | Ballroom hotel · hingga 800 tamu |
| Decoration | Rustic, Garden · termasuk pasang & bongkar |
| Wedding Organizer | Full planning · 12 orang tim |
| MUA | Natural, Glam · melayani hijab |
| Catering | Prasmanan · min. 200 pax |
| Photography | Foto + Video · 8 jam liputan |
| Attire | Sewa & custom · Kebaya, Gaun |
| Hand Bouquet | Fresh flower · pesan H-7 |
| MC | Indonesia, Inggris · 5 jam tugas |
| Entertainment | Band live · 4 personel · 2 x 45 menit |

- Tombol: ♡ Favorit, ⇄ Bandingkan

**Filter (sidebar / bottom sheet di mobile)**:

- Filter umum: kota, rentang harga, rating, terverifikasi saja
- **Filter dinamis kategori**: dibuat otomatis dari field `filterable = true`
  - `select` / `multiselect` → checkbox
  - `number` → slider rentang
  - `boolean` → toggle
- Urutan: Paling relevan, Harga terendah, Harga tertinggi, Rating tertinggi

**Cara filter bekerja (query JSONB)**:

```sql
-- Venue ballroom, kapasitas >= 500, ada fasilitas "Panggung"
SELECT * FROM vendors
WHERE category_id = :venue_id
  AND status = 'published'
  AND attributes->>'venue_type' = 'Ballroom hotel'
  AND (attributes->>'capacity_max')::int >= 500
  AND attributes->'facilities' ? 'Panggung';
```

### 8.3 Halaman Detail Vendor (`/vendor/[kategori]/[slug]`)

Data diambil dengan 2 langkah:

1. Ambil `vendor` (beserta `vendor_packages`, `reviews`) berdasarkan `slug`.
2. Ambil `category.field_schema` berdasarkan `vendor.category_id`.

Lalu halaman dirender dengan urutan berikut:

| Urutan | Bagian | Sumber data |
|---|---|---|
| 1 | **Galeri foto** (carousel + lightbox), video jika ada | `cover_image`, `gallery`, `video_url` |
| 2 | **Header**: nama, badge, kota, rating, tombol Favorit/Bagikan | field umum |
| 3 | **Harga mulai dari** + tombol sticky "Chat WhatsApp" | `price_min`, `price_unit`, `whatsapp` |
| 4 | **Tentang vendor** | `description`, `tagline` |
| 5 | **Detail kategori** (bagian dinamis, lihat di bawah) | `attributes` + `field_schema` |
| 6 | **Paket harga** (kartu, paket populer diberi badge) | `vendor_packages` |
| 7 | **Syarat & ketentuan**: DP, pembayaran, pembatalan | field umum |
| 8 | **Lokasi**: alamat + peta + area layanan | `address`, `latitude`, `longitude`, `service_area` |
| 9 | **Ulasan** | `reviews` |
| 10 | **Vendor serupa** | query kategori + kota yang sama |

#### Cara merender "Detail Kategori" secara dinamis

Pseudo-code:

```
groups = groupBy(field_schema, "group")

for each group in groups:
    tampilkan <Section title={group.name}>
        for each field in group.fields:
            value = vendor.attributes[field.key]

            if value kosong (null, "", [])      → lewati field ini
            if field.visible_if tidak terpenuhi → lewati

            render sesuai field.display:
                "keyvalue" → baris "Label : Nilai Satuan"
                "chips"    → daftar chip/tag
                "bullets"  → daftar berpoin
                "badge"    → badge berwarna
                "yesno"    → ikon ✔ / ✘ + label
```

**Aturan format nilai:**

| Tipe | Contoh tampilan |
|---|---|
| number + unit | `800 tamu` |
| currency | `Rp 150.000` |
| range | `300 – 800 tamu` |
| boolean | ✔ Ya / ✘ Tidak |
| multiselect | chip: `Ruang rias` `Genset` `Panggung` |
| list | poin-poin |
| url | tombol/link "Lihat contoh" |

**Contoh hasil tampilan detail untuk Venue:**

```
Informasi Venue
  Tipe tempat        [Ballroom hotel]

Kapasitas
  Kapasitas minimum  300 tamu
  Kapasitas maksimum 800 tamu

Fasilitas
  [Ruang rias] [Genset] [Panggung] [Musala]

Kebijakan
  Wajib katering internal   ✔ Ya
```

**Contoh untuk Hand Bouquet:**

```
Produk
  [Hand bouquet pengantin] [Bouquet bridesmaid] [Boutonniere]

Bunga
  Jenis bunga        [Fresh]
  Gaya               [Classic round] [Wild/garden]
  Palet warna        • Putih • Blush pink • Sage green

Layanan
  Desain custom              ✔ Ya
  Layanan pengawetan bunga   ✔ Ya
  Termasuk pengantaran       ✔ Ya
  Pemesanan minimal          H-7
```

**Contoh untuk MC:**

```
Gaya & Bahasa
  Gaya               [Formal] [Santai/fun]
  Bahasa             [Indonesia] [Inggris]
  Jenis acara        [Akad nikah] [Resepsi]

Pengalaman
  Tahun pengalaman   8 tahun
  Pernikahan ditangani  250+

Layanan
  Durasi tugas       5 jam
  Briefing & rundown ✔ Ya
  Bawa sound sendiri ✘ Tidak
  Overtime           Rp 300.000 / jam
  Contoh video       [Lihat contoh]
```

#### Tombol aksi (sticky di mobile)

- **Chat WhatsApp**: `https://wa.me/{whatsapp}?text=Halo, saya tertarik dengan {nama vendor} untuk acara tanggal ...`
- **Minta penawaran**: membuka form singkat (nama, tanggal acara, jumlah tamu, pesan) lalu simpan ke tabel `inquiries`
- **Simpan favorit** dan **Bandingkan**

### 8.4 Halaman Bandingkan

- Pilih 2–3 vendor dari **kategori yang sama**.
- Tabel berdampingan: kolom = vendor, baris = field umum (harga, kota, rating) lalu field kategori dari `field_schema`.
- Nilai yang berbeda antar vendor diberi highlight.

---

## 9. Rekomendasi Tech Stack (untuk Vibe Coding)

| Bagian | Pilihan |
|---|---|
| Framework | Next.js (App Router) + TypeScript |
| Styling | Tailwind CSS + shadcn/ui |
| Database & Auth | Supabase (PostgreSQL + Storage untuk foto) |
| Form | React Hook Form + Zod (validasi dibangun dari `field_schema`) |
| Peta | Leaflet / Google Maps embed |
| Deploy | Vercel |

---

## 10. Urutan Pengerjaan yang Disarankan

1. **Setup proyek** + koneksi database + tabel `categories` dan `vendors`.
2. **Seed** 10 kategori beserta `field_schema` (Bagian 4 dan 6).
3. Buat komponen **`DynamicField`** (form) dan **`DynamicDetail`** (tampilan) yang membaca schema.
4. Halaman **daftar kategori** dan **daftar vendor** + filter dinamis.
5. Halaman **detail vendor** (Bagian 8.3).
6. Form **tambah/edit vendor** (stepper, Bagian 7) + upload foto.
7. Fitur **paket harga**, **favorit**, **bandingkan**.
8. **Ulasan**, **inquiry**, dan **dashboard admin** (verifikasi vendor).
9. SEO (meta title, Open Graph per vendor), responsif mobile, dan pengujian.

---

## 11. Contoh Prompt untuk Vibe Coding

Salin dan tempel ke tools AI coding (Cursor, Claude Code, Lovable, dll) bersama file ini:

> Bangun aplikasi direktori vendor pernikahan berbahasa Indonesia menggunakan Next.js, TypeScript, Tailwind, dan Supabase, mengikuti file `wedding-vendor-spec.md`. Kategori: Venue, Decoration, Wedding Organizer, MUA, Catering, Photography, Attire, Hand Bouquet, MC, Entertainment. Mulai dari: (1) skema database dan seed kategori beserta `field_schema`, (2) komponen `DynamicField` yang merender input berdasarkan tipe field dan `DynamicDetail` yang merender detail vendor berdasarkan `display` dan `group`, (3) halaman daftar vendor dengan filter dinamis dari field `filterable`, (4) halaman detail vendor sesuai urutan di Bagian 8.3. Desain mobile-first, elegan, dengan nuansa warna lembut. Kerjakan bertahap dan tunggu konfirmasi setiap selesai satu langkah.

---

## 12. Catatan Pengembangan Lanjutan (Opsional)

- Akun vendor mandiri (vendor daftar dan kelola profil sendiri).
- Kalender ketersediaan tanggal per vendor.
- Kalkulator budget pernikahan dan checklist persiapan.
- Paket kolaborasi vendor (misal Venue + Catering + Decoration).
- Notifikasi WhatsApp otomatis saat ada inquiry.
- Multi-bahasa (Indonesia dan Inggris).

---

# Bagian VI — Spesifikasi Landing Page

Act as an Expert Conversion Copywriter and Senior UI/UX Developer. 
Create a high-converting, fully responsive landing page for a Wedding Planner SaaS product named "Bismillah Wedding Planner" (or "Rencana Kita").

TARGET AUDIENCE: 
Pasangan milenial & Gen Z di Indonesia yang sedang merencanakan pernikahan. Segmen 1: Budget ketat (<50jt) butuh kontrol. Segmen 2: Budget besar (>50jt) butuh efisiensi dan laporan profesional.

PRODUCT VALUE PROPOSITION: 
"Rencanakan pernikahan impianmu tanpa drama dan tanpa over-budget. Satu dashboard untuk Timeline, Budget Tracker, dan Skenario Anggaran."

TONE & VOICE: 
Elegan, menenangkan, empatik, dan solutif. Gunakan bahasa Indonesia yang santai namun premium.

DESIGN STYLE:
- Vibe: Modern, clean, airy, romantic.
- Colors: Sage Green (#8A9A5B), Cream (#FAF9F6), Charcoal (#2D2D2D) for text.
- Typography: Elegant Serif (Playfair Display) for Headline, Clean Sans-Serif (Inter) for body.

IMAGE & ASSET HANDLING (CRITICAL):
- DO NOT use real base64 images or external URLs that might break.
- Use a clean, styled placeholder DIV or use `https://placehold.co/` (with matching brand colors) for all images.
- For the Dashboard Mockup in Hero: Create a CSS-only mockup (a styled div with borders, shadows, and fake UI elements) that looks like a dashboard, OR use a large placeholder image with a text overlay saying "Dashboard UI Mockup".
- For Pre-wedding images: Use placeholder with text "Aesthetic Pre-wedding Photo (Portrait)".
- Add comments in the code (e.g., `<!-- GANTI GAMBAR DI SINI -->`) so the user knows exactly where to swap the images later.

STRUCTURE & COPYWRITING (AIDA Framework):
1. HERO SECTION:
   - Headline: "Persiapan Nikah Harusnya Jadi Momen Bahagia, Bukan Sumber Stres."
   - Sub-headline: 1 kalimat penjelas.
   - Primary CTA: "Mulai Rencanakan Gratis"
   - Secondary CTA: "Lihat Demo Dashboard"
   - Visual: Mockup Dashboard Skenario Budget.

2. TRUST BAR:
   - "Dipercaya 10.000+ Calon Pengantin", "Ekspor PDF Standar WO", "Data 100% Aman".

3. PAIN POINTS & SOLUTION:
   - 3 Masalah (Budget bocor, timeline kacau, debat pasangan).
   - 3 Solusi (Auto-reminder, Real-time tracking, Transparansi skenario).

4. FEATURE HIGHLIGHT (Bento Grid Layout):
   - Fitur 1: Skenario Anggaran (UI 10jt, 20jt, 50jt+).
   - Fitur 2: Timeline Pintar (Checklist otomatis).
   - Fitur 3: Rekomendasi Vendor Lokal.

5. PRICING SECTION:
   - Tier 1: "Gratis" (Budget <50jt) - Timeline basic, 1 skenario budget.
   - Tier 2: "Bismillah Pro" (Budget >50jt) - Unlimited skenario, Ekspor PDF, Prioritas Vendor. (Label: "Paling Populer").
   - Tier 3: "Wedding Organizer (B2B)" - License untuk WO.

6. FAQ:
   - Data aman? Cara bayar? Bisa sharing pasangan?

7. FOOTER CTA:
   - Headline: "Siap wujudkan pernikahan impianmu?"
   - Input: Email + Tanggal Nikah -> Button "Daftar Sekarang".

OUTPUT REQUIREMENT:
- Berikan kode HTML lengkap dengan Tailwind CSS (via CDN) dan sedikit Javascript untuk interaksi (FAQ accordion & mobile menu).
- Pastikan struktur kodenya bersih, semantik, dan responsif.
- Sertakan blok komentar yang sangat jelas pada setiap tag `<img>` atau `<div>` yang berfungsi sebagai placeholder gambar.

---

# Bagian VII — Catatan Migrasi

# Status Migrasi Laravel + Vue + Inertia

Terakhir diperbarui: 8 Desember 2026

Dokumen ini mencatat status aktual migrasi aplikasi di folder `apps/`. Rancangan teknis lengkap tetap ada di [MIGRASI LARAVEL VUE INERTIA.md](<./MIGRASI LARAVEL VUE INERTIA.md>).

## Ringkasan

- **Target:** Laravel tetap menjadi backend; Vue 3 + Inertia menjadi tampilan aplikasi secara bertahap.
- **Status saat ini:** Fondasi Inertia/Vue sudah terpasang. Dashboard, Anggaran, Skenario budget, Target tabungan, Seserahan, Administrasi, Kontak vendor, Daftar tamu, Rundown, Playlist, daftar Timeline, landing page, halaman autentikasi, onboarding, serta dashboard dan master data kota/vendor admin sudah memakai Vue + Inertia.
- **Penting:** Tampilan Gantt, pengaturan akun/perangkat, manajemen user, pengaturan situs, dan master data admin kategori vendor/template seserahan/skenario budget masih menggunakan Blade.
- Modul planner yang belum dimigrasikan masih memakai halaman Blade dan sebagian memakai transisi khusus berbasis Vanilla JavaScript; itu belum sama dengan navigasi SPA Inertia.
- Komponen `Test.vue` dan route `/inertia-test` hanya untuk verifikasi lokal; keduanya bukan halaman produksi.

## Yang sudah selesai

| Status | Bagian | Bukti / catatan |
|---|---|---|
| Selesai | Dependensi backend | `apps/composer.json` memuat Laravel `^12.0` dan `inertiajs/inertia-laravel` `^3.0`. |
| Selesai | Dependensi frontend | `apps/package.json` memuat Vue 3, `@inertiajs/vue3` 3, plugin Vue, plugin Inertia Vite, Vite 8, TypeScript, dan `vue-tsc`. |
| Selesai | Integrasi Vite | `apps/vite.config.js` mengaktifkan plugin Laravel, Vue, dan Inertia. Host dev default `localhost`; `VITE_DEV_SERVER_HOST` bisa disesuaikan untuk akses melalui LAN. |
| Selesai | Root view Inertia | `apps/resources/views/app.blade.php` menyediakan `@inertia` dan `@inertiaHead`. |
| Selesai | Middleware Inertia | `apps/app/Http/Middleware/HandleInertiaRequests.php` terdaftar pada middleware web dan membagikan prop dasar `auth.user` serta `flash.status`. |
| Selesai | Entry point Vue | `apps/resources/js/app.ts` memulai Inertia dan mencari halaman Vue di `resources/js/Pages/`. |
| Selesai | Halaman uji | `apps/resources/js/Pages/Test.vue` dan route uji lokal tersedia. |
| Selesai | Timeline daftar (pilot) | `/timeline` mode daftar memakai `Planner/Timeline/Index.vue`; filter, pencarian, infinite scroll, checklist, dan form tetap terhubung ke backend Laravel. |
| Selesai | Cache navigasi planner | Halaman Inertia planner menyimpan props, pagination, dan posisi scroll selama tab terbuka; kembali ke halaman yang sudah dikunjungi tidak mengulang request. Mutasi membersihkan cache agar data terbaru dimuat. |
| Selesai | Skenario budget | `/scenarios` memakai `Planner/Scenarios/Index.vue`; pemilihan alokasi, pembandingan nominal, dan konfirmasi penerapan memakai Vue/Inertia dengan data dan aksi tetap ditangani Laravel. |
| Selesai | Target tabungan | `/savings` memakai `Planner/Savings/Index.vue`; ringkasan progres, kontribusi pasangan, pencarian riwayat, infinite scroll, dan CRUD setoran memakai Vue/Inertia. |
| Selesai | Seserahan | `/gifts` memakai `Planner/Gifts/Index.vue`; ringkasan progres, pencarian, infinite scroll, tautan pembelian, dan CRUD barang memakai Vue/Inertia. |
| Selesai | Administrasi | `/documents` memakai `Planner/Documents/Index.vue`; ringkasan dokumen, checklist, panduan, infinite scroll, dan CRUD dokumen memakai Vue/Inertia. |
| Selesai | Kontak vendor | `/vendors` memakai `Planner/Vendors/Index.vue`; pencarian kota, kategori rekomendasi, carousel unggulan, pemilihan vendor, serta daftar vendor pribadi dengan pencarian dan CRUD memakai Vue/Inertia. |
| Selesai | Daftar tamu | `/guests` memakai `Planner/Guests/Index.vue`; ringkasan undangan, pencarian, infinite scroll, CRUD, impor CSV, dan ekspor CSV memakai Vue/Inertia. |
| Selesai | Rundown acara | `/rundown` memakai `Planner/Rundown/Index.vue`; filter acara, mode Hari-H, infinite scroll, CRUD, dan ekspor PDF memakai Vue/Inertia. |
| Selesai | Playlist pernikahan | `/playlist` memakai `Planner/Playlist/Index.vue`; pencarian YouTube, CRUD lagu, pindah momen, urut ulang, infinite scroll, dan ekspor PDF memakai Vue/Inertia. |
| Selesai | Modal form planner | Form tambah yang memakai popover kini tampil terpusat dengan overlay dan ukuran konsisten terhadap dialog ubah. |
| Selesai | Landing page publik | `/` memakai `Landing/Index.vue`; menu mobile, FAQ, dan form pendaftaran dikelola Vue. Blade hanya menjadi root shell untuk metadata SEO, JSON-LD, font, dan integrasi iklan. |
| Selesai | Halaman autentikasi utama | Login, daftar, verifikasi email, lupa kata sandi, dan reset kata sandi berbasis OTP memakai halaman Vue + Inertia. Endpoint, validasi, session, dan pengiriman OTP tetap ditangani Laravel. |
| Selesai | Onboarding pernikahan | `/onboarding` memakai `Auth/Onboarding.vue`; wizard dua langkah, pencarian kota, pilihan skenario budget, format nominal, dan validasi tetap terhubung ke backend Laravel. |
| Selesai | Dashboard admin | `/admin` memakai `Admin/Dashboard/Index.vue`; statistik dan analitik tetap dihitung di Laravel. |
| Selesai | Kota venue admin | `/admin/master-data/cities` memakai `Admin/MasterData/Cities/Index.vue`; CRUD tetap memakai endpoint Laravel yang sama. |
| Selesai | Katalog vendor admin | `/admin/master-data/vendors` memakai `Admin/MasterData/Vendors/Index.vue`; pencarian kota, form detail kategori, CRUD, pratinjau gambar, dan upload tetap memakai endpoint Laravel yang sama. |
| Selesai | Smoke test Inertia | `InertiaSetupTest` lulus: 1 tes, 14 assertion. |
| Selesai | Pemeriksaan TypeScript/Vue | `npm run typecheck` lulus setelah migrasi Seserahan. |
| Selesai | Build frontend | `npm run build` lulus dengan Vite 8.4.1 setelah migrasi Seserahan. |

## Status halaman dan modul

| Status | Bagian | Pekerjaan yang masih diperlukan |
|---|---|---|
| Sebagian | Layout aplikasi Vue | `AppLayout.vue` dipakai halaman planner, `AuthLayout.vue` dipakai halaman autentikasi, dan `AdminLayout.vue` dipakai dashboard, kota, serta katalog vendor admin. Modul admin lain belum dimigrasikan. |
| Sebagian | Halaman Timeline | Daftar sudah Vue/Inertia. Tampilan mingguan/Gantt masih Blade dan perlu dimigrasikan serta diuji terpisah. |
| Selesai | Dashboard planner | `/dashboard` memakai `Planner/Dashboard/Index.vue`; ringkasan, edit detail pernikahan, pemilihan kota, format target uang, prompt penjadwalan ulang, iklan, dan ajakan donasi dipindahkan. Login kini mengarahkan ke dashboard dengan redirect Inertia biasa. |
| Selesai | Anggaran planner | `/budget` memakai `Planner/Budget/Index.vue`; ringkasan, filter acara, pencarian server-side, infinite scroll, CRUD item, pencatatan pembayaran, konfirmasi pembayaran lebih, dan riwayat pembayaran memakai Vue/Inertia. Blade Anggaran lama sudah dihapus. |
| Belum | Tampilan Gantt | `/timeline?view=gantt` masih Blade dan perlu dimigrasikan serta diuji terpisah. |
| Sebagian | Autentikasi dan onboarding | Halaman login/daftar/verifikasi email/reset OTP serta wizard onboarding sudah Vue. Perangkat login dan ubah kata sandi akun masih Blade. OTP telepon tetap berupa endpoint API tanpa halaman UI tersendiri. |
| Sebagian | Admin | Dashboard, kota venue, dan katalog vendor memakai Vue/Inertia. Kategori vendor, template seserahan, skenario budget, manajemen user, dan pengaturan situs masih Blade. |
| Sebagian | SEO landing page | Metadata, canonical, Open Graph, Twitter, dan JSON-LD tetap dirender di root Blade. Konten halaman dirender di browser oleh Vue; Inertia SSR belum diaktifkan dan indeksasi konten perlu dipantau. |
| Belum | Pembersihan navigasi lama | Hapus navigasi SPA buatan sendiri/skrip lama hanya setelah seluruh halaman terkait memakai Inertia dan sudah teruji. |
| Sebagian | Pengujian end-to-end | Interaksi menu/FAQ landing dan toggle password diuji di browser; back/forward, submit autentikasi live, otorisasi, dan alur akun penuh belum diuji sebagai aplikasi Inertia penuh. |

## Urutan migrasi yang disepakati

1. **Fondasi Inertia/Vue** — selesai; jangan memasang ulang dependensi.
2. **Timeline sebagai pilot** — daftar sudah dimigrasikan; lanjutkan dengan tampilan mingguan/Gantt dan uji perubahan status, filter, pagination, serta pengalaman mobile.
3. **Planner lainnya** — Dashboard, Anggaran, Skenario budget, Target tabungan, Seserahan, Administrasi, Kontak vendor, Tamu, Rundown, dan Playlist selesai.
4. **Autentikasi dan onboarding** — halaman autentikasi utama dan onboarding sudah dimigrasikan; lanjutkan dengan perangkat dan pengaturan kata sandi akun.
5. **Admin** — dashboard, kota venue, dan katalog vendor selesai; lanjutkan master data/admin yang masih Blade jika diperlukan.
6. **Landing page** — sudah dimigrasikan lebih awal sesuai arahan; pertahankan metadata dan evaluasi SSR/indexasi sebelum menganggap SEO selesai.
7. **Pembersihan** — hapus Blade halaman lama dan skrip transisi hanya setelah pengganti Vue lulus tes. Jangan mengubah database atau logika bisnis yang tidak perlu.

## Kriteria sebelum menandai satu halaman selesai

- Controller mengembalikan `Inertia::render(...)` dan props yang dikirim aman serta sesuai kebutuhan halaman.
- Tampilan dan interaksi halaman menggunakan Vue; tidak bergantung pada Blade lama untuk merender isi halaman.
- Navigasi internal tidak memuat ulang seluruh dokumen; tombol back/forward bekerja.
- Loading, error, empty state, dan validasi form ditangani.
- Perilaku/data sama dengan versi Blade, termasuk otorisasi dan filter.
- Tes feature `assertInertia` dan pemeriksaan UI terkait lulus.
- Untuk landing publik, metadata SEO tetap tersedia pada HTML awal; evaluasi kebutuhan Inertia SSR untuk konten halaman.
- Blade lama baru dihapus setelah semua kriteria tersebut dipenuhi.

## Catatan pemeriksaan

- Verifikasi planner: `PlannerPagesTest`, `PlaylistSearchTest`, dan `AdminPanelTest` memeriksa props Inertia, pagination, pencarian, filter acara/kota/kategori, CRUD, impor/ekspor tamu, mode Hari-H, urut ulang lagu, pencarian YouTube, tautan pembelian, edit detail, dan reschedule. Typecheck/build lulus.
- Verifikasi sebelumnya: feature test landing, Timeline, OTP/reset kata sandi, OAuth, autentikasi Inertia, onboarding, serta tes UI password visibility lulus; `InertiaSetupTest`, typecheck, dan build juga lulus. Browser mengonfirmasi navigasi Inertia login → lupa kata sandi → daftar dan toggle password.
- Suite penuh belum dijalankan. Catatan sebelumnya menyebut `ExampleTest` mengharapkan redirect dari `/`; assertion perangkat yang dulu mengharapkan tidak ada `<script>` sudah diperbarui karena halaman tersebut memang memuat `form-loading.js`.

---

# Bagian VIII — README Laravel (default)

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Gambar katalog vendor

Admin dapat mengunggah gambar vendor berformat JPG, PNG, atau WebP dengan ukuran maksimal 5 MB. Setelah menjalankan migrasi, buat tautan penyimpanan publik agar gambar dapat ditampilkan:

```bash
php artisan migrate
php artisan storage:link
```
