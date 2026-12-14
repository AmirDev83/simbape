<?php

use Database\Seeders\MenuSeeder;
use Database\Seeders\ModulSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi-migrasi 2026_08_08+ yang menambah/memindah menu & modul mengasumsikan baris
 * modul "administrator" + pohon menu awal dari MenuSeeder SUDAH ada (di DB asli seeder itu
 * jalan lebih dulu, baru migrasi bertahap). Supaya `migrate:fresh --seed` jalan dari nol,
 * seeder-nya dijalankan di sini, tepat sebelum migrasi-migrasi tsb. Seeder bersifat idempotent
 * (insertOrIgnore / guard exists) sehingga DatabaseSeeder boleh memanggilnya lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new ModulSeeder)->run();
        (new MenuSeeder)->run();
    }

    public function down(): void
    {
        // no-op
    }
};
