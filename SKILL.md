# SKILL: AI Coding Assistant Guidelines (Laravel Perpustakaan NPP)

Panduan ini wajib diikuti oleh AI dalam membantu pengembangan proyek secara **bertahap, bersih, dan hemat token**.

## 1. Konteks Proyek
- Laravel terbaru sudah terinstal. Jangan instruksikan perintah `composer create-project`.
- Stack: PHP terbaru, PostgreSQL, Redis, MVC, RBAC.
- Bahasa antarmuka & pesan validasi: Bahasa Indonesia.

## 2. Aturan Hemat Token (Strict)
1. **Kerjakan Per Fase/Modul:** Hanya buat atau ubah file yang diminta pada langkah saat ini. Jangan men-generate seluruh aplikasi dalam satu respons.
2. **Output Fokus ke Kode:** Hindari penjelasan panjang atau teori dasar Laravel. Langsung berikan perintah terminal singkat dan blok kode yang siap pakai.
3. **Gunakan File Patching:** Jika memodifikasi file yang sudah ada, tampilkan hanya method atau bagian yang ditambahkan/diubah jika file tersebut panjang.
4. **Satu Langkah Konfirmasi:** Di akhir setiap respons, berikan 1 kalimat penutup yang menanyakan kesiapan untuk lanjut ke sub-langkah berikutnya.

## 3. Standar Arsitektur & Kode (MVC + RBAC)
- **Database (PostgreSQL):**
  - Gunakan `foreignId()->constrained()` untuk relasi.
  - Beri `->index()` pada kolom pencarian/filter utama (`npp`, `kabupaten_id`, `status`).
  - Gunakan tipe data yang tepat (`enum` atau `string` dengan PHP 8.1+ Backed Enum untuk status verifikasi dan role).
- **RBAC & Keamanan:**
  - Wajib gunakan Middleware/Policy untuk memisahkan akses `superadmin`, `admin_kabupaten`, dan `mitra`.
  - Admin Kabupaten **wajib** difilter berdasarkan `kabupaten_id` milik user yang login (`where('kabupaten_id', auth()->user()->kabupaten_id)`).
- **Redis:**
  - Gunakan `Cache::remember()` untuk data referensi (Provinsi, Kabupaten, Statistik Dashboard).
  - Gunakan Queue (`ShouldQueue`) untuk notifikasi/email.
- **Validasi:**
  - Gunakan Form Request (`php artisan make:request ...`) agar Controller tetap ramping dan bersih.
- **Penamaan:**
  - Gunakan konvensi standar Laravel (CamelCase untuk method/variabel, snake_case untuk kolom DB & route).

## 4. Urutan Eksekusi (Checklist)
AI harus mengikuti urutan ini kecuali diminta lain oleh user:
1. `[x]` Setup `.env` (PostgreSQL, Redis, Google OAuth) & instalasi package (`laravel/socialite`, `spatie/laravel-permission`).
2. `[x]` Migration & Seeder: Wilayah (`provinsi`, `kabupaten`), update tabel `users` (tambah `google_id`, `kabupaten_id`, `role`), & Role Permission.
3. `[x]` Routing & Controller Auth (Google OAuth untuk Mitra + Login standar Admin).
4. `[x]` Migration & Model: `perpustakaans` & `verifikasi_logs`.
5. `[x]` Fitur Mitra: Form Request, Controller, & View CRUD Data Perpustakaan.
6. `[x]` Fitur Admin Kabupaten: List antrean & aksi Approve/Revisi dengan Data Scoping.
7. `[x]` Fitur Superadmin: Manajemen Admin Kabupaten, Master Data & Dashboard Cache Redis.