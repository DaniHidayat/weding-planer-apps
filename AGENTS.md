# Panduan Kerja Agen

Tujuan: hasil tetap akurat, tapi hemat token/konteks. Aturan di bawah wajib diikuti.

## Baca file secara efisien
- Jangan baca file penuh jika > ~200 baris. Pakai `grep` untuk menemukan lokasi, lalu `read` dengan `offset`/`limit` di sekitarnya.
- Untuk file besar (mis. `layouts/planner.blade.php`, `wedding-planner.css`), jangan pernah `read` dari baris 1 sampai akhir. Cari simbol/class dulu via `grep`.
- Sebelum mengubah UI, cek dulu apakah class CSS-nya sudah ada (`grep` di `public/css/`) sebelum menulis CSS baru.

## Eksplorasi minimal
- Jangan jalankan `Get-ChildItem -Recurse` pada seluruh repo tanpa alasan jelas. Batasi ke folder yang relevan dan kedalaman tertentu.
- Untuk tugas kecil, langsung target file yang relevan; jangan menelusuri routes/controller/layout semuanya.
- Jangan mengulang pembacaan file yang isinya sudah diketahui di sesi yang sama.
- Hindari menampilkan ulang output besar; ringkas saja.

## Alur kerja
- Tentukan dulu file yang paling mungkin relevan (1–3 file), verifikasi, baru bertindak.
- Jika ada beberapa layout (Blade vs Inertia/Vue), konfirmasi mana yang dipakai sebelum mengedit banyak file sekaligus.
- Setelah edit, verifikasi dengan `read` singkat atau perintah build/typecheck, bukan dengan membaca ulang file besar.

## Gaya proyek
- Laravel + Inertia + Vue 3 (planner) dan Blade (admin/legacy).
- Ikuti struktur, penamaan, dan pola yang sudah ada di sekitar kode.
- Utamakan edit terarah (`edit`) daripada menulis ulang file.
