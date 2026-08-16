# Project Rules & Guidelines

## 1. Database Schema & Naming Conventions
- **Language**: Selalu gunakan **Bahasa Indonesia** untuk menamai tabel, field/kolom, dan Model Eloquent. (Contoh: `pengguna`, `unit_kerja`, `nama`, `is_aktif`).
- **Exceptions**: Pengecualian bahasa asing (Inggris) HANYA berlaku untuk:
  - Tabel bawaan sistem Laravel yang kritikal dan berisiko jika diubah (`migrations`, `sessions`, `jobs`, `failed_jobs`, `cache`, `password_reset_tokens`, `personal_access_tokens`).
  - Field yang merupakan standar universal keamanan/sistem seperti `password`, `email`, `username`, `remember_token`, `created_at`, `updated_at`.
- **Prefix Tabel**: SELURUH tabel dalam database harus dan otomatis menggunakan awalan `tbl_` (aturan ini sudah didefinisikan secara global di `config/database.php` menggunakan `DB_PREFIX=tbl_`). Saat membuat migrasi, cukup gunakan nama tabel dasarnya (contoh: `Schema::create('pengguna')`) karena Laravel otomatis menambahkannya di database.

## 2. Models & Controllers
- Nama Model harus menggunakan Bahasa Indonesia (Contoh: `Pengguna`, `Modul`, `Opd`).
- Tetapkan `$table` secara eksplisit pada Model (Contoh: `protected $table = 'tbl_pengguna';`) untuk menghindari pluralisasi bahasa Inggris bawaan Laravel.
- Nama Controller dan penamaan route URL disesuaikan menggunakan bahasa Indonesia agar mudah dipahami (Contoh: `PenggunaController`, rute: `/admin/pengguna`).
