# PRD: Website Database Perpustakaan Berbasis NPP

## 1. Ringkasan Eksekutif
Aplikasi web pendataan dan verifikasi perpustakaan berbasis Nomor Pokok Perpustakaan (NPP) yang terintegrasi. Sistem ini memfasilitasi pendaftaran mandiri oleh Mitra Perpustakaan menggunakan Akun Google (OAuth), dengan proses verifikasi berjenjang oleh Admin Kabupaten dan Superadmin.

## 2. Tech Stack & Arsitektur
- **Backend Framework:** Laravel (Versi Terbaru)
- **Bahasa Pemrograman:** PHP (Versi Terbaru)
- **Database Utama:** PostgreSQL
- **Cache, Session & Queue:** Redis
- **Pola Arsitektur:** MVC (Model-View-Controller) + Service Layer (opsional untuk logika verifikasi/NPP yang kompleks)
- **Autentikasi:** Laravel Socialite (Google OAuth) & Session Auth (untuk Admin)
- **Otorisasi (RBAC):** Spatie Laravel-Permission (atau custom Role & Policy berbasis DB)

## 3. Aktor & Hak Akses (RBAC)
1. **Superadmin (Tingkat Pusat/Provinsi)**
   - Mengelola seluruh data master (Provinsi, Kabupaten/Kota, Jenis Perpustakaan).
   - Mengelola akun Admin Kabupaten.
   - Akses penuh melihat, memverifikasi, menangguhkan, atau menghapus seluruh data perpustakaan.
   - Melihat dashboard statistik global & ekspor laporan.
2. **Admin Kabupaten/Kota**
   - Terbatas pada wilayah kabupaten/kota masing-masing (Data Scoping).
   - Memverifikasi (Approve/Reject/Revisi) pengajuan data perpustakaan dari Mitra di wilayahnya.
   - Melihat dashboard statistik tingkat kabupaten.
3. **Mitra Perpustakaan (Pengelola Perpustakaan)**
   - Mendaftar dan login menggunakan **Akun Google**.
   - Mengisi dan memperbarui profil perpustakaan berbasis NPP.
   - Memantau status verifikasi (`Draft`, `Pending`, `Revisi`, `Terverifikasi`).

## 4. Fitur Utama & Skema Data Inti
### A. Autentikasi & Onboarding
- Login/Register Google OAuth untuk Mitra.
- Login Email & Password untuk Admin Kabupaten & Superadmin.
- Setelah login pertama kali, Mitra diarahkan untuk melengkapi profil perpustakaan.

### B. Manajemen Data Perpustakaan (Berbasis NPP)
Data penting yang dikelola:
- **Identitas:** NPP (Unique, 16 digit/format standar), Nama Perpustakaan, Jenis (Umum, Sekolah, Khusus, Perguruan Tinggi), Status Kelembagaan.
- **Lokasi:** Alamat Lengkap, Kode Wilayah (Provinsi, Kabupaten/Kota, Kecamatan, Desa), Koordinat (Latitude/Longitude).
- **SDM & Koleksi:** Jumlah Pustakawan, Jumlah Tenaga Teknis, Total Koleksi Buku (Judul & Eksemplar), Koleksi Digital.
- **Sarana & Layanan:** Luas Gedung, Jumlah Pengunjung/bulan, Status Akreditasi (A/B/C/Belum), Jam Operasional.
- **Legalitas & Dokumen:** Upload SK Pendirian / Sertifikat NPP (PDF/JPG).

### C. Alur Verifikasi Data
1. Mitra mengisi form -> status `draft` atau langsung `pending`.
2. Admin Kabupaten menerima notifikasi/antrean di dashboard wilayahnya.
3. Admin memeriksa kesesuaian data & dokumen:
   - Jika valid: Status berubah ke `verified`.
   - Jika kurang: Status berubah ke `revision` dengan catatan perbaikan.
4. Superadmin dapat melakukan override/audit jika diperlukan.

## 5. Non-Functional Requirements
- **Performa:** Memanfaatkan Redis untuk caching data wilayah, statistik dashboard, dan antrean (queue) pengiriman email/notifikasi status verifikasi.
- **Keamanan:** Proteksi CSRF, XSS, validasi tipe file upload, serta *Global Scope* atau *Policy* ketat agar Admin Kabupaten tidak bisa mengakses data wilayah lain.
- **Skalabilitas:** Indexing PostgreSQL pada kolom `npp`, `kabupaten_id`, `status`, dan `jenis_perpustakaan`.

## 6. Roadmap Pengembangan Bertahap
- **Fase 1:** Setup Konfigurasi (PostgreSQL, Redis, Socialite, RBAC) & Seeder Wilayah.
- **Fase 2:** Autentikasi (Google OAuth untuk Mitra, Login Admin) & Middleware RBAC.
- **Fase 3:** Skema Database Perpustakaan (Migrasi, Model, Relasi).
- **Fase 4:** CRUD Profil Perpustakaan untuk Mitra (Form & Upload Dokumen).
- **Fase 5:** Panel Verifikasi Admin Kabupaten (Data Scoping & Log Verifikasi).
- **Fase 6:** Panel Superadmin, Dashboard Statistik (Redis Cache) & Export Data.