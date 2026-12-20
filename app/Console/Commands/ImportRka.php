<?php

namespace App\Console\Commands;

use App\Services\RkaImportService;
use Illuminate\Console\Command;

class ImportRka extends Command
{
    protected $signature = 'rka:import {path : Path file Excel RKA (format SIPD)} {--simulasi : Hanya simulasi, tidak menyimpan apa pun} {--sub-unit-sebagai-opd : Sub unit yg juga OPD di apisimak (mis. RSUD) dicatat sbg OPD itu sendiri, BUKAN UPT dari OPD induknya (default: UPT)}';

    protected $description = 'Import RKA dari file Excel SIPD (sebagai Super Admin/seluruh OPD). Lihat RkaImportService.';

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $laporan = (new RkaImportService(null, ! $this->option('sub-unit-sebagai-opd')))->jalankan($path, (bool) $this->option('simulasi'), basename($path));

        $this->line(json_encode($laporan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
